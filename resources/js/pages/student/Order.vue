<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatCountdown, formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps<{
    order: {
        id: number;
        invoice_number: string;
        product: string;
        amount: number;
        status: string;
        status_label: string;
        expires_at: string;
        created_at: string;
        verified_at: string | null;
        reject_note: string | null;
        bank: {
            bank_name: string;
            account_number: string;
            holder_name: string;
        };
        proof_url: string | null;
        server_now: string;
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pesanan', href: '/pesanan' }] },
});

const offset = new Date(props.order.server_now).getTime() - Date.now();
const now = ref(Date.now() + offset);
const remaining = computed(() =>
    Math.max(
        0,
        (new Date(props.order.expires_at).getTime() - now.value) / 1000,
    ),
);
let t: number | undefined;
onMounted(() => {
    t = window.setInterval(() => {
        now.value = Date.now() + offset;
        if (props.order.status === 'menunggu_bukti' && remaining.value <= 0) {
            window.clearInterval(t);
            router.reload();
        }
    }, 1000);
});
onBeforeUnmount(() => window.clearInterval(t));

const form = useForm({ proof: null as File | null });
const upload = () =>
    form.post(`/pesanan/${props.order.id}/bukti`, {
        forceFormData: true,
        preserveScroll: true,
    });
const copy = (text: string) =>
    navigator.clipboard?.writeText(text).then(() => toast.success('Disalin'));
</script>

<template>
    <Head :title="order.invoice_number" />
    <Page>
        <PageHeader :title="order.product" :description="order.invoice_number">
            <StatusBadge :status="order.status" :label="order.status_label" />
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-5">
                <h2 class="font-semibold">Pembayaran</h2>
                <div class="mt-3 text-sm text-muted-foreground">
                    Transfer tepat sejumlah
                </div>
                <div
                    class="flex items-center gap-2 text-3xl font-bold tabular-nums"
                >
                    {{ formatRupiah(order.amount) }}
                    <button
                        class="rounded p-2 hover:bg-accent"
                        aria-label="Salin nominal"
                        @click="copy(String(order.amount))"
                    >
                        <Copy class="size-4" />
                    </button>
                </div>
                <div class="mt-4 rounded-lg bg-muted/50 p-4">
                    <div class="text-sm text-muted-foreground">
                        {{ order.bank.bank_name }}
                    </div>
                    <div
                        class="flex items-center gap-2 font-mono text-xl font-semibold"
                    >
                        {{ order.bank.account_number }}
                        <button
                            class="rounded p-2 hover:bg-accent"
                            aria-label="Salin nomor rekening"
                            @click="copy(order.bank.account_number)"
                        >
                            <Copy class="size-4" />
                        </button>
                    </div>
                    <div class="text-sm">a.n. {{ order.bank.holder_name }}</div>
                </div>
                <dl class="mt-4 grid gap-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Dibuat</dt>
                        <dd>{{ formatDateTime(order.created_at) }}</dd>
                    </div>
                    <div v-if="order.verified_at" class="flex justify-between">
                        <dt class="text-muted-foreground">Diproses</dt>
                        <dd>{{ formatDateTime(order.verified_at) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border bg-card p-5">
                <template v-if="order.status === 'menunggu_bukti'">
                    <h2 class="font-semibold">Unggah bukti transfer</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Batas unggah: {{ formatDateTime(order.expires_at) }}
                    </p>
                    <div
                        class="mt-3 font-mono text-4xl font-bold tabular-nums"
                        :class="remaining < 600 ? 'text-red-600' : ''"
                    >
                        {{ formatCountdown(remaining) }}
                    </div>
                    <form class="mt-4 grid gap-3" @submit.prevent="upload">
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            class="text-sm"
                            @input="
                                form.proof =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                        <p class="text-xs text-muted-foreground">
                            JPG, PNG, WebP, atau PDF. Maksimal 2 MB.
                        </p>
                        <InputError :message="form.errors.proof" />
                        <Button
                            type="submit"
                            class="h-11"
                            :disabled="!form.proof || form.processing"
                            >Kirim bukti</Button
                        >
                    </form>
                </template>
                <template v-else-if="order.status === 'menunggu_verifikasi'">
                    <h2 class="font-semibold">Menunggu verifikasi admin</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Bukti transfer sudah diterima. Akses terbuka otomatis
                        setelah admin memverifikasi.
                    </p>
                </template>
                <template v-else-if="order.status === 'diverifikasi'">
                    <h2 class="font-semibold">Pembayaran diverifikasi</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Akses Anda sudah aktif. Invoice juga dikirim ke email.
                    </p>
                    <Button as-child variant="outline" class="mt-4"
                        ><a
                            :href="`/pesanan/${order.id}/invoice`"
                            target="_blank"
                            >Lihat invoice (PDF)</a
                        ></Button
                    >
                </template>
                <template v-else-if="order.status === 'ditolak'">
                    <h2 class="font-semibold">Pembayaran ditolak</h2>
                    <p class="mt-2 text-sm">
                        Catatan admin: {{ order.reject_note }}
                    </p>
                </template>
                <template v-else>
                    <h2 class="font-semibold">Pesanan kedaluwarsa</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Bukti tidak diunggah dalam 1 jam. Silakan buat pesanan
                        baru dari katalog.
                    </p>
                </template>
                <a
                    v-if="order.proof_url"
                    :href="order.proof_url"
                    target="_blank"
                    class="mt-4 inline-block text-sm underline"
                    >Lihat bukti yang diunggah</a
                >
            </section>
        </div>
    </Page>
</template>
