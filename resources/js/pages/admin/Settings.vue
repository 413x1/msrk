<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    categories: {
        id: number;
        name: string;
        description: string | null;
        sort_order: number;
    }[];
    difficulties: { id: number; name: string; sort_order: number }[];
    banks: {
        id: number;
        bank_name: string;
        account_number: string;
        holder_name: string;
        is_active: boolean;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pengaturan', href: '/admin/pengaturan' }],
    },
});

const cat = useForm({
    name: '',
    description: '',
    sort_order: props.categories.length,
});
const diff = useForm({ name: '', sort_order: props.difficulties.length });
const bank = useForm({
    bank_name: '',
    account_number: '',
    holder_name: '',
    is_active: true,
});
const keep = { preserveScroll: true };

// Local editable copies (props stay read-only).
const categories = reactive(props.categories.map((c) => ({ ...c })));
const difficulties = reactive(props.difficulties.map((d) => ({ ...d })));
const banks = reactive(props.banks.map((b) => ({ ...b })));
watch(
    () => props.categories,
    (v) => categories.splice(0, categories.length, ...v.map((c) => ({ ...c }))),
);
watch(
    () => props.difficulties,
    (v) =>
        difficulties.splice(
            0,
            difficulties.length,
            ...v.map((d) => ({ ...d })),
        ),
);
watch(
    () => props.banks,
    (v) => banks.splice(0, banks.length, ...v.map((b) => ({ ...b }))),
);
</script>

<template>
    <Head title="Pengaturan" />
    <Page>
        <PageHeader title="Pengaturan" />
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Kategori ujian</h2>
                <ul class="grid gap-2">
                    <li v-for="c in categories" :key="c.id" class="flex gap-2">
                        <Input v-model="c.name" />
                        <Input
                            v-model.number="c.sort_order"
                            type="number"
                            class="w-20"
                            aria-label="Urutan"
                        />
                        <Button
                            size="sm"
                            variant="outline"
                            @click="
                                router.put(
                                    `/admin/pengaturan/kategori/${c.id}`,
                                    c,
                                    keep,
                                )
                            "
                            >Simpan</Button
                        >
                        <ConfirmButton
                            :url="`/admin/pengaturan/kategori/${c.id}`"
                            method="delete"
                            title="Hapus kategori?"
                            variant="ghost"
                            confirm-label="Hapus"
                            >Hapus</ConfirmButton
                        >
                    </li>
                </ul>
                <form
                    class="mt-3 flex gap-2"
                    @submit.prevent="
                        cat.post('/admin/pengaturan/kategori', {
                            ...keep,
                            onSuccess: () => cat.reset('name'),
                        })
                    "
                >
                    <Input
                        v-model="cat.name"
                        placeholder="Kategori baru (mis. SNBT)"
                    />
                    <Button type="submit" :disabled="!cat.name">Tambah</Button>
                </form>
                <InputError :message="cat.errors.name" />
            </section>

            <section class="rounded-xl border bg-card p-5">
                <h2 class="mb-3 font-semibold">Label tingkat kesulitan</h2>
                <ul class="grid gap-2">
                    <li
                        v-for="d in difficulties"
                        :key="d.id"
                        class="flex gap-2"
                    >
                        <Input v-model="d.name" />
                        <Input
                            v-model.number="d.sort_order"
                            type="number"
                            class="w-20"
                            aria-label="Urutan"
                        />
                        <Button
                            size="sm"
                            variant="outline"
                            @click="
                                router.put(
                                    `/admin/pengaturan/kesulitan/${d.id}`,
                                    d,
                                    keep,
                                )
                            "
                            >Simpan</Button
                        >
                        <ConfirmButton
                            :url="`/admin/pengaturan/kesulitan/${d.id}`"
                            method="delete"
                            title="Hapus label?"
                            variant="ghost"
                            confirm-label="Hapus"
                            >Hapus</ConfirmButton
                        >
                    </li>
                </ul>
                <form
                    class="mt-3 flex gap-2"
                    @submit.prevent="
                        diff.post('/admin/pengaturan/kesulitan', {
                            ...keep,
                            onSuccess: () => diff.reset('name'),
                        })
                    "
                >
                    <Input v-model="diff.name" placeholder="Label baru" />
                    <Button type="submit" :disabled="!diff.name">Tambah</Button>
                </form>
            </section>

            <section class="rounded-xl border bg-card p-5 lg:col-span-2">
                <h2 class="mb-1 font-semibold">Rekening tujuan transfer</h2>
                <p class="mb-3 text-sm text-muted-foreground">
                    Pesanan baru memakai rekening aktif pertama.
                </p>
                <ul class="grid gap-2">
                    <li
                        v-for="b in banks"
                        :key="b.id"
                        class="grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto_auto]"
                    >
                        <Input v-model="b.bank_name" aria-label="Bank" />
                        <Input
                            v-model="b.account_number"
                            aria-label="Nomor rekening"
                        />
                        <Input v-model="b.holder_name" aria-label="Atas nama" />
                        <label class="flex items-center gap-2 text-sm"
                            ><input
                                v-model="b.is_active"
                                type="checkbox"
                                class="size-4"
                            />
                            Aktif</label
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            @click="
                                router.put(
                                    `/admin/pengaturan/rekening/${b.id}`,
                                    b,
                                    keep,
                                )
                            "
                            >Simpan</Button
                        >
                    </li>
                </ul>
                <form
                    class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto]"
                    @submit.prevent="
                        bank.post('/admin/pengaturan/rekening', {
                            ...keep,
                            onSuccess: () => bank.reset(),
                        })
                    "
                >
                    <Input v-model="bank.bank_name" placeholder="Bank" />
                    <Input
                        v-model="bank.account_number"
                        placeholder="Nomor rekening"
                    />
                    <Input v-model="bank.holder_name" placeholder="Atas nama" />
                    <Button type="submit" :disabled="bank.processing"
                        >Tambah</Button
                    >
                </form>
                <InputError
                    :message="
                        bank.errors.account_number ||
                        bank.errors.bank_name ||
                        bank.errors.holder_name
                    "
                />
            </section>
        </div>
    </Page>
</template>
