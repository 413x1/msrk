<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';

defineProps<{
    courses: {
        id: number;
        title: string;
        description: string;
        category: string;
        access_categories: string[];
        can_access: boolean;
        progress: number;
        material_count: number;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kursus', href: '/kursus' }] },
});
</script>

<template>
    <Head title="Kursus" />
    <Page>
        <PageHeader
            title="Kursus"
            description="Kursus yang bisa Anda akses tampil paling atas."
        />
        <EmptyState
            v-if="courses.length === 0"
            message="Belum ada kursus yang terbit."
        />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="c in courses"
                :key="c.id"
                :href="`/kursus/${c.id}`"
                class="flex flex-col rounded-xl border p-5 hover:bg-accent"
            >
                <div
                    class="flex items-center justify-between text-xs text-muted-foreground uppercase"
                >
                    <span>{{ c.category }}</span>
                    <span
                        v-if="c.access_categories.includes('gratis')"
                        class="text-green-700 dark:text-green-400"
                        >Gratis</span
                    >
                    <Lock v-else-if="!c.can_access" class="size-4" />
                </div>
                <div class="mt-1 font-semibold">{{ c.title }}</div>
                <div class="mt-1 line-clamp-2 text-sm text-muted-foreground">
                    {{ c.description }}
                </div>
                <div v-if="c.can_access" class="mt-auto pt-4">
                    <div class="h-2 rounded-full bg-muted">
                        <div
                            class="h-2 rounded-full bg-primary"
                            :style="{ width: c.progress + '%' }"
                        />
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ c.progress }}% dari {{ c.material_count }} materi
                    </div>
                </div>
            </Link>
        </div>
    </Page>
</template>
