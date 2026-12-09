<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
}>();

const label = (l: string) =>
    l
        .replace('&laquo; Previous', '‹ Sebelumnya')
        .replace('Next &raquo;', 'Berikutnya ›')
        .replace('pagination.previous', '‹')
        .replace('pagination.next', '›');
</script>

<template>
    <nav v-if="links.length > 3" class="mt-4 flex flex-wrap gap-1">
        <template v-for="(l, i) in links" :key="i">
            <Link
                v-if="l.url"
                :href="l.url"
                preserve-scroll
                class="min-w-10 rounded-md border px-3 py-2 text-center text-sm"
                :class="
                    l.active
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-accent'
                "
                >{{ label(l.label) }}</Link
            >
            <span
                v-else
                class="min-w-10 rounded-md border px-3 py-2 text-center text-sm text-muted-foreground"
                >{{ label(l.label) }}</span
            >
        </template>
    </nav>
</template>
