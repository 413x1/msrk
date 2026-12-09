<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import { formatDateTime, formatScore } from '@/lib/format';

defineProps<{
    attempts: {
        data: {
            id: number;
            test_set: string;
            type: string;
            score: number;
            submitted_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Riwayat nilai', href: '/riwayat-nilai' }],
    },
});
</script>

<template>
    <Head title="Riwayat nilai" />
    <Page>
        <PageHeader
            title="Riwayat nilai"
            description="Tetap bisa dilihat walau masa akses sudah habis."
        />
        <EmptyState
            v-if="attempts.data.length === 0"
            message="Belum ada test yang dikerjakan."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="a in attempts.data" :key="a.id">
                <Link
                    :href="`/pengerjaan/${a.id}/hasil`"
                    class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-accent"
                >
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{
                            a.test_set
                        }}</span>
                        <span class="text-xs text-muted-foreground"
                            >{{ a.type }} ·
                            {{ formatDateTime(a.submitted_at) }}</span
                        >
                    </span>
                    <b class="text-lg tabular-nums">{{
                        formatScore(a.score)
                    }}</b>
                </Link>
            </li>
        </ul>
        <Pagination :links="attempts.links" />
    </Page>
</template>
