<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import ReportTabs from '@/components/msrk/ReportTabs.vue';
import StatCard from '@/components/msrk/StatCard.vue';
import { formatDateTime } from '@/lib/format';

defineProps<{
    activeCount: number;
    expiringSoon: {
        id: number;
        user_id: number;
        user: string;
        email: string;
        title: string;
        ends_at: string;
    }[];
    byScope: { scope: string; total: number }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/admin/laporan/penjualan' }],
    },
});
</script>

<template>
    <Head title="Laporan akses" />
    <Page>
        <PageHeader title="Laporan" />
        <ReportTabs />
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <StatCard label="Akses aktif" :value="activeCount" />
            <StatCard
                v-for="s in byScope"
                :key="s.scope"
                :label="s.scope"
                :value="s.total"
            />
            <StatCard
                label="Habis dalam 7 hari"
                :value="expiringSoon.length"
                :highlight="expiringSoon.length > 0"
            />
        </div>
        <h2 class="mt-8 mb-3 font-semibold">Akan habis dalam 7 hari</h2>
        <p v-if="!expiringSoon.length" class="text-sm text-muted-foreground">
            Tidak ada.
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="e in expiringSoon" :key="e.id">
                <Link
                    :href="`/admin/pengguna/${e.user_id}`"
                    class="flex flex-wrap justify-between gap-2 px-4 py-3 text-sm hover:bg-accent"
                >
                    <span
                        >{{ e.user }}
                        <span class="text-muted-foreground"
                            >· {{ e.email }}</span
                        >
                        · {{ e.title }}</span
                    >
                    <span class="text-muted-foreground">{{
                        formatDateTime(e.ends_at)
                    }}</span>
                </Link>
            </li>
        </ul>
    </Page>
</template>
