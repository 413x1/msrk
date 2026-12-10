<script setup lang="ts">
import MathText from '@/components/msrk/MathText.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import Textarea from '@/components/msrk/Textarea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type Opt = { value: string; label: string };
type Subtest = {
    id: number | null;
    name: string;
    minutes: number | null;
    question_count: number | null;
    difficulty_level_id: number | null;
    question_ids: number[];
};
const props = defineProps<{
    types: Opt[];
    timerModes: Opt[];
    selectionModes: Opt[];
    categories: { id: number; name: string }[];
    difficulties: { id: number; name: string }[];
    accessCategories: Opt[];
    linkables: Opt[];
    canSetAccess: boolean;
    questionBank: {
        id: number;
        body: string;
        difficulty: string;
        group: string | null;
    }[];
    testSet: {
        id: number;
        title: string;
        description: string | null;
        type: string;
        exam_category_id: number;
        timer_mode: string;
        total_minutes: number | null;
        selection_mode: string;
        max_attempts: number | null;
        linkable: string | null;
        status: string;
        status_label: string;
        review_note: string | null;
        access_categories: string[];
        subtests: Subtest[];
    } | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Test Set', href: '/guru/test-set' }] },
});

const form = useForm({
    title: props.testSet?.title ?? '',
    description: props.testSet?.description ?? '',
    type: props.testSet?.type ?? 'kuis',
    exam_category_id:
        props.testSet?.exam_category_id ?? props.categories[0]?.id ?? null,
    timer_mode: props.testSet?.timer_mode ?? 'overall',
    total_minutes: props.testSet?.total_minutes ?? 60,
    selection_mode: props.testSet?.selection_mode ?? 'fixed_shuffled',
    max_attempts: props.testSet?.max_attempts ?? null,
    linkable: props.testSet?.linkable ?? null,
    access_categories: props.testSet?.access_categories ?? [],
    subtests: (props.testSet?.subtests ?? [
        {
            id: null,
            name: 'Subtes 1',
            minutes: null,
            question_count: null,
            difficulty_level_id: null,
            question_ids: [],
        },
    ]) as Subtest[],
});

const addSubtest = () =>
    form.subtests.push({
        id: null,
        name: `Subtes ${form.subtests.length + 1}`,
        minutes: null,
        question_count: null,
        difficulty_level_id: null,
        question_ids: [],
    });
const save = () =>
    props.testSet
        ? form.put(`/guru/test-set/${props.testSet.id}`, {
              preserveScroll: true,
          })
        : form.post('/guru/test-set');

// Picker soal (mode soal tetap).
const pickerFor = ref<number | null>(null);
const search = ref('');
const filtered = computed(() => {
    const term = search.value.toLowerCase();
    return props.questionBank.filter(
        (q) =>
            !term ||
            q.body.toLowerCase().includes(term) ||
            String(q.id) === term ||
            (q.group ?? '').toLowerCase().includes(term),
    );
});
const toggleQ = (s: Subtest, id: number) => {
    const i = s.question_ids.indexOf(id);
    if (i >= 0) s.question_ids.splice(i, 1);
    else s.question_ids.push(id);
};
const err = (k: string) => (form.errors as Record<string, string>)[k];
</script>

<template>
    <Head :title="testSet ? testSet.title : 'Test set baru'" />
    <Page>
        <Link
            href="/guru/test-set"
            class="text-sm text-muted-foreground hover:underline"
            >‹ Test Set</Link
        >
        <PageHeader
            :title="testSet ? testSet.title : 'Test set baru'"
            class="mt-2"
        >
            <template v-if="testSet">
                <StatusBadge
                    :status="testSet.status"
                    :label="testSet.status_label"
                />
                <Button
                    v-if="['draf', 'ditolak'].includes(testSet.status)"
                    size="sm"
                    @click="
                        router.post(
                            `/guru/test-set/${testSet.id}/ajukan`,
                            {},
                            { preserveScroll: true },
                        )
                    "
                    >Ajukan terbit</Button
                >
                <Button as-child size="sm" variant="outline"
                    ><Link :href="`/test/${testSet.id}`"
                        >Pratinjau</Link
                    ></Button
                >
            </template>
        </PageHeader>
        <p
            v-if="testSet?.review_note"
            class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"
        >
            Catatan admin: {{ testSet.review_note }}
        </p>

        <form class="grid max-w-4xl gap-5" @submit.prevent="save">
            <div class="grid gap-4 sm:grid-cols-3">
                <Field
                    label="Judul"
                    class="sm:col-span-2"
                    :error="form.errors.title"
                    ><Input v-model="form.title" required
                /></Field>
                <Field label="Jenis" :error="form.errors.type"
                    ><NativeSelect v-model="form.type" :options="types"
                /></Field>
            </div>
            <Field label="Deskripsi" :error="form.errors.description"
                ><Textarea v-model="form.description"
            /></Field>
            <div class="grid gap-4 sm:grid-cols-3">
                <Field
                    label="Kategori ujian"
                    :error="form.errors.exam_category_id"
                    ><NativeSelect
                        v-model="form.exam_category_id"
                        :options="
                            categories.map((c) => ({
                                value: c.id,
                                label: c.name,
                            }))
                        "
                /></Field>
                <Field
                    label="Batas percobaan"
                    hint="Kosongkan untuk tanpa batas"
                    :error="form.errors.max_attempts"
                    ><Input
                        v-model.number="form.max_attempts"
                        type="number"
                        min="1"
                /></Field>
                <Field
                    label="Tautkan ke (opsional)"
                    :error="form.errors.linkable"
                    ><NativeSelect
                        v-model="form.linkable"
                        :options="linkables"
                        placeholder="Berdiri sendiri"
                /></Field>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <Field label="Mode timer" :error="form.errors.timer_mode"
                    ><NativeSelect
                        v-model="form.timer_mode"
                        :options="timerModes"
                /></Field>
                <Field
                    v-if="form.timer_mode === 'overall'"
                    label="Durasi total (menit)"
                    :error="form.errors.total_minutes"
                    ><Input
                        v-model.number="form.total_minutes"
                        type="number"
                        min="1"
                /></Field>
                <Field
                    label="Pemilihan soal"
                    :error="form.errors.selection_mode"
                    ><NativeSelect
                        v-model="form.selection_mode"
                        :options="selectionModes"
                /></Field>
            </div>

            <fieldset v-if="canSetAccess" class="rounded-xl border bg-card p-4">
                <legend class="px-1 text-sm font-medium">Kategori akses</legend>
                <div class="flex flex-wrap gap-4">
                    <label
                        v-for="a in accessCategories"
                        :key="a.value"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="form.access_categories"
                            type="checkbox"
                            :value="a.value"
                            class="size-4"
                        />
                        {{ a.label }}
                    </label>
                </div>
                <p class="mt-2 text-xs text-muted-foreground">
                    Tanpa kategori, test set yang ditautkan ke kursus mengikuti
                    akses kursus. Satuan/bundling ditambahkan otomatis saat
                    produk dibuat.
                </p>
            </fieldset>

            <fieldset class="grid gap-3 rounded-xl border bg-card p-4">
                <legend class="px-1 text-sm font-medium">Subtes</legend>
                <div
                    v-for="(s, i) in form.subtests"
                    :key="i"
                    class="grid gap-3 rounded-lg border bg-card p-3"
                >
                    <div class="grid gap-3 sm:grid-cols-4">
                        <Field label="Nama" :error="err(`subtests.${i}.name`)"
                            ><Input
                                v-model="s.name"
                                placeholder="TWK, TIU, TKP…"
                        /></Field>
                        <Field
                            v-if="form.timer_mode === 'per_subtest'"
                            label="Durasi (menit)"
                            :error="err(`subtests.${i}.minutes`)"
                            ><Input
                                v-model.number="s.minutes"
                                type="number"
                                min="1"
                        /></Field>
                        <template v-if="form.selection_mode === 'random'">
                            <Field
                                label="Jumlah soal"
                                :error="err(`subtests.${i}.question_count`)"
                                ><Input
                                    v-model.number="s.question_count"
                                    type="number"
                                    min="1"
                            /></Field>
                            <Field label="Kesulitan">
                                <NativeSelect
                                    v-model="s.difficulty_level_id"
                                    :options="
                                        difficulties.map((d) => ({
                                            value: d.id,
                                            label: d.name,
                                        }))
                                    "
                                    placeholder="Semua"
                                />
                            </Field>
                        </template>
                    </div>
                    <div
                        v-if="form.selection_mode === 'fixed_shuffled'"
                        class="flex flex-wrap items-center gap-2 text-sm"
                    >
                        <span>{{ s.question_ids.length }} soal dipilih</span>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="pickerFor = i"
                            >Pilih soal</Button
                        >
                        <InputError
                            :message="err(`subtests.${i}.question_ids`)"
                        />
                    </div>
                    <Button
                        v-if="form.subtests.length > 1"
                        type="button"
                        size="sm"
                        variant="ghost"
                        class="w-fit"
                        @click="form.subtests.splice(i, 1)"
                        >Hapus subtes</Button
                    >
                </div>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    class="w-fit"
                    @click="addSubtest"
                    >+ Subtes</Button
                >
                <p
                    v-if="form.selection_mode === 'random'"
                    class="text-xs text-muted-foreground"
                >
                    Soal diacak dari bank soal terbit milik pembuat test set
                    (admin: semua guru), sesuai kategori ujian. Soal berkelompok
                    tidak dipecah.
                </p>
            </fieldset>

            <div class="flex gap-2">
                <Button type="submit" class="h-11" :disabled="form.processing"
                    >Simpan</Button
                >
                <ConfirmButton
                    v-if="testSet"
                    :url="`/guru/test-set/${testSet.id}`"
                    method="delete"
                    title="Hapus test set?"
                    variant="destructive"
                    size="lg"
                    confirm-label="Hapus"
                    >Hapus</ConfirmButton
                >
            </div>
        </form>

        <Dialog
            :open="pickerFor !== null"
            @update:open="(v) => !v && (pickerFor = null)"
        >
            <DialogContent class="max-h-[85svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader
                    ><DialogTitle
                        >Pilih soal untuk
                        {{
                            pickerFor !== null
                                ? form.subtests[pickerFor].name
                                : ''
                        }}</DialogTitle
                    ></DialogHeader
                >
                <Input
                    v-model="search"
                    placeholder="Cari teks, nomor, atau bacaan…"
                />
                <p
                    v-if="questionBank.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada soal terbit di bank soal.
                </p>
                <ul v-if="pickerFor !== null" class="divide-y">
                    <li v-for="q in filtered" :key="q.id">
                        <label
                            class="flex cursor-pointer items-start gap-3 py-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                class="mt-1 size-4"
                                :checked="
                                    form.subtests[
                                        pickerFor
                                    ].question_ids.includes(q.id)
                                "
                                @change="
                                    toggleQ(form.subtests[pickerFor], q.id)
                                "
                            />
                            <span
                                >#{{ q.id }} ·
                                <MathText
                                    tag="span"
                                    :text="q.body || '(soal gambar)'"
                                />
                                <span class="text-xs text-muted-foreground"
                                    >· {{ q.difficulty
                                    }}<span v-if="q.group">
                                        · {{ q.group }}</span
                                    ></span
                                ></span
                            >
                        </label>
                    </li>
                </ul>
                <Button @click="pickerFor = null">Selesai</Button>
            </DialogContent>
        </Dialog>
    </Page>
</template>
