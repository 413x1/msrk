<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';

type Ent = {
    id: number;
    title: string;
    scope: string;
    source: string;
    status: string;
    status_label: string;
    starts_at: string;
    ends_at: string;
};
const props = defineProps<{
    user: {
        id: number;
        name: string;
        username: string | null;
        email: string;
        phone_wa: string | null;
        gender: string | null;
        birth_date: string | null;
        is_admin: boolean;
        is_teacher: boolean;
        google: boolean;
        verified: boolean;
        created_at: string;
        devices: { label: string; ip: string; last_active_at: string }[];
    };
    entitlements: Ent[];
    orders: {
        id: number;
        invoice_number: string;
        product: string;
        amount: number;
        status: string;
        status_label: string;
        created_at: string;
    }[];
    products: { id: number; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pengguna', href: '/admin/pengguna' }] },
});

const grant = useForm({ product_id: null as number | null });
const extendFor = ref<Ent | null>(null);
const endsAt = ref('');
const openExtend = (e: Ent) => {
    extendFor.value = e;
    endsAt.value = (e.ends_at ?? '').slice(0, 10);
};
const doExtend = () =>
    router.post(
        `/admin/akses/${extendFor.value!.id}/${extendFor.value!.status === 'aktif' ? 'perpanjang' : 'buka'}`,
        { ends_at: endsAt.value },
        { preserveScroll: true, onSuccess: () => (extendFor.value = null) },
    );
void props;
</script>

<template>
    <Head :title="user.name" />
    <Page>
        <PageHeader
            :title="user.name"
            :description="`@${user.username ?? '-'} · ${user.email}`"
        >
            <ConfirmButton
                v-if="!user.is_admin"
                :url="`/admin/pengguna/${user.id}/guru`"
                :title="user.is_teacher ? 'Cabut role guru?' : 'Jadikan guru?'"
                :variant="user.is_teacher ? 'destructive' : 'default'"
                >{{
                    user.is_teacher ? 'Cabut role guru' : 'Jadikan guru'
                }}</ConfirmButton
            >
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-xl border bg-card p-5 text-sm">
                <h2 class="mb-3 font-semibold">Profil</h2>
                <dl class="grid gap-2">
                    <div>
                        <dt class="text-muted-foreground">WhatsApp</dt>
                        <dd>{{ user.phone_wa ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Jenis kelamin</dt>
                        <dd>{{ user.gender ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Tanggal lahir</dt>
                        <dd>{{ formatDate(user.birth_date) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Login</dt>
                        <dd>
                            {{ user.google ? 'Email + Google' : 'Email' }} ·
                            {{
                                user.verified
                                    ? 'terverifikasi'
                                    : 'belum verifikasi'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Terdaftar</dt>
                        <dd>{{ formatDateTime(user.created_at) }}</dd>
                    </div>
                </dl>
                <h3 class="mt-4 mb-2 font-semibold">
                    Perangkat aktif ({{ user.devices.length }}/3)
                </h3>
                <ul class="grid gap-1 text-xs">
                    <li v-for="(d, i) in user.devices" :key="i">
                        {{ d.label }} · {{ d.ip }} ·
                        {{ formatDateTime(d.last_active_at) }}
                    </li>
                </ul>
            </section>

            <section class="rounded-xl border bg-card p-5 lg:col-span-2">
                <h2 class="mb-3 font-semibold">Akses</h2>
                <ul class="divide-y text-sm">
                    <li
                        v-for="e in entitlements"
                        :key="e.id"
                        class="flex flex-wrap items-center justify-between gap-2 py-2"
                    >
                        <span class="min-w-0">
                            <span class="block font-medium">{{ e.title }}</span>
                            <span class="text-xs text-muted-foreground"
                                >{{ e.scope }} · {{ e.source }} ·
                                {{ formatDate(e.starts_at) }} s.d.
                                {{ formatDate(e.ends_at) }}</span
                            >
                        </span>
                        <span class="flex items-center gap-2">
                            <StatusBadge
                                :status="e.status"
                                :label="e.status_label"
                            />
                            <Button
                                size="sm"
                                variant="outline"
                                @click="openExtend(e)"
                                >{{
                                    e.status === 'aktif'
                                        ? 'Perpanjang'
                                        : 'Buka kembali'
                                }}</Button
                            >
                            <ConfirmButton
                                v-if="e.status === 'aktif'"
                                :url="`/admin/akses/${e.id}/tutup`"
                                title="Tutup akses ini?"
                                variant="destructive"
                                confirm-label="Tutup"
                                >Tutup</ConfirmButton
                            >
                        </span>
                    </li>
                    <li
                        v-if="entitlements.length === 0"
                        class="py-2 text-muted-foreground"
                    >
                        Belum ada akses.
                    </li>
                </ul>
                <form
                    class="mt-4 flex flex-wrap gap-2"
                    @submit.prevent="
                        grant.post(`/admin/pengguna/${user.id}/akses`, {
                            preserveScroll: true,
                            onSuccess: () => grant.reset(),
                        })
                    "
                >
                    <NativeSelect
                        v-model="grant.product_id"
                        class="max-w-sm"
                        :options="
                            products.map((p) => ({
                                value: p.id,
                                label: p.label,
                            }))
                        "
                        placeholder="Pilih produk…"
                    />
                    <Button
                        type="submit"
                        :disabled="!grant.product_id || grant.processing"
                        >Beri akses langsung</Button
                    >
                </form>

                <h2 class="mt-8 mb-3 font-semibold">Pesanan</h2>
                <ul class="divide-y text-sm">
                    <li
                        v-for="o in orders"
                        :key="o.id"
                        class="flex flex-wrap justify-between gap-2 py-2"
                    >
                        <span>{{ o.invoice_number }} · {{ o.product }}</span>
                        <span class="flex items-center gap-2"
                            >{{ formatRupiah(o.amount) }}
                            <StatusBadge
                                :status="o.status"
                                :label="o.status_label"
                        /></span>
                    </li>
                    <li
                        v-if="orders.length === 0"
                        class="py-2 text-muted-foreground"
                    >
                        Belum ada pesanan.
                    </li>
                </ul>
            </section>
        </div>

        <Dialog
            :open="extendFor !== null"
            @update:open="(v) => !v && (extendFor = null)"
        >
            <DialogContent>
                <DialogHeader
                    ><DialogTitle
                        >Atur tanggal berakhir:
                        {{ extendFor?.title }}</DialogTitle
                    ></DialogHeader
                >
                <Input v-model="endsAt" type="date" />
                <DialogFooter
                    ><Button @click="doExtend">Simpan</Button></DialogFooter
                >
            </DialogContent>
        </Dialog>
        <Link href="/admin/pengguna" class="mt-6 inline-block text-sm underline"
            >‹ Semua pengguna</Link
        >
    </Page>
</template>
