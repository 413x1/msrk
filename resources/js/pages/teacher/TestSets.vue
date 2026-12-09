<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    testSets: {
        id: number;
        title: string;
        type_label: string;
        category: string;
        status: string;
        status_label: string;
        review_note: string | null;
        owner: string;
        subtests_count: number;
        attempts_count: number;
        access_categories: string[];
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Test Set', href: '/guru/test-set' }] },
});
</script>

<template>
    <Head title="Test Set" />
    <Page>
        <PageHeader
            title="Test Set"
            description="Kuis, tryout, dan test dengan subtes dan timer."
        >
            <Button as-child
                ><Link href="/guru/test-set/baru">+ Test set</Link></Button
            >
        </PageHeader>
        <EmptyState
            v-if="testSets.length === 0"
            message="Belum ada test set."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="t in testSets" :key="t.id">
                <Link
                    :href="`/guru/test-set/${t.id}/edit`"
                    class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 hover:bg-accent"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">{{ t.title }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ t.type_label }} · {{ t.category }} ·
                            {{ t.subtests_count }} subtes ·
                            {{ t.attempts_count }} percobaan · {{ t.owner }}
                            <span v-if="t.access_categories.length">
                                · akses:
                                {{ t.access_categories.join(', ') }}</span
                            >
                            <span v-if="t.review_note" class="text-red-600">
                                · {{ t.review_note }}</span
                            >
                        </span>
                    </span>
                    <StatusBadge :status="t.status" :label="t.status_label" />
                </Link>
            </li>
        </ul>
    </Page>
</template>
