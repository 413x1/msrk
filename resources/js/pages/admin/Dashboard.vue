<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatCard from '@/components/msrk/StatCard.vue';
import { formatDateTime, formatRupiah } from '@/lib/format';

defineProps<{
    tasks: {
        orders: number;
        applications: number;
        materials: number;
        questions: number;
        testSets: number;
        prices: number;
        failedJobs: number;
    };
    latestOrders: {
        id: number;
        invoice_number: string;
        user: string;
        product: string;
        amount: number;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Dashboard Tugas', href: '/admin' }] },
});
</script>

<template>
    <Head title="Dashboard Tugas" />
    <Page>
        <PageHeader
            title="Dashboard tugas"
            description="Pekerjaan yang menunggu tindakan Anda."
        />
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <StatCard
                label="Pesanan menunggu verifikasi"
                :value="tasks.orders"
                href="/admin/pesanan"
                :highlight="tasks.orders > 0"
            />
            <StatCard
                label="Pengajuan guru"
                :value="tasks.applications"
                href="/admin/pengajuan-guru"
                :highlight="tasks.applications > 0"
            />
            <StatCard
                label="Materi menunggu"
                :value="tasks.materials"
                href="/admin/persetujuan"
                :highlight="tasks.materials > 0"
            />
            <StatCard
                label="Soal menunggu"
                :value="tasks.questions"
                href="/admin/persetujuan"
                :highlight="tasks.questions > 0"
            />
            <StatCard
                label="Test set menunggu"
                :value="tasks.testSets"
                href="/admin/persetujuan"
                :highlight="tasks.testSets > 0"
            />
            <StatCard
                label="Harga menunggu"
                :value="tasks.prices"
                href="/admin/persetujuan"
                :highlight="tasks.prices > 0"
            />
            <StatCard
                label="Job gagal"
                :value="tasks.failedJobs"
                :highlight="tasks.failedJobs > 0"
            />
        </div>

        <section class="mt-8">
            <h2 class="mb-3 font-semibold">
                Pesanan terlama menunggu verifikasi
            </h2>
            <p
                v-if="latestOrders.length === 0"
                class="text-sm text-muted-foreground"
            >
                Tidak ada.
            </p>
            <ul v-else class="divide-y rounded-xl border bg-card">
                <li v-for="o in latestOrders" :key="o.id">
                    <Link
                        href="/admin/pesanan"
                        class="flex flex-wrap justify-between gap-2 px-4 py-3 text-sm hover:bg-accent"
                    >
                        <span
                            >{{ o.invoice_number }} · {{ o.user }} ·
                            {{ o.product }}</span
                        >
                        <span class="text-muted-foreground"
                            >{{ formatRupiah(o.amount) }} ·
                            {{ formatDateTime(o.created_at) }}</span
                        >
                    </Link>
                </li>
            </ul>
        </section>
    </Page>
</template>
