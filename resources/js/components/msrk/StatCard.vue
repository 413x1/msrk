<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    label: string;
    value: string | number;
    href?: string;
    highlight?: boolean;
}>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        class="block rounded-xl border p-4 transition-colors"
        :class="[
            href ? 'hover:bg-accent' : '',
            highlight
                ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/40'
                : 'bg-card',
        ]"
    >
        <div class="text-sm text-muted-foreground">{{ label }}</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ value }}</div>
    </component>
</template>
