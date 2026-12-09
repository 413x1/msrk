<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{
    class?: string;
    options?: { value: string | number | null; label: string }[];
    placeholder?: string;
}>();
const model = defineModel<string | number | null | undefined>();
</script>

<template>
    <select
        v-model="model"
        :class="
            cn(
                'h-10 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30',
                $props.class,
            )
        "
    >
        <option v-if="placeholder !== undefined" :value="null">
            {{ placeholder }}
        </option>
        <option v-for="o in options" :key="String(o.value)" :value="o.value">
            {{ o.label }}
        </option>
        <slot />
    </select>
</template>
