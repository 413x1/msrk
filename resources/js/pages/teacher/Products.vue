<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import StatusBadge from '@/components/msrk/StatusBadge.vue';
import Textarea from '@/components/msrk/Textarea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatRupiah } from '@/lib/format';

type Product = {
    id: number;
    title: string;
    description: string | null;
    type: string;
    type_label: string;
    price: number | null;
    proposed_price: number | null;
    price_status: string;
    price_status_label: string;
    is_active: boolean;
    creator: string;
    items: { key: string; title: string | null }[];
};
const props = defineProps<{
    products: Product[];
    types: { value: string; label: string }[];
    itemOptions: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Produk', href: '/guru/produk' }] },
});

const open = ref(false);
const editing = ref<Product | null>(null);
const form = useForm({
    type: 'single',
    title: '',
    description: '',
    price: 0,
    is_active: true,
    items: [] as string[],
});

function create() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.type = props.types[0]?.value ?? 'single';
    open.value = true;
}
function edit(p: Product) {
    editing.value = p;
    form.clearErrors();
    Object.assign(form, {
        type: p.type,
        title: p.title,
        description: p.description ?? '',
        price: p.proposed_price ?? p.price ?? 0,
        is_active: p.is_active,
        items: p.items.map((i) => i.key),
    });
    open.value = true;
}
const submit = () => {
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) form.put(`/guru/produk/${editing.value.id}`, opts);
    else form.post('/guru/produk', opts);
};
</script>

<template>
    <Head title="Produk" />
    <Page>
        <PageHeader
            title="Produk dan harga"
            description="Harga dari guru berlaku setelah disetujui admin. Guru hanya bisa menjual test set miliknya."
        >
            <Button @click="create">+ Produk</Button>
        </PageHeader>
        <EmptyState v-if="products.length === 0" message="Belum ada produk." />
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="p in products"
                :key="p.id"
                class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
            >
                <div class="min-w-0">
                    <div class="font-medium">
                        {{ p.title }}
                        <span
                            v-if="!p.is_active"
                            class="text-xs text-muted-foreground"
                            >(nonaktif)</span
                        >
                    </div>
                    <div class="text-xs text-muted-foreground">
                        {{ p.type_label }} · {{ p.creator
                        }}<span v-if="p.items.length">
                            · {{ p.items.map((i) => i.title).join(', ') }}</span
                        >
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right text-sm">
                        <div class="font-semibold">
                            {{ formatRupiah(p.price) }}
                        </div>
                        <div
                            v-if="p.proposed_price !== null"
                            class="text-xs text-muted-foreground"
                        >
                            diajukan {{ formatRupiah(p.proposed_price) }}
                        </div>
                    </div>
                    <StatusBadge
                        :status="p.price_status"
                        :label="'Harga ' + p.price_status_label.toLowerCase()"
                    />
                    <Button size="sm" variant="outline" @click="edit(p)"
                        >Edit</Button
                    >
                </div>
            </li>
        </ul>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90svh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle>{{
                        editing ? 'Edit produk' : 'Produk baru'
                    }}</DialogTitle></DialogHeader
                >
                <form class="grid gap-4" @submit.prevent="submit">
                    <Field
                        v-if="!editing"
                        label="Jenis"
                        :error="form.errors.type"
                        ><NativeSelect v-model="form.type" :options="types"
                    /></Field>
                    <Field label="Nama produk" :error="form.errors.title"
                        ><Input v-model="form.title"
                    /></Field>
                    <Field label="Deskripsi" :error="form.errors.description"
                        ><Textarea v-model="form.description"
                    /></Field>
                    <Field label="Harga (Rp)" :error="form.errors.price"
                        ><Input
                            v-model.number="form.price"
                            type="number"
                            min="0"
                            step="1000"
                    /></Field>
                    <div
                        v-if="['single', 'bundle'].includes(form.type)"
                        class="grid gap-2"
                    >
                        <div class="text-sm font-medium">
                            {{
                                form.type === 'single'
                                    ? 'Pilih satu konten'
                                    : 'Pilih minimal dua konten'
                            }}
                        </div>
                        <div
                            class="max-h-56 overflow-y-auto rounded-md border p-2"
                        >
                            <label
                                v-for="o in itemOptions"
                                :key="o.value"
                                class="flex items-center gap-2 py-1 text-sm"
                            >
                                <input
                                    v-model="form.items"
                                    type="checkbox"
                                    :value="o.value"
                                    class="size-4"
                                />
                                {{ o.label }}
                            </label>
                        </div>
                        <InputError :message="form.errors.items" />
                    </div>
                    <p v-else class="text-xs text-muted-foreground">
                        Langganan membuka semua konten berkategori akses
                        {{ form.type === 'monthly' ? 'bulanan' : 'tahunan' }}.
                    </p>
                    <label
                        v-if="editing"
                        class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4"
                        />
                        Aktif dijual</label
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Simpan</Button
                    >
                </form>
            </DialogContent>
        </Dialog>
    </Page>
</template>
