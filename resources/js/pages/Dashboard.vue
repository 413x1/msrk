<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime, formatScore } from '@/lib/format';

defineProps<{
    continue: {
        course: { id: number; title: string };
        material: { id: number; title: string } | null;
        progress: number;
    } | null;
    entitlements: {
        id: number;
        scope: string;
        title: string;
        item_type: string | null;
        item_id: number | null;
        ends_at: string;
    }[];
    recentAttempts: {
        id: number;
        test_set: string;
        score: number;
        submitted_at: string;
    }[];
    openAttempts: { id: number; test_set: string; deadline_at: string }[];
    pendingOrders: number;
    isTeacher: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Beranda', href: '/dashboard' }] },
});

const itemHref = (e: { item_type: string | null; item_id: number | null }) =>
    e.item_type === 'course'
        ? `/kursus/${e.item_id}`
        : e.item_type === 'test_set'
          ? `/test/${e.item_id}`
          : '/kursus';
</script>

<template>
    <Head title="Beranda" />
    <Page>
        <PageHeader
            title="Beranda"
            description="Lanjutkan belajar dan pantau akses Anda."
        />

        <div
            v-if="openAttempts.length"
            class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/40"
        >
            <div class="font-medium">Ada test yang sedang berjalan</div>
            <div
                v-for="a in openAttempts"
                :key="a.id"
                class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm"
            >
                <span
                    >{{ a.test_set }} · batas
                    {{ formatDateTime(a.deadline_at) }}</span
                >
                <Button as-child size="sm"
                    ><Link :href="`/pengerjaan/${a.id}`"
                        >Lanjutkan test</Link
                    ></Button
                >
            </div>
        </div>

        <div
            v-if="pendingOrders"
            class="mb-6 rounded-xl border bg-card p-4 text-sm"
        >
            Anda punya {{ pendingOrders }} pesanan yang belum selesai.
            <Link href="/pesanan" class="font-medium underline"
                >Lihat pesanan</Link
            >
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-5">
                <h2 class="font-semibold">Lanjutkan belajar</h2>
                <template v-if="$props.continue">
                    <div class="mt-3 text-sm text-muted-foreground">
                        {{ $props.continue.course.title }}
                    </div>
                    <div class="mt-2 h-2 rounded-full bg-muted">
                        <div
                            class="h-2 rounded-full bg-primary"
                            :style="{ width: $props.continue.progress + '%' }"
                        />
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ $props.continue.progress }}% selesai
                    </div>
                    <Button
                        v-if="$props.continue.material"
                        as-child
                        class="mt-4"
                    >
                        <Link
                            :href="`/materi/${$props.continue.material.id}`"
                            >{{ $props.continue.material.title }}</Link
                        >
                    </Button>
                    <Button v-else as-child variant="outline" class="mt-4"
                        ><Link :href="`/kursus/${$props.continue.course.id}`"
                            >Kursus selesai, lihat lagi</Link
                        ></Button
                    >
                </template>
                <EmptyState
                    v-else
                    class="mt-3"
                    message="Belum ada materi yang dipelajari."
                >
                    <Button as-child size="sm"
                        ><Link href="/kursus">Pilih kursus</Link></Button
                    >
                </EmptyState>
            </section>

            <section class="rounded-xl border bg-card p-5">
                <h2 class="font-semibold">Akses aktif</h2>
                <ul v-if="entitlements.length" class="mt-3 divide-y">
                    <li
                        v-for="e in entitlements"
                        :key="e.id"
                        class="flex items-center justify-between gap-3 py-2 text-sm"
                    >
                        <Link
                            :href="itemHref(e)"
                            class="min-w-0 truncate hover:underline"
                            >{{ e.title }}</Link
                        >
                        <span class="shrink-0 text-muted-foreground"
                            >s.d. {{ formatDate(e.ends_at) }}</span
                        >
                    </li>
                </ul>
                <EmptyState
                    v-else
                    class="mt-3"
                    message="Belum ada paket aktif. Konten gratis tetap bisa dipelajari."
                >
                    <Button as-child size="sm" variant="outline"
                        ><Link href="/">Lihat katalog</Link></Button
                    >
                </EmptyState>
            </section>

            <section class="rounded-xl border bg-card p-5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Test terakhir</h2>
                    <Link href="/riwayat-nilai" class="text-sm underline"
                        >Riwayat nilai</Link
                    >
                </div>
                <ul v-if="recentAttempts.length" class="mt-3 divide-y">
                    <li
                        v-for="a in recentAttempts"
                        :key="a.id"
                        class="flex items-center justify-between gap-3 py-2 text-sm"
                    >
                        <Link
                            :href="`/pengerjaan/${a.id}/hasil`"
                            class="min-w-0 truncate hover:underline"
                            >{{ a.test_set }}</Link
                        >
                        <span class="shrink-0"
                            ><b class="tabular-nums">{{
                                formatScore(a.score)
                            }}</b>
                            · {{ formatDate(a.submitted_at) }}</span
                        >
                    </li>
                </ul>
                <EmptyState
                    v-else
                    class="mt-3"
                    message="Belum ada test yang dikerjakan."
                >
                    <Button as-child size="sm"
                        ><Link href="/test">Cari test</Link></Button
                    >
                </EmptyState>
            </section>
        </div>

        <p v-if="!isTeacher" class="mt-8 text-sm text-muted-foreground">
            Ingin mengajar di MSRK?
            <Link href="/ajukan-guru" class="underline"
                >Ajukan diri sebagai guru</Link
            >.
        </p>
    </Page>
</template>
