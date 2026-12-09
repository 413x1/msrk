<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Field from '@/components/msrk/Field.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import Textarea from '@/components/msrk/Textarea.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';

const props = defineProps<{
    isTeacher: boolean;
    applications: {
        id: number;
        profile: string;
        status: string;
        status_label: string;
        note: string | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ajukan jadi guru', href: '/ajukan-guru' }],
    },
});

const form = useForm({ profile: '' });
const pending = props.applications.some((a) => a.status === 'menunggu');
</script>

<template>
    <Head title="Ajukan jadi guru" />
    <Page>
        <PageHeader
            title="Ajukan jadi guru"
            description="Guru dapat membuat materi, soal, dan test set setelah disetujui admin."
        />
        <p v-if="isTeacher" class="rounded-xl border bg-card p-4 text-sm">
            Anda sudah menjadi guru. Menu guru tersedia di sidebar.
        </p>
        <form
            v-else-if="!pending"
            class="grid max-w-2xl gap-4"
            @submit.prevent="
                form.post('/ajukan-guru', { onSuccess: () => form.reset() })
            "
        >
            <Field
                label="Profil pengajar"
                hint="Ceritakan pengalaman mengajar, bidang yang dikuasai, dan alasan bergabung."
                :error="form.errors.profile"
            >
                <Textarea v-model="form.profile" class="min-h-40" />
            </Field>
            <Button type="submit" class="h-11 w-fit" :disabled="form.processing"
                >Kirim pengajuan</Button
            >
        </form>

        <h2 v-if="applications.length" class="mt-8 mb-3 font-semibold">
            Riwayat pengajuan
        </h2>
        <ul class="grid gap-3">
            <li
                v-for="a in applications"
                :key="a.id"
                class="rounded-xl border bg-card p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm text-muted-foreground">{{
                        formatDateTime(a.created_at)
                    }}</span>
                    <StatusBadge :status="a.status" :label="a.status_label" />
                </div>
                <p class="mt-2 text-sm whitespace-pre-line">{{ a.profile }}</p>
                <p v-if="a.note" class="mt-2 text-sm">
                    Catatan admin: {{ a.note }}
                </p>
            </li>
        </ul>
    </Page>
</template>
