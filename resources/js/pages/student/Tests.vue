<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/msrk/EmptyState.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import { formatDuration, formatScore } from '@/lib/format';

const props = defineProps<{
    testSets: {
        id: number;
        title: string;
        type: string;
        type_label: string;
        category: string;
        minutes: number;
        subtest_count: number;
        can_access: boolean;
        best_score: number | null;
    }[];
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Test', href: '/test' }] } });

const type = ref<string>('semua');
const list = computed(() =>
    props.testSets.filter(
        (t) => type.value === 'semua' || t.type === type.value,
    ),
);
</script>

<template>
    <Head title="Test" />
    <Page>
        <PageHeader
            title="Kuis, Tryout, dan Test"
            description="Berlatih dengan simulasi bergaya CAT BKN."
        />
        <div class="mb-4 flex gap-2 overflow-x-auto">
            <button
                v-for="t in [
                    ['semua', 'Semua'],
                    ['kuis', 'Kuis'],
                    ['tryout', 'Tryout'],
                    ['test', 'Test'],
                ]"
                :key="t[0]"
                class="min-h-11 shrink-0 rounded-full border px-4 text-sm"
                :class="
                    type === t[0]
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
                @click="type = t[0]"
            >
                {{ t[1] }}
            </button>
        </div>
        <EmptyState v-if="list.length === 0" message="Belum ada test." />
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="t in list"
                :key="t.id"
                :href="`/test/${t.id}`"
                class="flex flex-col rounded-xl border p-5 hover:bg-accent"
            >
                <div
                    class="flex items-center justify-between text-xs text-muted-foreground uppercase"
                >
                    <span>{{ t.type_label }} · {{ t.category }}</span>
                    <Lock v-if="!t.can_access" class="size-4" />
                </div>
                <div class="mt-1 font-semibold">{{ t.title }}</div>
                <div class="mt-auto pt-3 text-sm text-muted-foreground">
                    {{ t.subtest_count }} subtes ·
                    {{ formatDuration(t.minutes) }}
                    <span v-if="t.best_score !== null">
                        · nilai {{ formatScore(t.best_score) }}</span
                    >
                </div>
            </Link>
        </div>
    </Page>
</template>
