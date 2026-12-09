<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CircleCheck, Lock, PlayCircle, FileText } from '@lucide/vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/format';

const props = defineProps<{
    course: {
        id: number;
        title: string;
        description: string;
        category: string;
        is_sequential: boolean;
        teachers: string[];
    };
    canAccess: boolean;
    subjects: {
        id: number;
        title: string;
        materials: {
            id: number;
            title: string;
            done: boolean;
            locked: boolean;
            has_video: boolean;
        }[];
    }[];
    progress: number;
    testSets: { id: number; title: string; type: string }[];
    products: {
        id: number;
        title: string;
        price: number;
        type_label: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kursus', href: '/kursus' }] },
});

const order = useForm({ product_id: 0 });
const buy = (id: number) => {
    order.product_id = id;
    order.post('/pesanan');
};
void props;
</script>

<template>
    <Head :title="course.title" />
    <Page>
        <PageHeader
            :title="course.title"
            :description="
                course.category +
                (course.teachers.length
                    ? ' · Guru: ' + course.teachers.join(', ')
                    : '')
            "
        />
        <p class="mb-6 max-w-3xl whitespace-pre-line text-muted-foreground">
            {{ course.description }}
        </p>

        <div
            v-if="!canAccess"
            class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/40"
        >
            <div class="font-medium">Konten ini butuh paket aktif.</div>
            <div v-if="products.length" class="mt-3 flex flex-wrap gap-2">
                <Button
                    v-for="p in products"
                    :key="p.id"
                    :disabled="order.processing"
                    @click="buy(p.id)"
                >
                    Beli {{ p.type_label }} · {{ formatRupiah(p.price) }}
                </Button>
            </div>
            <Link v-else href="/" class="mt-2 inline-block text-sm underline"
                >Lihat katalog</Link
            >
        </div>

        <div v-else class="mb-6">
            <div class="h-2 max-w-md rounded-full bg-muted">
                <div
                    class="h-2 rounded-full bg-primary"
                    :style="{ width: progress + '%' }"
                />
            </div>
            <div class="mt-1 text-sm text-muted-foreground">
                {{ progress }}% selesai<span v-if="course.is_sequential">
                    · materi wajib berurutan</span
                >
            </div>
        </div>

        <div class="grid gap-4">
            <section
                v-for="s in subjects"
                :key="s.id"
                class="rounded-xl border bg-card"
            >
                <h2 class="border-b px-5 py-3 font-semibold">{{ s.title }}</h2>
                <ul class="divide-y">
                    <li v-for="m in s.materials" :key="m.id">
                        <component
                            :is="canAccess && !m.locked ? Link : 'div'"
                            :href="`/materi/${m.id}`"
                            class="flex min-h-12 items-center gap-3 px-5 py-3 text-sm"
                            :class="
                                canAccess && !m.locked
                                    ? 'hover:bg-accent'
                                    : 'text-muted-foreground'
                            "
                        >
                            <CircleCheck
                                v-if="m.done"
                                class="size-5 shrink-0 text-green-600"
                            />
                            <Lock
                                v-else-if="m.locked || !canAccess"
                                class="size-5 shrink-0"
                            />
                            <PlayCircle
                                v-else-if="m.has_video"
                                class="size-5 shrink-0"
                            />
                            <FileText v-else class="size-5 shrink-0" />
                            <span>{{ m.title }}</span>
                        </component>
                    </li>
                    <li
                        v-if="s.materials.length === 0"
                        class="px-5 py-3 text-sm text-muted-foreground"
                    >
                        Belum ada materi.
                    </li>
                </ul>
            </section>
        </div>

        <section
            v-if="testSets.length"
            class="mt-6 rounded-xl border bg-card p-5"
        >
            <h2 class="font-semibold">Latihan terkait</h2>
            <ul class="mt-2 grid gap-2">
                <li v-for="t in testSets" :key="t.id">
                    <Link :href="`/test/${t.id}`" class="text-sm underline"
                        >{{ t.type }}: {{ t.title }}</Link
                    >
                </li>
            </ul>
        </section>
    </Page>
</template>
