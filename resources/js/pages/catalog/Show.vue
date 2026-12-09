<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';

const props = defineProps<{
    product: {
        id: number;
        title: string;
        description: string | null;
        type: string;
        type_label: string;
        price: number;
        items: {
            type: string;
            id: number;
            title: string;
            description: string | null;
        }[];
    };
    subscriptionNote: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const form = useForm({ product_id: props.product.id });
const buy = () => form.post('/pesanan');
</script>

<template>
    <Head :title="product.title" />
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <Link href="/" class="text-sm text-muted-foreground hover:underline"
                >‹ Katalog</Link
            >
            <div
                class="mt-3 text-xs font-medium text-muted-foreground uppercase"
            >
                {{ product.type_label }}
            </div>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                {{ product.title }}
            </h1>
            <p
                v-if="product.description"
                class="mt-3 whitespace-pre-line text-muted-foreground"
            >
                {{ product.description }}
            </p>

            <h2 v-if="product.items.length" class="mt-8 mb-3 font-semibold">
                Isi paket
            </h2>
            <ul class="grid gap-3">
                <li
                    v-for="i in product.items"
                    :key="i.type + i.id"
                    class="rounded-lg border bg-card p-4"
                >
                    <div class="text-xs text-muted-foreground uppercase">
                        {{ i.type === 'course' ? 'Kursus' : 'Test set' }}
                    </div>
                    <div class="font-medium">{{ i.title }}</div>
                    <div
                        v-if="i.description"
                        class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ i.description }}
                    </div>
                </li>
            </ul>
        </div>
        <aside class="h-fit rounded-xl border bg-card p-5 lg:sticky lg:top-20">
            <div class="text-3xl font-bold">
                {{ formatRupiah(product.price) }}
            </div>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ subscriptionNote }}
            </p>
            <p class="mt-2 text-sm text-muted-foreground">
                Pembayaran lewat transfer bank, lalu unggah bukti dalam 1 jam.
            </p>
            <Button
                v-if="user"
                class="mt-4 h-11 w-full"
                :disabled="form.processing"
                @click="buy"
                >Beli</Button
            >
            <Button v-else as-child class="mt-4 h-11 w-full"
                ><Link href="/login">Masuk untuk membeli</Link></Button
            >
        </aside>
    </div>
</template>
