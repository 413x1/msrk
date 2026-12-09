<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BarList from '@/components/msrk/BarList.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import ReportTabs from '@/components/msrk/ReportTabs.vue';
import StatCard from '@/components/msrk/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatRupiah } from '@/lib/format';

const props = defineProps<{
    from: string;
    to: string;
    total: number;
    count: number;
    byDay: { day: string; count: number; amount: number }[];
    byMonth: { month: string; count: number; amount: number }[];
    byProduct: { product: string; count: number; amount: number }[];
    byType: { type: string; count: number; amount: number }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/admin/laporan/penjualan' }],
    },
});

const from = ref(props.from);
const to = ref(props.to);
const apply = () =>
    router.get(
        '/admin/laporan/penjualan',
        { from: from.value, to: to.value },
        { preserveState: true },
    );
</script>

<template>
    <Head title="Laporan penjualan" />
    <Page>
        <PageHeader title="Laporan" />
        <ReportTabs />
        <div class="mb-6 flex flex-wrap items-end gap-2">
            <label class="grid gap-1 text-sm"
                >Dari <Input v-model="from" type="date"
            /></label>
            <label class="grid gap-1 text-sm"
                >Sampai <Input v-model="to" type="date"
            /></label>
            <Button @click="apply">Terapkan</Button>
            <Button as-child variant="outline"
                ><a
                    :href="`/admin/laporan/penjualan/excel?from=${from}&to=${to}`"
                    >Export Excel</a
                ></Button
            >
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <StatCard label="Total penjualan" :value="formatRupiah(total)" />
            <StatCard label="Pesanan terverifikasi" :value="count" />
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Per hari</h2>
                <BarList
                    :rows="
                        byDay.map((d) => ({
                            label: formatDate(d.day),
                            value: d.amount,
                            display: formatRupiah(d.amount),
                        }))
                    "
                />
                <p v-if="!byDay.length" class="text-sm text-muted-foreground">
                    Belum ada penjualan.
                </p>
            </section>
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Per bulan</h2>
                <BarList
                    :rows="
                        byMonth.map((d) => ({
                            label: d.month,
                            value: d.amount,
                            display: formatRupiah(d.amount),
                        }))
                    "
                />
            </section>
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Per produk</h2>
                <BarList
                    :rows="
                        byProduct.map((d) => ({
                            label: d.product,
                            value: d.amount,
                            display: `${formatRupiah(d.amount)} (${d.count})`,
                        }))
                    "
                />
            </section>
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Per cara beli</h2>
                <BarList
                    :rows="
                        byType.map((d) => ({
                            label: d.type,
                            value: d.amount,
                            display: `${formatRupiah(d.amount)} (${d.count})`,
                        }))
                    "
                />
            </section>
        </div>
    </Page>
</template>
