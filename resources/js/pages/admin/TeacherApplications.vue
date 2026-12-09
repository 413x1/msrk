<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { formatDateTime } from '@/lib/format';

defineProps<{
    status: string;
    applications: {
        data: {
            id: number;
            user: {
                id: number;
                name: string;
                email: string;
                username: string | null;
            };
            profile: string;
            status: string;
            status_label: string;
            note: string | null;
            created_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pengajuan Guru', href: '/admin/pengajuan-guru' },
        ],
    },
});
</script>

<template>
    <Head title="Pengajuan Guru" />
    <Page>
        <PageHeader title="Pengajuan guru" />
        <div class="mb-4 flex gap-2">
            <button
                v-for="s in [
                    ['menunggu', 'Menunggu'],
                    ['disetujui', 'Disetujui'],
                    ['ditolak', 'Ditolak'],
                    ['semua', 'Semua'],
                ]"
                :key="s[0]"
                class="min-h-10 rounded-full border px-4 text-sm"
                :class="
                    status === s[0] ? 'bg-primary text-primary-foreground' : ''
                "
                @click="router.get('/admin/pengajuan-guru', { status: s[0] })"
            >
                {{ s[1] }}
            </button>
        </div>
        <EmptyState
            v-if="applications.data.length === 0"
            message="Tidak ada pengajuan."
        />
        <ul class="grid gap-3">
            <li
                v-for="a in applications.data"
                :key="a.id"
                class="rounded-xl border bg-card p-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Link
                        :href="`/admin/pengguna/${a.user.id}`"
                        class="font-medium underline"
                        >{{ a.user.name }}</Link
                    >
                    <StatusBadge :status="a.status" :label="a.status_label" />
                </div>
                <div class="text-xs text-muted-foreground">
                    {{ a.user.email }} · {{ formatDateTime(a.created_at) }}
                </div>
                <p class="mt-2 text-sm whitespace-pre-line">{{ a.profile }}</p>
                <p v-if="a.note" class="mt-2 text-sm">Catatan: {{ a.note }}</p>
                <div v-if="a.status === 'menunggu'" class="mt-3 flex gap-2">
                    <ConfirmButton
                        :url="`/admin/pengajuan-guru/${a.id}/setujui`"
                        title="Setujui pengajuan?"
                        description="Role guru ditambahkan dan peserta mendapat notifikasi."
                        >Setujui</ConfirmButton
                    >
                    <ConfirmButton
                        :url="`/admin/pengajuan-guru/${a.id}/tolak`"
                        title="Tolak pengajuan?"
                        variant="destructive"
                        with-note
                        note-label="Alasan penolakan"
                        confirm-label="Tolak"
                        >Tolak</ConfirmButton
                    >
                </div>
            </li>
        </ul>
        <Pagination :links="applications.links" />
    </Page>
</template>
