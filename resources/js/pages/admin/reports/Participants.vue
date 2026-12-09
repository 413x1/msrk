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
import { formatDate } from '@/lib/format';

const props = defineProps<{
    from: string;
    to: string;
    totalUsers: number;
    activeToday: number;
    registrations: { day: string; total: number }[];
    dailyTestTakers: { day: string; total: number }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/admin/laporan/penjualan' }],
    },
});

const from = ref(props.from);
const to = ref(props.to);
</script>

<template>
    <Head title="Laporan peserta" />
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
            <Button
                @click="
                    router.get(
                        '/admin/laporan/peserta',
                        { from, to },
                        { preserveState: true },
                    )
                "
                >Terapkan</Button
            >
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <StatCard label="Total peserta" :value="totalUsers" />
            <StatCard label="Aktif hari ini" :value="activeToday" />
            <StatCard
                label="Pendaftar baru (periode)"
                :value="registrations.reduce((a, r) => a + r.total, 0)"
            />
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Pendaftar baru per hari</h2>
                <BarList
                    :rows="
                        registrations.map((r) => ({
                            label: formatDate(r.day),
                            value: r.total,
                        }))
                    "
                />
                <p
                    v-if="!registrations.length"
                    class="text-sm text-muted-foreground"
                >
                    Tidak ada.
                </p>
            </section>
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">
                    Peserta yang mengerjakan test per hari
                </h2>
                <BarList
                    :rows="
                        dailyTestTakers.map((r) => ({
                            label: formatDate(r.day),
                            value: r.total,
                        }))
                    "
                />
                <p
                    v-if="!dailyTestTakers.length"
                    class="text-sm text-muted-foreground"
                >
                    Tidak ada.
                </p>
            </section>
        </div>
    </Page>
</template>
