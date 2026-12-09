<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';

defineProps<{
    notifications: {
        data: {
            id: string;
            message: string;
            url: string | null;
            read: boolean;
            created_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Notifikasi', href: '/notifikasi' }] },
});
</script>

<template>
    <Head title="Notifikasi" />
    <Page>
        <PageHeader title="Notifikasi">
            <Button
                variant="outline"
                size="sm"
                @click="
                    router.post(
                        '/notifikasi/baca',
                        {},
                        { preserveScroll: true },
                    )
                "
                >Tandai semua dibaca</Button
            >
        </PageHeader>
        <EmptyState
            v-if="notifications.data.length === 0"
            message="Belum ada notifikasi."
        />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="n in notifications.data"
                :key="n.id"
                class="px-4 py-3"
                :class="n.read ? '' : 'bg-primary/5'"
            >
                <component
                    :is="n.url ? Link : 'div'"
                    :href="n.url ?? undefined"
                    class="block"
                >
                    <div class="text-sm" :class="n.read ? '' : 'font-medium'">
                        {{ n.message }}
                    </div>
                    <div class="text-xs text-muted-foreground">
                        {{ formatDateTime(n.created_at) }}
                    </div>
                </component>
            </li>
        </ul>
        <Pagination :links="notifications.links" />
    </Page>
</template>
