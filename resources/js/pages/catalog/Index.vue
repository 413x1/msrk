<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';

type Product = {
    id: number;
    title: string;
    description: string | null;
    type: string;
    type_label: string;
    price: number;
    item_count: number;
};

defineProps<{
    categories: { id: number; name: string }[];
    selectedCategory: number | null;
    products: Product[];
    freeCourses: {
        id: number;
        title: string;
        description: string;
        category: string;
    }[];
    freeTestSets: {
        id: number;
        title: string;
        type: string;
        category: string;
    }[];
}>();

const pick = (id: number | null) =>
    router.get('/', id ? { kategori: id } : {}, {
        preserveScroll: true,
        preserveState: true,
    });
</script>

<template>
    <Head title="Katalog" />
    <section class="mx-auto max-w-6xl px-4 pt-6">
        <div
            class="rounded-2xl bg-[#181e2e] px-6 py-10 text-white shadow-sm sm:px-10 sm:py-14 dark:bg-[#111831] dark:ring-1 dark:ring-white/10"
        >
            <h1 class="max-w-2xl text-3xl font-bold tracking-tight sm:text-4xl">
                Belajar terarah untuk SNBT, CPNS, dan BUMN
            </h1>
            <p class="mt-3 max-w-2xl text-[#c2cbda]">
                Materi video, diskusi dengan guru, dan simulasi soal bergaya CAT
                BKN dengan penilaian otomatis.
            </p>
            <div class="mt-6 flex flex-wrap gap-2">
                <Button as-child
                    ><Link href="/register">Daftar gratis</Link></Button
                >
                <Button
                    as-child
                    variant="outline"
                    class="border-white/20 bg-white/5 text-white hover:bg-white/15 hover:text-white"
                    ><a href="#paket">Lihat paket</a></Button
                >
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8">
        <div class="mb-6 flex gap-2 overflow-x-auto pb-1">
            <button
                class="min-h-11 shrink-0 rounded-full border px-4 text-sm"
                :class="
                    selectedCategory === null
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
                @click="pick(null)"
            >
                Semua
            </button>
            <button
                v-for="c in categories"
                :key="c.id"
                class="min-h-11 shrink-0 rounded-full border px-4 text-sm"
                :class="
                    selectedCategory === c.id
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
                @click="pick(c.id)"
            >
                {{ c.name }}
            </button>
        </div>

        <h2 id="paket" class="mb-3 text-lg font-semibold">Paket</h2>
        <EmptyState
            v-if="products.length === 0"
            message="Belum ada paket untuk kategori ini."
        />
        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="p in products"
                :key="p.id"
                :href="`/katalog/${p.id}`"
                class="flex flex-col rounded-xl border p-5 transition-colors hover:bg-accent"
            >
                <span
                    class="text-xs font-medium text-muted-foreground uppercase"
                    >{{ p.type_label }}</span
                >
                <span class="mt-1 text-lg font-semibold">{{ p.title }}</span>
                <span
                    v-if="p.description"
                    class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                    >{{ p.description }}</span
                >
                <span class="mt-auto pt-4 text-xl font-bold">{{
                    formatRupiah(p.price)
                }}</span>
            </Link>
        </div>

        <template v-if="freeCourses.length || freeTestSets.length">
            <h2 class="mt-10 mb-3 text-lg font-semibold">
                Gratis (wajib login)
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="c in freeCourses"
                    :key="'c' + c.id"
                    :href="`/kursus/${c.id}`"
                    class="rounded-xl border p-5 hover:bg-accent"
                >
                    <span class="text-xs text-muted-foreground uppercase"
                        >Kursus · {{ c.category }}</span
                    >
                    <div class="mt-1 font-semibold">{{ c.title }}</div>
                    <div
                        class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ c.description }}
                    </div>
                </Link>
                <Link
                    v-for="t in freeTestSets"
                    :key="'t' + t.id"
                    :href="`/test/${t.id}`"
                    class="rounded-xl border p-5 hover:bg-accent"
                >
                    <span class="text-xs text-muted-foreground uppercase"
                        >{{ t.type }} · {{ t.category }}</span
                    >
                    <div class="mt-1 font-semibold">{{ t.title }}</div>
                </Link>
            </div>
        </template>
    </div>
</template>
