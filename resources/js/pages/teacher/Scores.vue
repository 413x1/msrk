<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import { formatDateTime, formatScore } from '@/lib/format';

const props = defineProps<{
    testSets: { id: number; title: string }[];
    selected: number | null;
    attempts: {
        data: {
            id: number;
            user: string;
            username: string | null;
            test_set: string;
            score: number;
            submitted_at: string;
            tab_switch_count: number;
            reason: string | null;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Nilai Peserta', href: '/guru/nilai' }] },
});

const sel = ref(props.selected);
watch(sel, (v) =>
    router.get('/guru/nilai', v ? { test_set: v } : {}, {
        preserveState: true,
    }),
);
</script>

<template>
    <Head title="Nilai Peserta" />
    <Page>
        <PageHeader
            title="Nilai peserta"
            description="Test set milik Anda dan test set di kursus yang Anda ampu."
        />
        <NativeSelect
            v-model="sel"
            class="mb-4 max-w-md"
            :options="testSets.map((t) => ({ value: t.id, label: t.title }))"
            placeholder="Semua test set"
        />
        <EmptyState
            v-if="attempts.data.length === 0"
            message="Belum ada hasil."
        />
        <div v-else class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2">Peserta</th>
                        <th class="px-4 py-2">Test set</th>
                        <th class="px-4 py-2 text-right">Skor</th>
                        <th class="px-4 py-2">Selesai</th>
                        <th class="px-4 py-2 text-right">Pindah tab</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in attempts.data" :key="a.id" class="border-t">
                        <td class="px-4 py-2">
                            {{ a.user }}
                            <span class="text-xs text-muted-foreground"
                                >@{{ a.username }}</span
                            >
                        </td>
                        <td class="px-4 py-2">{{ a.test_set }}</td>
                        <td
                            class="px-4 py-2 text-right font-semibold tabular-nums"
                        >
                            <Link
                                :href="`/pengerjaan/${a.id}/hasil`"
                                class="underline"
                                >{{ formatScore(a.score) }}</Link
                            >
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ formatDateTime(a.submitted_at)
                            }}<span
                                v-if="a.reason"
                                class="text-xs text-muted-foreground"
                            >
                                · {{ a.reason }}</span
                            >
                        </td>
                        <td class="px-4 py-2 text-right tabular-nums">
                            {{ a.tab_switch_count }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="attempts.links" />
    </Page>
</template>
