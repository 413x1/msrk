<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatRupiah } from '@/lib/format';

defineProps<{
    orders: {
        data: {
            id: number;
            invoice_number: string;
            product: string;
            amount: number;
            status: string;
            status_label: string;
            created_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pesanan', href: '/pesanan' }] },
});
</script>

<template>
    <Head title="Pesanan" />
    <Page>
        <PageHeader title="Pesanan" description="Riwayat pembelian Anda.">
            <Button as-child variant="outline"
                ><Link href="/">Katalog</Link></Button
            >
        </PageHeader>
        <EmptyState
            v-if="orders.data.length === 0"
            message="Belum ada pesanan."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="o in orders.data" :key="o.id">
                <Link
                    :href="`/pesanan/${o.id}`"
                    class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 hover:bg-accent"
                >
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{
                            o.product
                        }}</span>
                        <span class="text-xs text-muted-foreground"
                            >{{ o.invoice_number }} ·
                            {{ formatDateTime(o.created_at) }}</span
                        >
                    </span>
                    <span class="flex items-center gap-3">
                        <span class="tabular-nums">{{
                            formatRupiah(o.amount)
                        }}</span>
                        <StatusBadge
                            :status="o.status"
                            :label="o.status_label"
                        />
                    </span>
                </Link>
            </li>
        </ul>
        <Pagination :links="orders.links" />
    </Page>
</template>
