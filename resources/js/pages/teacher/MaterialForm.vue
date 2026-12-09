<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import Field from '@/components/msrk/Field.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    subject: { id: number; title: string; course_id: number; course: string };
    material: {
        id: number;
        title: string;
        body: string | null;
        youtube_url: string | null;
        allow_download: boolean;
        sort_order: number;
        status: string;
        status_label: string;
        review_note: string | null;
        files: {
            id: number;
            kind: string;
            name: string | null;
            size: number;
            url: string | null;
        }[];
    } | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Konten', href: '/guru/kursus' }] },
});

const mf = useForm({
    title: props.material?.title ?? '',
    body: props.material?.body ?? '',
    youtube_url: props.material?.youtube_url ?? '',
    allow_download: props.material?.allow_download ?? false,
    sort_order: props.material?.sort_order ?? null,
});
const save = () =>
    props.material
        ? mf.put(`/guru/materi/${props.material.id}`, { preserveScroll: true })
        : mf.post(`/guru/subject/${props.subject.id}/materi`);

const uf = useForm({ file: null as File | null });
const ytPlaceholder = 'https://youtu.be/kode-video';
const fileKey = Date.now();
let fileEl: HTMLInputElement | null = null;
const pickFile = (e: Event) => {
    fileEl = e.target as HTMLInputElement;
    uf.file = fileEl.files?.[0] ?? null;
};
const upload = () =>
    uf.post(`/guru/materi/${props.material!.id}/file`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uf.reset();
            if (fileEl) fileEl.value = '';
        },
    });
</script>

<template>
    <Head :title="material ? 'Edit materi' : 'Materi baru'" />
    <Page>
        <Link
            :href="`/guru/kursus/${subject.course_id}`"
            class="text-sm text-muted-foreground hover:underline"
            >‹ {{ subject.course }} · {{ subject.title }}</Link
        >
        <PageHeader
            :title="material ? material.title : 'Materi baru'"
            class="mt-2"
        >
            <template v-if="material">
                <StatusBadge
                    :status="material.status"
                    :label="material.status_label"
                />
                <Button
                    v-if="['draf', 'ditolak'].includes(material.status)"
                    size="sm"
                    @click="
                        router.post(
                            `/guru/materi/${material.id}/ajukan`,
                            {},
                            { preserveScroll: true },
                        )
                    "
                    >Ajukan terbit</Button
                >
                <Button as-child size="sm" variant="outline"
                    ><Link :href="`/materi/${material.id}`"
                        >Pratinjau</Link
                    ></Button
                >
            </template>
        </PageHeader>
        <p
            v-if="material?.review_note"
            class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"
        >
            Catatan admin: {{ material.review_note }}
        </p>

        <form class="grid max-w-3xl gap-5" @submit.prevent="save">
            <Field label="Judul" :error="mf.errors.title"
                ><Input v-model="mf.title" required
            /></Field>
            <Field
                label="Link video YouTube (publik)"
                hint="Tempel link video YouTube yang bersifat publik."
                :error="mf.errors.youtube_url"
            >
                <Input
                    v-model="mf.youtube_url"
                    type="url"
                    :placeholder="ytPlaceholder"
                />
            </Field>
            <Field
                label="Teks materi"
                hint="Teks biasa, baris baru dipertahankan."
                :error="mf.errors.body"
            >
                <textarea
                    v-model="mf.body"
                    class="min-h-64 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base md:text-sm"
                />
            </Field>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="mf.allow_download"
                        type="checkbox"
                        class="size-4"
                    />
                    Izinkan unduh dokumen</label
                >
                <label class="flex items-center gap-2 text-sm"
                    >Urutan
                    <Input
                        v-model.number="mf.sort_order"
                        type="number"
                        class="w-24"
                /></label>
            </div>
            <p class="text-xs text-muted-foreground">
                Materi guru terbit setelah disetujui admin. Mengubah materi yang
                sudah terbit akan mengajukannya ulang.
            </p>
            <div class="flex gap-2">
                <Button type="submit" class="h-11" :disabled="mf.processing"
                    >Simpan</Button
                >
                <ConfirmButton
                    v-if="material"
                    :url="`/guru/materi/${material.id}`"
                    method="delete"
                    title="Hapus materi ini?"
                    variant="destructive"
                    size="lg"
                    confirm-label="Hapus"
                    >Hapus</ConfirmButton
                >
            </div>
        </form>

        <section
            v-if="material"
            class="mt-10 max-w-3xl rounded-xl border bg-card p-5"
        >
            <h2 class="font-semibold">Gambar dan dokumen PDF</h2>
            <p class="text-sm text-muted-foreground">
                Maksimal 2 MB per file. Gambar JPG/PNG/WebP dikompres otomatis.
            </p>
            <ul class="mt-3 divide-y">
                <li
                    v-for="f in material.files"
                    :key="f.id"
                    class="flex items-center justify-between gap-2 py-2 text-sm"
                >
                    <a
                        :href="f.url ?? '#'"
                        target="_blank"
                        class="truncate underline"
                        >{{ f.kind === 'pdf' ? 'PDF' : 'Gambar' }}:
                        {{ f.name }}</a
                    >
                    <ConfirmButton
                        :url="`/guru/materi/${material.id}/file/${f.id}`"
                        method="delete"
                        title="Hapus file?"
                        variant="ghost"
                        confirm-label="Hapus"
                        >Hapus</ConfirmButton
                    >
                </li>
            </ul>
            <form
                class="mt-3 flex flex-wrap items-center gap-2"
                @submit.prevent="upload"
            >
                <input
                    :key="fileKey"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,application/pdf"
                    class="text-sm"
                    @input="pickFile"
                />
                <Button
                    type="submit"
                    size="sm"
                    :disabled="!uf.file || uf.processing"
                    >Unggah</Button
                >
            </form>
            <InputError :message="uf.errors.file" />
        </section>
    </Page>
</template>
