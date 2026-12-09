<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import ReportTabs from '@/components/msrk/ReportTabs.vue';
import { formatDateTime } from '@/lib/format';

defineProps<{
    logs: {
        data: {
            id: number;
            admin: string;
            action: string;
            subject: string | null;
            data: Record<string, unknown> | null;
            created_at: string;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Log Aktivitas', href: '/admin/log-aktivitas' }],
    },
});
</script>

<template>
    <Head title="Log aktivitas" />
    <Page>
        <PageHeader
            title="Log aktivitas admin"
            description="Verifikasi, persetujuan, dan perubahan akses."
        />
        <ReportTabs />
        <div class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2">Waktu</th>
                        <th class="px-4 py-2">Aksi</th>
                        <th class="px-4 py-2">Objek</th>
                        <th class="px-4 py-2">Data</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="l in logs.data"
                        :key="l.id"
                        class="border-t align-top"
                    >
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ formatDateTime(l.created_at) }}
                        </td>
                        <td class="px-4 py-2 font-mono text-xs">
                            {{ l.action }}
                        </td>
                        <td class="px-4 py-2 text-xs">
                            {{ l.subject ?? '-' }}
                        </td>
                        <td class="px-4 py-2">
                            <code class="text-xs break-all">{{
                                l.data && Object.keys(l.data).length
                                    ? JSON.stringify(l.data)
                                    : ''
                            }}</code>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="logs.links" />
    </Page>
</template>
