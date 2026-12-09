<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import BarList from '@/components/msrk/BarList.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import ReportTabs from '@/components/msrk/ReportTabs.vue';
import StatCard from '@/components/msrk/StatCard.vue';
import { formatScore } from '@/lib/format';

const props = defineProps<{
    testSets: { id: number; title: string }[];
    selected: number | null;
    stats: {
        participants: number;
        attempts: number;
        average: number;
        highest: number | null;
        lowest: number | null;
        distribution: { range: string; total: number }[];
        top: {
            user: string;
            username: string | null;
            score: number;
            attempt_id: number;
        }[];
    } | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/admin/laporan/penjualan' }],
    },
});

const sel = ref(props.selected);
watch(sel, (v) =>
    router.get('/admin/laporan/hasil-test', v ? { test_set: v } : {}, {
        preserveState: true,
    }),
);
</script>

<template>
    <Head title="Laporan hasil test" />
    <Page>
        <PageHeader title="Laporan" />
        <ReportTabs />
        <NativeSelect
            v-model="sel"
            class="mb-6 max-w-md"
            :options="testSets.map((t) => ({ value: t.id, label: t.title }))"
            placeholder="Pilih test set…"
        />
        <template v-if="stats">
            <p class="mb-3 text-xs text-muted-foreground">
                Memakai nilai resmi (tertinggi) per peserta.
            </p>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <StatCard label="Peserta" :value="stats.participants" />
                <StatCard label="Percobaan" :value="stats.attempts" />
                <StatCard
                    label="Rata-rata"
                    :value="formatScore(stats.average)"
                />
                <StatCard
                    label="Tertinggi"
                    :value="formatScore(stats.highest)"
                />
                <StatCard label="Terendah" :value="formatScore(stats.lowest)" />
            </div>
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="mb-3 font-semibold">Sebaran nilai</h2>
                    <BarList
                        :rows="
                            stats.distribution.map((d) => ({
                                label: d.range,
                                value: d.total,
                            }))
                        "
                    />
                </section>
                <section class="rounded-xl border bg-card p-5">
                    <h2 class="mb-3 font-semibold">Peserta terbaik</h2>
                    <ol class="grid gap-1 text-sm">
                        <li
                            v-for="(t, i) in stats.top"
                            :key="t.attempt_id"
                            class="flex justify-between"
                        >
                            <span
                                >{{ i + 1 }}. {{ t.user }}
                                <span class="text-muted-foreground"
                                    >@{{ t.username }}</span
                                ></span
                            >
                            <Link
                                :href="`/pengerjaan/${t.attempt_id}/hasil`"
                                class="font-semibold tabular-nums underline"
                                >{{ formatScore(t.score) }}</Link
                            >
                        </li>
                    </ol>
                </section>
            </div>
        </template>
    </Page>
</template>
