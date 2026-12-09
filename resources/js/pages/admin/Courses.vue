<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import Textarea from '@/components/msrk/Textarea.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type Course = {
    id: number;
    title: string;
    description: string;
    exam_category_id: number;
    category: string;
    is_sequential: boolean;
    status: string;
    status_label: string;
    teacher_ids: number[];
    teachers: string[];
    access_categories: string[];
    subjects_count: number;
};
const props = defineProps<{
    courses: Course[];
    categories: { id: number; name: string }[];
    teachers: { id: number; name: string }[];
    accessCategories: { value: string; label: string }[];
    statuses: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kursus', href: '/admin/kursus' }] },
});

const open = ref(false);
const editing = ref<Course | null>(null);
const blank = () => ({
    exam_category_id: props.categories[0]?.id ?? null,
    title: '',
    description: '',
    is_sequential: false,
    status: 'terbit',
    teacher_ids: [] as number[],
    access_categories: [] as string[],
});
const form = useForm(blank());
const create = () => {
    editing.value = null;
    Object.assign(form, blank());
    form.clearErrors();
    open.value = true;
};
const edit = (c: Course) => {
    editing.value = c;
    form.clearErrors();
    Object.assign(form, {
        exam_category_id: c.exam_category_id,
        title: c.title,
        description: c.description,
        is_sequential: c.is_sequential,
        status: c.status,
        teacher_ids: [...c.teacher_ids],
        access_categories: [...c.access_categories],
    });
    open.value = true;
};
const submit = () => {
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) form.put(`/admin/kursus/${editing.value.id}`, opts);
    else form.post('/admin/kursus', opts);
};
</script>

<template>
    <Head title="Kursus" />
    <Page>
        <PageHeader
            title="Kursus"
            description="Atur kursus, guru pengampu, dan kategori akses."
        >
            <Button @click="create">+ Kursus</Button>
        </PageHeader>
        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="c in courses"
                :key="c.id"
                class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
            >
                <div class="min-w-0">
                    <div class="font-medium">{{ c.title }}</div>
                    <div class="text-xs text-muted-foreground">
                        {{ c.category }} · {{ c.subjects_count }} subject ·
                        guru: {{ c.teachers.join(', ') || '-' }} · akses:
                        {{ c.access_categories.join(', ') || '-' }}
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="c.status" :label="c.status_label" />
                    <Button as-child size="sm" variant="outline"
                        ><Link :href="`/guru/kursus/${c.id}`">Isi</Link></Button
                    >
                    <Button size="sm" variant="outline" @click="edit(c)"
                        >Edit</Button
                    >
                </div>
            </li>
        </ul>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90svh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle>{{
                        editing ? 'Edit kursus' : 'Kursus baru'
                    }}</DialogTitle></DialogHeader
                >
                <form class="grid gap-4" @submit.prevent="submit">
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
                    <Field label="Judul" :error="form.errors.title"
                        ><Input v-model="form.title"
                    /></Field>
                    <Field label="Deskripsi" :error="form.errors.description"
                        ><Textarea v-model="form.description"
                    /></Field>
                    <Field label="Status" :error="form.errors.status"
                        ><NativeSelect
                            v-model="form.status"
                            :options="statuses"
                    /></Field>
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.is_sequential"
                            type="checkbox"
                            class="size-4"
                        />
                        Materi wajib berurutan</label
                    >
                    <div class="grid gap-2">
                        <div class="text-sm font-medium">Kategori akses</div>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="a in accessCategories"
                                :key="a.value"
                                class="flex items-center gap-2 text-sm"
                                ><input
                                    v-model="form.access_categories"
                                    type="checkbox"
                                    :value="a.value"
                                    class="size-4"
                                />
                                {{ a.label }}</label
                            >
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <div class="text-sm font-medium">Guru pengampu</div>
                        <div
                            class="max-h-40 overflow-y-auto rounded-md border p-2"
                        >
                            <label
                                v-for="t in teachers"
                                :key="t.id"
                                class="flex items-center gap-2 py-1 text-sm"
                                ><input
                                    v-model="form.teacher_ids"
                                    type="checkbox"
                                    :value="t.id"
                                    class="size-4"
                                />
                                {{ t.name }}</label
                            >
                            <p
                                v-if="teachers.length === 0"
                                class="text-xs text-muted-foreground"
                            >
                                Belum ada guru.
                            </p>
                        </div>
                    </div>
                    <Button type="submit" :disabled="form.processing"
                        >Simpan</Button
                    >
                </form>
            </DialogContent>
        </Dialog>
    </Page>
</template>
