<script setup lang="ts">
import QuestionText from '@/components/msrk/QuestionText.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/msrk/ConfirmButton.vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { formatDuration, formatRupiah, formatScore } from '@/lib/format';

const props = defineProps<{
    materials: {
        id: number;
        title: string;
        author: string;
        where: string;
        body: string | null;
        youtube_url: string | null;
        files: { name: string | null; kind: string; url: string | null }[];
    }[];
    questions: {
        id: number;
        author: string;
        body: string | null;
        image_url: string | null;
        passage: string | null;
        text_format: string;
        difficulty: string;
        scoring_mode: string;
        explanation: string | null;
        options: {
            label: string;
            body: string | null;
            score: number;
            image_url: string | null;
        }[];
    }[];
    testSets: {
        id: number;
        title: string;
        author: string;
        type: string;
        category: string;
        minutes: number;
        subtests: string[];
    }[];
    prices: {
        id: number;
        title: string;
        author: string;
        type: string;
        price: number | null;
        proposed_price: number;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Persetujuan', href: '/admin/persetujuan' }],
    },
});

const tab = ref<'materials' | 'questions' | 'testSets' | 'prices'>('materials');
const tabs = [
    ['materials', 'Materi'],
    ['questions', 'Soal'],
    ['testSets', 'Test set'],
    ['prices', 'Harga'],
] as const;
const count = (k: (typeof tabs)[number][0]) => props[k].length;
</script>

<template>
    <Head title="Persetujuan" />
    <Page>
        <PageHeader
            title="Persetujuan"
            description="Konten dan harga dari guru terbit setelah Anda setujui."
        />
        <div class="mb-4 flex gap-2 overflow-x-auto">
            <button
                v-for="t in tabs"
                :key="t[0]"
                class="min-h-10 shrink-0 rounded-full border px-4 text-sm"
                :class="
                    tab === t[0] ? 'bg-primary text-primary-foreground' : ''
                "
                @click="tab = t[0]"
            >
                {{ t[1] }} ({{ count(t[0]) }})
            </button>
        </div>

        <template v-if="tab === 'materials'">
            <EmptyState
                v-if="!materials.length"
                message="Tidak ada materi menunggu."
            />
            <article
                v-for="m in materials"
                :key="m.id"
                class="mb-3 rounded-xl border bg-card p-4"
            >
                <div class="font-medium">{{ m.title }}</div>
                <div class="text-xs text-muted-foreground">
                    {{ m.author }} · {{ m.where }}
                </div>
                <a
                    v-if="m.youtube_url"
                    :href="m.youtube_url"
                    target="_blank"
                    rel="noopener"
                    class="mt-2 block text-sm underline"
                    >{{ m.youtube_url }}</a
                >
                <p
                    v-if="m.body"
                    class="mt-2 line-clamp-6 text-sm whitespace-pre-line"
                >
                    {{ m.body }}
                </p>
                <div class="mt-2 flex flex-wrap gap-3 text-sm">
                    <a
                        v-for="(f, i) in m.files"
                        :key="i"
                        :href="f.url ?? '#'"
                        target="_blank"
                        class="underline"
                        >{{ f.kind }}: {{ f.name }}</a
                    >
                </div>
                <div class="mt-3 flex gap-2">
                    <ConfirmButton
                        :url="`/admin/persetujuan/material/${m.id}/setujui`"
                        title="Terbitkan materi ini?"
                        >Setujui</ConfirmButton
                    >
                    <ConfirmButton
                        :url="`/admin/persetujuan/material/${m.id}/tolak`"
                        title="Tolak materi?"
                        variant="destructive"
                        with-note
                        note-label="Catatan untuk guru"
                        confirm-label="Tolak"
                        >Tolak</ConfirmButton
                    >
                </div>
            </article>
        </template>

        <template v-if="tab === 'questions'">
            <EmptyState
                v-if="!questions.length"
                message="Tidak ada soal menunggu."
            />
            <article
                v-for="q in questions"
                :key="q.id"
                class="mb-3 rounded-xl border bg-card p-4"
            >
                <div class="text-xs text-muted-foreground">
                    #{{ q.id }} · {{ q.author }} · {{ q.difficulty }} ·
                    {{ q.scoring_mode }}
                </div>
                <div
                    v-if="q.passage"
                    class="mt-2 line-clamp-4 rounded bg-muted/40 p-2 text-sm"
                >
                    <QuestionText :text="q.passage" format="rich" />
                </div>
                <QuestionText
                    class="mt-2 text-sm"
                    :text="q.body"
                    :format="q.text_format"
                />
                <img
                    v-if="q.image_url"
                    :src="q.image_url"
                    alt="Gambar soal"
                    class="mt-2 max-h-40 rounded"
                />
                <ul class="mt-2 grid gap-1 text-sm">
                    <li
                        v-for="o in q.options"
                        :key="o.label"
                        :class="
                            o.score > 0
                                ? 'font-medium text-green-700 dark:text-green-400'
                                : ''
                        "
                    >
                        <span class="flex gap-1"
                            ><span>{{ o.label }}.</span
                            ><QuestionText
                                :text="o.body"
                                :format="q.text_format"
                        /></span>
                        <span class="text-xs text-muted-foreground"
                            >({{ formatScore(o.score) }})</span
                        >
                    </li>
                </ul>
                <p
                    v-if="q.explanation"
                    class="mt-2 text-xs text-muted-foreground"
                >
                    Pembahasan:
                    <QuestionText
                        :text="q.explanation"
                        :format="q.text_format"
                    />
                </p>
                <div class="mt-3 flex gap-2">
                    <ConfirmButton
                        :url="`/admin/persetujuan/question/${q.id}/setujui`"
                        title="Terbitkan soal ini?"
                        >Setujui</ConfirmButton
                    >
                    <ConfirmButton
                        :url="`/admin/persetujuan/question/${q.id}/tolak`"
                        title="Tolak soal?"
                        variant="destructive"
                        with-note
                        note-label="Catatan untuk guru"
                        confirm-label="Tolak"
                        >Tolak</ConfirmButton
                    >
                </div>
            </article>
        </template>

        <template v-if="tab === 'testSets'">
            <EmptyState
                v-if="!testSets.length"
                message="Tidak ada test set menunggu."
            />
            <article
                v-for="t in testSets"
                :key="t.id"
                class="mb-3 rounded-xl border bg-card p-4"
            >
                <div class="font-medium">{{ t.title }}</div>
                <div class="text-xs text-muted-foreground">
                    {{ t.author }} · {{ t.type }} · {{ t.category }} ·
                    {{ formatDuration(t.minutes) }} ·
                    {{ t.subtests.join(', ') }}
                </div>
                <div class="mt-3 flex gap-2">
                    <a
                        :href="`/guru/test-set/${t.id}/edit`"
                        class="inline-flex items-center px-2 text-sm underline"
                        >Periksa</a
                    >
                    <ConfirmButton
                        :url="`/admin/persetujuan/test_set/${t.id}/setujui`"
                        title="Terbitkan test set ini?"
                        >Setujui</ConfirmButton
                    >
                    <ConfirmButton
                        :url="`/admin/persetujuan/test_set/${t.id}/tolak`"
                        title="Tolak test set?"
                        variant="destructive"
                        with-note
                        note-label="Catatan untuk guru"
                        confirm-label="Tolak"
                        >Tolak</ConfirmButton
                    >
                </div>
            </article>
        </template>

        <template v-if="tab === 'prices'">
            <EmptyState
                v-if="!prices.length"
                message="Tidak ada harga menunggu."
            />
            <article
                v-for="p in prices"
                :key="p.id"
                class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-4"
            >
                <div>
                    <div class="font-medium">{{ p.title }}</div>
                    <div class="text-xs text-muted-foreground">
                        {{ p.author }} · {{ p.type }} · saat ini
                        {{ formatRupiah(p.price) }}
                    </div>
                    <div class="mt-1 text-lg font-semibold">
                        {{ formatRupiah(p.proposed_price) }}
                    </div>
                </div>
                <div class="flex gap-2">
                    <ConfirmButton
                        :url="`/admin/persetujuan/price/${p.id}/setujui`"
                        title="Setujui harga ini?"
                        >Setujui</ConfirmButton
                    >
                    <ConfirmButton
                        :url="`/admin/persetujuan/price/${p.id}/tolak`"
                        title="Tolak harga?"
                        variant="destructive"
                        with-note
                        note-label="Catatan untuk guru"
                        confirm-label="Tolak"
                        >Tolak</ConfirmButton
                    >
                </div>
            </article>
        </template>
    </Page>
</template>
