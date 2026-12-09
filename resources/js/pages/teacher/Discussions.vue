<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import { formatDateTime } from '@/lib/format';

defineProps<{
    threads: {
        data: {
            id: number;
            user: string;
            body: string;
            replies_count: number;
            is_hidden: boolean;
            where: string | null;
            material_id: number | null;
            created_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Diskusi', href: '/guru/diskusi' }] },
});
</script>

<template>
    <Head title="Diskusi" />
    <Page>
        <PageHeader
            title="Diskusi di kursus Anda"
            description="Jawab pertanyaan peserta dan sembunyikan postingan tidak pantas."
        />
        <EmptyState
            v-if="threads.data.length === 0"
            message="Belum ada pertanyaan."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="t in threads.data"
                :key="t.id"
                class="px-4 py-3"
                :class="t.is_hidden ? 'opacity-50' : ''"
            >
                <div class="text-xs text-muted-foreground">
                    {{ t.user }} · {{ t.where }} ·
                    {{ formatDateTime(t.created_at) }}
                </div>
                <p class="mt-1 text-sm">{{ t.body }}</p>
                <div class="mt-1 flex gap-3 text-xs">
                    <span
                        :class="
                            t.replies_count === 0
                                ? 'font-medium text-amber-700'
                                : 'text-muted-foreground'
                        "
                        >{{
                            t.replies_count === 0
                                ? 'Belum dijawab'
                                : `${t.replies_count} balasan`
                        }}</span
                    >
                    <Link
                        v-if="t.material_id"
                        :href="`/materi/${t.material_id}`"
                        class="underline"
                        >Buka dan balas</Link
                    >
                    <button
                        class="text-red-600 underline"
                        @click="
                            router.post(
                                `/diskusi/${t.id}/sembunyikan`,
                                {},
                                { preserveScroll: true },
                            )
                        "
                    >
                        {{ t.is_hidden ? 'Tampilkan' : 'Sembunyikan' }}
                    </button>
                </div>
            </li>
        </ul>
        <Pagination :links="threads.links" />
    </Page>
</template>
