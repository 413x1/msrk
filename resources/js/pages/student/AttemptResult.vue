<script setup lang="ts">
import QuestionText from '@/components/msrk/QuestionText.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatScore } from '@/lib/format';

type Q = {
    id: number;
    number: number;
    subtest_id: number;
    body: string | null;
    image_url: string | null;
    passage: string | null;
    text_format: string;
    scoring_mode: string;
    options: {
        id: number;
        label: string;
        body: string | null;
        image_url: string | null;
        score: number;
    }[];
    answer: number | null;
    key: number | null;
    score: number;
    explanation: string | null;
    explanation_image_url: string | null;
    explanation_video_url: string | null;
};

const props = defineProps<{
    attempt: {
        id: number;
        test_set_id: number;
        title: string;
        score: number;
        submitted_at: string;
        submit_reason: string | null;
        tab_switch_count: number;
        official_score: number | null;
        subtests: {
            id: number;
            name: string;
            score: number;
            max_score: number;
        }[];
    };
    questions: Q[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Riwayat nilai', href: '/riwayat-nilai' }],
    },
});

const filter = ref<'semua' | 'salah' | 'kosong'>('semua');
const list = computed(() =>
    props.questions.filter((q) =>
        filter.value === 'kosong'
            ? q.answer === null
            : filter.value === 'salah'
              ? q.answer !== null &&
                q.scoring_mode === 'single_key' &&
                q.answer !== q.key
              : true,
    ),
);
const optionClass = (q: Q, oid: number) => {
    if (q.scoring_mode === 'single_key') {
        if (oid === q.key)
            return 'border-green-600 bg-green-50 dark:bg-green-950/40';
        if (oid === q.answer)
            return 'border-red-500 bg-red-50 dark:bg-red-950/40';
    } else if (oid === q.answer) {
        return 'border-primary bg-primary/10';
    }
    return '';
};
</script>

<template>
    <Head :title="'Hasil ' + attempt.title" />
    <Page>
        <PageHeader
            :title="attempt.title"
            :description="`Dikumpulkan ${formatDateTime(attempt.submitted_at)}${attempt.submit_reason ? ' · ' + attempt.submit_reason : ''}`"
        >
            <Button as-child variant="outline"
                ><Link :href="`/test/${attempt.test_set_id}`"
                    >Info test</Link
                ></Button
            >
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">Skor total</div>
                <div class="text-4xl font-bold tabular-nums">
                    {{ formatScore(attempt.score) }}
                </div>
            </div>
            <div class="rounded-xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">
                    Nilai resmi (tertinggi)
                </div>
                <div class="text-4xl font-bold tabular-nums">
                    {{ formatScore(attempt.official_score) }}
                </div>
            </div>
            <div class="rounded-xl border bg-card p-5">
                <div class="text-sm text-muted-foreground">
                    Pindah tab tercatat
                </div>
                <div class="text-4xl font-bold tabular-nums">
                    {{ attempt.tab_switch_count }}
                </div>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2">Subtes</th>
                        <th class="px-4 py-2 text-right">Skor</th>
                        <th class="px-4 py-2 text-right">Maksimal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="s in attempt.subtests"
                        :key="s.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2">{{ s.name }}</td>
                        <td
                            class="px-4 py-2 text-right font-semibold tabular-nums"
                        >
                            {{ formatScore(s.score) }}
                        </td>
                        <td
                            class="px-4 py-2 text-right text-muted-foreground tabular-nums"
                        >
                            {{ formatScore(s.max_score) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h2 class="mt-8 mb-3 text-lg font-semibold">Kunci dan pembahasan</h2>
        <div class="mb-4 flex gap-2">
            <button
                v-for="f in [
                    ['semua', 'Semua'],
                    ['salah', 'Salah'],
                    ['kosong', 'Tidak dijawab'],
                ]"
                :key="f[0]"
                class="min-h-10 rounded-full border px-4 text-sm"
                :class="
                    filter === f[0] ? 'bg-primary text-primary-foreground' : ''
                "
                @click="filter = f[0] as any"
            >
                {{ f[1] }}
            </button>
        </div>

        <div class="grid gap-4">
            <article
                v-for="q in list"
                :key="q.id"
                class="rounded-xl border bg-card p-5"
            >
                <div class="mb-2 flex items-center justify-between text-sm">
                    <b>Soal {{ q.number }}</b>
                    <span class="tabular-nums"
                        >Skor: <b>{{ formatScore(q.score) }}</b></span
                    >
                </div>
                <div
                    v-if="q.passage"
                    class="mb-3 rounded-md bg-muted/40 p-3 text-sm whitespace-pre-line"
                >
                    <QuestionText :text="q.passage" format="rich" />
                </div>
                <QuestionText :text="q.body" :format="q.text_format" />
                <img
                    v-if="q.image_url"
                    :src="q.image_url"
                    alt="Gambar soal"
                    class="mt-2 max-h-72 rounded border"
                />
                <ul class="mt-3 grid gap-2">
                    <li
                        v-for="o in q.options"
                        :key="o.id"
                        class="flex gap-3 rounded-md border p-2 text-sm"
                        :class="optionClass(q, o.id)"
                    >
                        <b>{{ o.label }}.</b>
                        <span class="flex-1 whitespace-pre-line"
                            ><QuestionText
                                :text="o.body"
                                :format="q.text_format" /><img
                                v-if="o.image_url"
                                :src="o.image_url"
                                :alt="`Pilihan ${o.label}`"
                                class="mt-1 max-h-32"
                        /></span>
                        <span
                            v-if="q.scoring_mode === 'per_option'"
                            class="text-muted-foreground tabular-nums"
                            >{{ formatScore(o.score) }}</span
                        >
                    </li>
                </ul>
                <p
                    v-if="q.answer === null"
                    class="mt-2 text-sm text-muted-foreground"
                >
                    Tidak dijawab.
                </p>
                <div
                    v-if="
                        q.explanation ||
                        q.explanation_image_url ||
                        q.explanation_video_url
                    "
                    class="mt-4 rounded-md border-l-4 border-primary bg-muted/30 p-3 text-sm"
                >
                    <div class="mb-1 font-semibold">Pembahasan</div>
                    <QuestionText
                        :text="q.explanation"
                        :format="q.text_format"
                    />
                    <img
                        v-if="q.explanation_image_url"
                        :src="q.explanation_image_url"
                        alt="Gambar pembahasan"
                        class="mt-2 max-h-72 rounded"
                    />
                    <a
                        v-if="q.explanation_video_url"
                        :href="q.explanation_video_url"
                        target="_blank"
                        rel="noopener"
                        class="mt-2 inline-block underline"
                        >Tonton video pembahasan</a
                    >
                </div>
            </article>
        </div>
    </Page>
</template>
