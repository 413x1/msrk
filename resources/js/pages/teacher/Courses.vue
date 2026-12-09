<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';

defineProps<{
    courses: {
        id: number;
        title: string;
        category: string;
        status: string;
        status_label: string;
        subjects_count: number;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Konten', href: '/guru/kursus' }] },
});
</script>

<template>
    <Head title="Konten" />
    <Page>
        <PageHeader
            title="Kursus yang diampu"
            description="Kelola subject dan materi Anda. Kursus dibuat oleh admin."
        />
        <EmptyState
            v-if="courses.length === 0"
            message="Anda belum ditugaskan ke kursus mana pun. Hubungi admin."
        />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="c in courses"
                :key="c.id"
                :href="`/guru/kursus/${c.id}`"
                class="rounded-xl border p-5 hover:bg-accent"
            >
                <div
                    class="flex items-center justify-between text-xs text-muted-foreground uppercase"
                >
                    <span>{{ c.category }}</span>
                    <StatusBadge :status="c.status" :label="c.status_label" />
                </div>
                <div class="mt-1 font-semibold">{{ c.title }}</div>
                <div class="mt-2 text-sm text-muted-foreground">
                    {{ c.subjects_count }} subject
                </div>
            </Link>
        </div>
    </Page>
</template>
