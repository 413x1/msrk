<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import RichEditor from '@/components/msrk/RichEditor.vue';
import MathText from '@/components/msrk/MathText.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    questions: {
        data: {
            id: number;
            body: string;
            difficulty: string;
            scoring_mode: string;
            status: string;
            status_label: string;
            owner: string;
            group: string | null;
            review_note: string | null;
        }[];
        links: any[];
    };
    filters: { status?: string; kesulitan?: string; q?: string };
    difficulties: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Bank Soal', href: '/guru/soal' }] },
});

const status = ref(props.filters.status ?? null);
const kesulitan = ref(
    props.filters.kesulitan ? Number(props.filters.kesulitan) : null,
);
const q = ref(props.filters.q ?? '');
let timer: number | undefined;
watch([status, kesulitan, q], () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(
        () =>
            router.get(
                '/guru/soal',
                {
                    status: status.value || undefined,
                    kesulitan: kesulitan.value || undefined,
                    q: q.value || undefined,
                },
                { preserveState: true, replace: true },
            ),
        300,
    );
});

const importOpen = ref(false);
const importForm = useForm({ file: null as File | null });
const doImport = () =>
    importForm.post('/guru/soal/import', {
        forceFormData: true,
        onSuccess: () => (importOpen.value = false),
    });

const groupOpen = ref(false);
const groupForm = useForm({
    title: '',
    passage: '',
    image: null as File | null,
});
</script>

<template>
    <Head title="Bank Soal" />
    <Page>
        <PageHeader
            title="Bank Soal"
            description="Soal guru terbit setelah disetujui admin."
        >
            <Button variant="outline" @click="groupOpen = true"
                >+ Bacaan (soal berkelompok)</Button
            >
            <Button variant="outline" @click="importOpen = true"
                >Import Excel</Button
            >
            <Button
                variant="outline"
                @click="router.post('/guru/soal/ajukan-semua')"
                >Ajukan semua draf</Button
            >
            <Button as-child><Link href="/guru/soal/baru">+ Soal</Link></Button>
        </PageHeader>

        <div class="mb-4 grid gap-2 sm:grid-cols-3">
            <Input v-model="q" placeholder="Cari teks soal…" />
            <NativeSelect
                v-model="status"
                :options="statuses"
                placeholder="Semua status"
            />
            <NativeSelect
                v-model="kesulitan"
                :options="
                    difficulties.map((d) => ({ value: d.id, label: d.name }))
                "
                placeholder="Semua kesulitan"
            />
        </div>

        <EmptyState
            v-if="questions.data.length === 0"
            message="Belum ada soal."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="item in questions.data" :key="item.id">
                <Link
                    :href="`/guru/soal/${item.id}/edit`"
                    class="flex flex-wrap items-start justify-between gap-2 px-4 py-3 hover:bg-accent"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm"
                            >#{{ item.id }} ·
                            <MathText
                                tag="span"
                                :text="item.body || '(soal gambar)'"
                                class="line-clamp-2"
                        /></span>
                        <span class="text-xs text-muted-foreground">
                            {{ item.difficulty }} · {{ item.scoring_mode
                            }}<span v-if="item.group"> · {{ item.group }}</span>
                            · {{ item.owner }}
                            <span v-if="item.review_note" class="text-red-600">
                                · {{ item.review_note }}</span
                            >
                        </span>
                    </span>
                    <StatusBadge
                        :status="item.status"
                        :label="item.status_label"
                    />
                </Link>
            </li>
        </ul>
        <Pagination :links="questions.links" />

        <Dialog v-model:open="importOpen">
            <DialogContent>
                <DialogHeader
                    ><DialogTitle
                        >Import soal dari Excel</DialogTitle
                    ></DialogHeader
                >
                <p class="text-sm text-muted-foreground">
                    Unduh template, isi satu soal per baris. Kolom <b>mode</b>:
                    single_key (isi <b>kunci</b> dan <b>bobot</b>) atau
                    per_option (isi <b>skor_a</b>…<b>skor_e</b>). Soal
                    berkelompok: isi <b>kelompok</b> dan <b>bacaan</b> yang
                    sama. Gambar diunggah setelahnya lewat halaman edit soal.
                </p>
                <a href="/guru/soal/template" class="text-sm underline"
                    >Unduh template Excel</a
                >
                <form class="grid gap-3" @submit.prevent="doImport">
                    <input
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        class="text-sm"
                        @input="
                            importForm.file =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <InputError :message="importForm.errors.file" />
                    <Button
                        type="submit"
                        :disabled="!importForm.file || importForm.processing"
                        >Import</Button
                    >
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="groupOpen">
            <DialogContent>
                <DialogHeader
                    ><DialogTitle
                        >Bacaan untuk soal berkelompok</DialogTitle
                    ></DialogHeader
                >
                <form
                    class="grid gap-3"
                    @submit.prevent="
                        groupForm.post('/guru/soal/kelompok', {
                            forceFormData: true,
                        })
                    "
                >
                    <Field label="Judul bacaan" :error="groupForm.errors.title"
                        ><Input v-model="groupForm.title"
                    /></Field>
                    <Field label="Teks bacaan" :error="groupForm.errors.passage"
                        ><RichEditor
                            v-model="groupForm.passage"
                            compact
                            placeholder="Teks bacaan. Gambar bisa ditempel (Ctrl+V)."
                    /></Field>
                    <Field
                        label="Gambar (opsional)"
                        :error="groupForm.errors.image"
                    >
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="text-sm"
                            @input="
                                groupForm.image =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                    </Field>
                    <Button type="submit" :disabled="groupForm.processing"
                        >Simpan dan tambah soal</Button
                    >
                </form>
            </DialogContent>
        </Dialog>
    </Page>
</template>
