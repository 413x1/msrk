<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import Textarea from '@/components/msrk/Textarea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Opt = {
    id: number | null;
    body: string | null;
    score: number;
    image: File | null;
    image_url?: string | null;
};
const props = defineProps<{
    difficulties: { id: number; name: string }[];
    categories: { id: number; name: string }[];
    groups: { id: number; title: string | null }[];
    scoringModes: { value: string; label: string }[];
    defaultGroupId: number | null;
    question: {
        id: number;
        body: string | null;
        image_url: string | null;
        question_group_id: number | null;
        exam_category_id: number | null;
        difficulty_level_id: number;
        scoring_mode: string;
        explanation: string | null;
        explanation_image_url: string | null;
        explanation_video_url: string | null;
        status: string;
        status_label: string;
        review_note: string | null;
        options: {
            id: number;
            body: string | null;
            score: number;
            image_url: string | null;
        }[];
    } | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Bank Soal', href: '/guru/soal' }] },
});

// BR-25: default 5 pilihan.
const defaultOptions = (): Opt[] =>
    Array.from({ length: 5 }, () => ({
        id: null,
        body: '',
        score: 0,
        image: null,
    }));
const form = useForm({
    body: props.question?.body ?? '',
    image: null as File | null,
    question_group_id:
        props.question?.question_group_id ?? props.defaultGroupId,
    exam_category_id: props.question?.exam_category_id ?? null,
    difficulty_level_id:
        props.question?.difficulty_level_id ??
        props.difficulties[0]?.id ??
        null,
    scoring_mode: props.question?.scoring_mode ?? 'single_key',
    explanation: props.question?.explanation ?? '',
    explanation_image: null as File | null,
    explanation_video_url: props.question?.explanation_video_url ?? '',
    options:
        (props.question?.options.map((o) => ({
            ...o,
            image: null,
        })) as Opt[]) ?? defaultOptions(),
    again: false,
});
const weight = ref(
    Math.max(1, ...form.options.map((o) => Number(o.score) || 0)),
);

function setKey(i: number) {
    form.options.forEach((o, j) => (o.score = j === i ? weight.value : 0));
}
function setWeight() {
    form.options.forEach((o) => {
        if (Number(o.score) > 0) o.score = weight.value;
    });
}
const addOption = () =>
    form.options.push({ id: null, body: '', score: 0, image: null });
const removeOption = (i: number) => form.options.splice(i, 1);

const save = (again = false) => {
    form.again = again;
    const url = props.question
        ? `/guru/soal/${props.question.id}`
        : '/guru/soal';
    form.post(url, { forceFormData: true, preserveScroll: true });
};
const letter = (i: number) => String.fromCharCode(65 + i);
</script>

<template>
    <Head :title="question ? `Soal #${question.id}` : 'Soal baru'" />
    <Page>
        <Link
            href="/guru/soal"
            class="text-sm text-muted-foreground hover:underline"
            >‹ Bank Soal</Link
        >
        <PageHeader
            :title="question ? `Soal #${question.id}` : 'Soal baru'"
            class="mt-2"
        >
            <template v-if="question">
                <StatusBadge
                    :status="question.status"
                    :label="question.status_label"
                />
                <Button
                    v-if="['draf', 'ditolak'].includes(question.status)"
                    size="sm"
                    @click="
                        router.post(
                            `/guru/soal/${question.id}/ajukan`,
                            {},
                            { preserveScroll: true },
                        )
                    "
                    >Ajukan terbit</Button
                >
            </template>
        </PageHeader>
        <p
            v-if="question?.review_note"
            class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"
        >
            Catatan admin: {{ question.review_note }}
        </p>

        <form class="grid max-w-3xl gap-5" @submit.prevent="save(false)">
            <div class="grid gap-4 sm:grid-cols-3">
                <Field
                    label="Tingkat kesulitan"
                    :error="form.errors.difficulty_level_id"
                >
                    <NativeSelect
                        v-model="form.difficulty_level_id"
                        :options="
                            difficulties.map((d) => ({
                                value: d.id,
                                label: d.name,
                            }))
                        "
                    />
                </Field>
                <Field
                    label="Kategori ujian"
                    :error="form.errors.exam_category_id"
                >
                    <NativeSelect
                        v-model="form.exam_category_id"
                        :options="
                            categories.map((c) => ({
                                value: c.id,
                                label: c.name,
                            }))
                        "
                        placeholder="Semua kategori"
                    />
                </Field>
                <Field
                    label="Bacaan (soal berkelompok)"
                    :error="form.errors.question_group_id"
                >
                    <NativeSelect
                        v-model="form.question_group_id"
                        :options="
                            groups.map((g) => ({
                                value: g.id,
                                label: g.title ?? `Bacaan #${g.id}`,
                            }))
                        "
                        placeholder="Tidak berkelompok"
                    />
                </Field>
            </div>

            <Field label="Teks soal" :error="form.errors.body"
                ><Textarea v-model="form.body" class="min-h-32"
            /></Field>
            <Field label="Gambar soal (opsional)" :error="form.errors.image">
                <img
                    v-if="question?.image_url"
                    :src="question.image_url"
                    alt="Gambar soal"
                    class="max-h-40 rounded border"
                />
                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="text-sm"
                    @input="
                        form.image =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
                />
            </Field>

            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Mode skor" :error="form.errors.scoring_mode"
                    ><NativeSelect
                        v-model="form.scoring_mode"
                        :options="scoringModes"
                /></Field>
                <Field
                    v-if="form.scoring_mode === 'single_key'"
                    label="Bobot jawaban benar"
                    ><Input
                        v-model.number="weight"
                        type="number"
                        min="0"
                        step="0.5"
                        @change="setWeight"
                /></Field>
            </div>

            <fieldset class="grid gap-3 rounded-xl border bg-card p-4">
                <legend class="px-1 text-sm font-medium">
                    Pilihan jawaban
                </legend>
                <p class="text-xs text-muted-foreground">
                    {{
                        form.scoring_mode === 'single_key'
                            ? 'Pilih satu kunci jawaban. Salah atau kosong bernilai 0.'
                            : 'Isi skor tiap pilihan (mis. 1 sampai 5 untuk TKP). Kosong bernilai 0.'
                    }}
                </p>
                <div
                    v-for="(o, i) in form.options"
                    :key="i"
                    class="grid gap-2 rounded-lg border bg-card p-3 sm:grid-cols-[auto_1fr_auto]"
                >
                    <div class="flex items-center gap-2 font-semibold">
                        <input
                            v-if="form.scoring_mode === 'single_key'"
                            type="radio"
                            name="key"
                            class="size-5"
                            :checked="Number(o.score) > 0"
                            :aria-label="`Kunci ${letter(i)}`"
                            @change="setKey(i)"
                        />
                        {{ letter(i) }}
                    </div>
                    <div class="grid gap-2">
                        <Textarea v-model="o.body" class="min-h-12" />
                        <img
                            v-if="o.image_url"
                            :src="o.image_url"
                            :alt="`Gambar pilihan ${letter(i)}`"
                            class="max-h-24"
                        />
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="text-xs"
                            @input="
                                o.image =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                    </div>
                    <div class="flex items-start gap-2">
                        <Input
                            v-if="form.scoring_mode === 'per_option'"
                            v-model.number="o.score"
                            type="number"
                            min="0"
                            step="0.5"
                            class="w-20"
                            aria-label="Skor"
                        />
                        <Button
                            v-if="form.options.length > 2"
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="removeOption(i)"
                            >Hapus</Button
                        >
                    </div>
                </div>
                <InputError :message="form.errors.options" />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="w-fit"
                    @click="addOption"
                    >+ Pilihan</Button
                >
            </fieldset>

            <Field label="Pembahasan" :error="form.errors.explanation"
                ><Textarea v-model="form.explanation" class="min-h-28"
            /></Field>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field
                    label="Gambar pembahasan"
                    :error="form.errors.explanation_image"
                >
                    <img
                        v-if="question?.explanation_image_url"
                        :src="question.explanation_image_url"
                        alt="Gambar pembahasan"
                        class="max-h-24"
                    />
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        @input="
                            form.explanation_image =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                </Field>
                <Field
                    label="Link video pembahasan"
                    hint="YouTube, TikTok, Instagram, atau Facebook"
                    :error="form.errors.explanation_video_url"
                >
                    <Input v-model="form.explanation_video_url" type="url" />
                </Field>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" class="h-11" :disabled="form.processing"
                    >Simpan</Button
                >
                <Button
                    v-if="!question"
                    type="button"
                    variant="outline"
                    class="h-11"
                    :disabled="form.processing"
                    @click="save(true)"
                    >Simpan dan buat lagi</Button
                >
                <ConfirmButton
                    v-if="question"
                    :url="`/guru/soal/${question.id}`"
                    method="delete"
                    title="Hapus soal ini?"
                    variant="destructive"
                    size="lg"
                    confirm-label="Hapus"
                    >Hapus</ConfirmButton
                >
            </div>
        </form>
    </Page>
</template>
