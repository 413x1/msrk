<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Input } from '@/components/ui/input';
import { formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps<{
    status: string;
    statuses: { value: string; label: string }[];
    orders: {
        data: {
            id: number;
            invoice_number: string;
            user: string;
            email: string;
            product: string;
            amount: number;
            status: string;
            status_label: string;
            proof_url: string | null;
            proof_is_pdf: boolean;
            created_at: string;
            reject_note: string | null;
        }[];
        links: any[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pesanan', href: '/admin/pesanan' }] },
});

const status = ref(props.status);
const q = ref('');
let t: number | undefined;
watch([status, q], () => {
    window.clearTimeout(t);
    t = window.setTimeout(
        () =>
            router.get(
                '/admin/pesanan',
                { status: status.value, q: q.value || undefined },
                { preserveState: true, replace: true },
            ),
        300,
    );
});
</script>

<template>
    <Head title="Pesanan" />
    <Page>
        <PageHeader
            title="Verifikasi pesanan"
            description="Cocokkan bukti transfer dengan nominal sebelum memverifikasi."
        />
        <div class="mb-4 grid gap-2 sm:grid-cols-3">
            <NativeSelect
                v-model="status"
                :options="[
                    ...statuses,
                    { value: 'semua', label: 'Semua status' },
                ]"
            />
            <Input
                v-model="q"
                class="sm:col-span-2"
                placeholder="Cari nomor invoice…"
            />
        </div>
        <EmptyState
            v-if="orders.data.length === 0"
            message="Tidak ada pesanan."
        />
        <div class="grid gap-3">
            <article
                v-for="o in orders.data"
                :key="o.id"
                class="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_auto]"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <b>{{ o.invoice_number }}</b>
                        <StatusBadge
                            :status="o.status"
                            :label="o.status_label"
                        />
                    </div>
                    <div class="mt-1 text-sm">{{ o.user }} · {{ o.email }}</div>
                    <div class="text-sm text-muted-foreground">
                        {{ o.product }} · {{ formatDateTime(o.created_at) }}
                    </div>
                    <div class="mt-1 text-xl font-bold tabular-nums">
                        {{ formatRupiah(o.amount) }}
                    </div>
                    <p v-if="o.reject_note" class="mt-1 text-sm text-red-600">
                        {{ o.reject_note }}
                    </p>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <a
                        v-if="o.proof_url"
                        :href="o.proof_url"
                        target="_blank"
                        class="block"
                    >
                        <img
                            v-if="!o.proof_is_pdf"
                            :src="o.proof_url"
                            alt="Bukti transfer"
                            class="max-h-40 rounded border"
                        />
                        <span v-else class="text-sm underline"
                            >Lihat bukti (PDF)</span
                        >
                    </a>
                    <div
                        v-if="o.status === 'menunggu_verifikasi'"
                        class="flex gap-2"
                    >
                        <ConfirmButton
                            :url="`/admin/pesanan/${o.id}/verifikasi`"
                            title="Verifikasi pembayaran?"
                            :description="`Akses ${o.product} untuk ${o.user} dibuka mulai sekarang.`"
                            confirm-label="Verifikasi"
                            >Verifikasi</ConfirmButton
                        >
                        <ConfirmButton
                            :url="`/admin/pesanan/${o.id}/tolak`"
                            title="Tolak pembayaran?"
                            variant="destructive"
                            with-note
                            note-label="Alasan (dikirim ke peserta)"
                            confirm-label="Tolak"
                            >Tolak</ConfirmButton
                        >
                    </div>
                </div>
            </article>
        </div>
        <Pagination :links="orders.links" />
    </Page>
</template>
