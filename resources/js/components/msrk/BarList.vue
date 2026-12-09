<script setup lang="ts">
import { computed } from 'vue';

// Simple horizontal bars: one hue, value labels, no axis clutter.
const props = defineProps<{
    rows: { label: string; value: number; display?: string }[];
}>();
const max = computed(() => Math.max(1, ...props.rows.map((r) => r.value)));
</script>

<template>
    <ul class="grid gap-2">
        <li
            v-for="r in rows"
            :key="r.label"
            class="grid grid-cols-[minmax(6rem,10rem)_1fr_auto] items-center gap-3 text-sm"
        >
            <span class="truncate text-muted-foreground">{{ r.label }}</span>
            <span class="h-3 rounded-sm bg-muted"
                ><span
                    class="block h-3 rounded-sm bg-primary"
                    :style="{ width: (r.value / max) * 100 + '%' }"
            /></span>
            <span class="text-right tabular-nums">{{
                r.display ?? r.value
            }}</span>
        </li>
    </ul>
</template>
