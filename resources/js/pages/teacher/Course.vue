<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Material = {
    id: number;
    title: string;
    author: string;
    status: string;
    status_label: string;
    review_note: string | null;
    can_edit: boolean;
};
const props = defineProps<{
    course: {
        id: number;
        title: string;
        category: string;
        is_sequential: boolean;
        teachers: string[];
    };
    subjects: {
        id: number;
        title: string;
        sort_order: number;
        materials: Material[];
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Konten', href: '/guru/kursus' }] },
});

const subjectForm = useForm({ title: '' });
const addSubject = () =>
    subjectForm.post(`/guru/kursus/${props.course.id}/subject`, {
        preserveScroll: true,
        onSuccess: () => subjectForm.reset(),
    });
const editing = ref<number | null>(null);
const editTitle = ref('');
const editOrder = ref(0);
const startEdit = (s: { id: number; title: string; sort_order: number }) => {
    editing.value = s.id;
    editTitle.value = s.title;
    editOrder.value = s.sort_order;
};
const saveSubject = (id: number) =>
    router.put(
        `/guru/subject/${id}`,
        { title: editTitle.value, sort_order: editOrder.value },
        { preserveScroll: true, onSuccess: () => (editing.value = null) },
    );
</script>

<template>
    <Head :title="course.title" />
    <Page>
        <PageHeader
            :title="course.title"
            :description="`${course.category} · Guru: ${course.teachers.join(', ')}${course.is_sequential ? ' · berurutan' : ''}`"
        >
            <Button as-child variant="outline"
                ><Link :href="`/kursus/${course.id}`"
                    >Lihat sebagai peserta</Link
                ></Button
            >
        </PageHeader>

        <div class="grid gap-4">
            <section
                v-for="s in subjects"
                :key="s.id"
                class="rounded-xl border bg-card"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b px-5 py-3"
                >
                    <template v-if="editing === s.id">
                        <div class="flex flex-1 flex-wrap gap-2">
                            <Input v-model="editTitle" class="max-w-sm" />
                            <Input
                                v-model.number="editOrder"
                                type="number"
                                class="w-24"
                                aria-label="Urutan"
                            />
                            <Button size="sm" @click="saveSubject(s.id)"
                                >Simpan</Button
                            >
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="editing = null"
                                >Batal</Button
                            >
                        </div>
                    </template>
                    <template v-else>
                        <h2 class="font-semibold">{{ s.title }}</h2>
                        <div class="flex gap-2">
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="startEdit(s)"
                                >Ubah</Button
                            >
                            <ConfirmButton
                                :url="`/guru/subject/${s.id}`"
                                method="delete"
                                title="Hapus subject?"
                                variant="ghost"
                                confirm-label="Hapus"
                                >Hapus</ConfirmButton
                            >
                            <Button as-child size="sm"
                                ><Link
                                    :href="`/guru/subject/${s.id}/materi/baru`"
                                    >+ Materi</Link
                                ></Button
                            >
                        </div>
                    </template>
                </div>
                <ul class="divide-y">
                    <li
                        v-for="m in s.materials"
                        :key="m.id"
                        class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm"
                    >
                        <div class="min-w-0">
                            <div class="font-medium">{{ m.title }}</div>
                            <div class="text-xs text-muted-foreground">
                                oleh {{ m.author
                                }}<span v-if="m.review_note">
                                    · catatan admin: {{ m.review_note }}</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <StatusBadge
                                :status="m.status"
                                :label="m.status_label"
                            />
                            <Button
                                v-if="m.can_edit"
                                as-child
                                size="sm"
                                variant="outline"
                                ><Link :href="`/guru/materi/${m.id}/edit`"
                                    >Edit</Link
                                ></Button
                            >
                        </div>
                    </li>
                    <li
                        v-if="s.materials.length === 0"
                        class="px-5 py-3 text-sm text-muted-foreground"
                    >
                        Belum ada materi.
                    </li>
                </ul>
            </section>
        </div>

        <form class="mt-6 flex max-w-lg gap-2" @submit.prevent="addSubject">
            <Input
                v-model="subjectForm.title"
                placeholder="Judul subject baru"
            />
            <Button
                type="submit"
                :disabled="!subjectForm.title || subjectForm.processing"
                >Tambah subject</Button
            >
        </form>
    </Page>
</template>
