<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    formatDateTime,
    formatDuration,
    formatRupiah,
    formatScore,
} from '@/lib/format';

const props = defineProps<{
    testSet: {
        id: number;
        title: string;
        description: string | null;
        type_label: string;
        category: string;
        timer_mode: string;
        minutes: number;
        max_attempts: number | null;
        subtests: {
            name: string;
            minutes: number | null;
            question_count: number | null;
        }[];
    };
    canAccess: boolean;
    remainingAttempts: number | null;
    openAttemptId: number | null;
    officialScore: number | null;
    history: {
        id: number;
        score: number;
        submitted_at: string;
        reason: string | null;
    }[];
    products: {
        id: number;
        title: string;
        price: number;
        type_label: string;
    }[];
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Test', href: '/test' }] } });

const starting = ref(false);
const start = () =>
    router.post(
        `/test/${props.testSet.id}/mulai`,
        {},
        {
            onStart: () => (starting.value = true),
            onFinish: () => (starting.value = false),
        },
    );
const order = useForm({ product_id: 0 });
const buy = (id: number) => {
    order.product_id = id;
    order.post('/pesanan');
};
</script>

<template>
    <Head :title="testSet.title" />
    <Page>
        <PageHeader
            :title="testSet.title"
            :description="`${testSet.type_label} · ${testSet.category}`"
        />
        <p
            v-if="testSet.description"
            class="mb-6 max-w-3xl whitespace-pre-line text-muted-foreground"
        >
            {{ testSet.description }}
        </p>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-xl border bg-card p-5 lg:col-span-2">
                <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-muted-foreground">Durasi</dt>
                        <dd class="font-medium">
                            {{ formatDuration(testSet.minutes) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Timer</dt>
                        <dd class="font-medium">
                            {{
                                testSet.timer_mode === 'overall'
                                    ? 'Keseluruhan'
                                    : 'Per subtes'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Sisa percobaan</dt>
                        <dd class="font-medium">
                            {{
                                remainingAttempts === null
                                    ? 'Tanpa batas'
                                    : remainingAttempts
                            }}
                        </dd>
                    </div>
                </dl>
                <h2 class="mt-5 mb-2 font-semibold">Subtes</h2>
                <ul class="divide-y rounded-lg border bg-card text-sm">
                    <li
                        v-for="s in testSet.subtests"
                        :key="s.name"
                        class="flex justify-between px-4 py-2"
                    >
                        <span>{{ s.name }}</span>
                        <span class="text-muted-foreground">
                            <template v-if="s.question_count"
                                >{{ s.question_count }} soal</template
                            >
                            <template v-if="s.minutes">
                                · {{ formatDuration(s.minutes) }}</template
                            >
                        </span>
                    </li>
                </ul>
                <ul
                    class="mt-5 list-disc space-y-1 pl-5 text-sm text-muted-foreground"
                >
                    <li>
                        Jawaban tersimpan otomatis setiap kali Anda memilih.
                    </li>
                    <li>
                        Timer tetap berjalan walau koneksi putus atau browser
                        ditutup.
                    </li>
                    <li>Saat waktu habis, jawaban otomatis dikumpulkan.</li>
                    <li>Pindah tab akan dicatat.</li>
                </ul>

                <div class="mt-6">
                    <Button v-if="openAttemptId" as-child class="h-11"
                        ><Link :href="`/pengerjaan/${openAttemptId}`"
                            >Lanjutkan test</Link
                        ></Button
                    >
                    <template v-else-if="canAccess">
                        <Button
                            v-if="remainingAttempts !== 0"
                            class="h-11"
                            :disabled="starting"
                            @click="start"
                            >{{
                                history.length ? 'Ulangi test' : 'Mulai'
                            }}</Button
                        >
                        <p v-else class="text-sm text-muted-foreground">
                            Batas percobaan sudah habis.
                        </p>
                    </template>
                    <div
                        v-else
                        class="rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/40"
                    >
                        <div class="text-sm font-medium">
                            Konten ini butuh paket aktif.
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <Button
                                v-for="p in products"
                                :key="p.id"
                                :disabled="order.processing"
                                @click="buy(p.id)"
                                >Beli {{ p.type_label }} ·
                                {{ formatRupiah(p.price) }}</Button
                            >
                            <Link
                                v-if="!products.length"
                                href="/"
                                class="text-sm underline"
                                >Lihat katalog</Link
                            >
                        </div>
                    </div>
                </div>
            </section>

            <section class="h-fit rounded-xl border bg-card p-5">
                <h2 class="font-semibold">Nilai resmi</h2>
                <div class="mt-1 text-3xl font-bold tabular-nums">
                    {{ formatScore(officialScore) }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Nilai tertinggi dari semua percobaan.
                </p>
                <ul v-if="history.length" class="mt-4 divide-y text-sm">
                    <li
                        v-for="h in history"
                        :key="h.id"
                        class="flex justify-between py-2"
                    >
                        <Link
                            :href="`/pengerjaan/${h.id}/hasil`"
                            class="hover:underline"
                            >{{ formatDateTime(h.submitted_at) }}</Link
                        >
                        <b class="tabular-nums">{{ formatScore(h.score) }}</b>
                    </li>
                </ul>
            </section>
        </div>
    </Page>
</template>
