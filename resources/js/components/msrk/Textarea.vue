<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{ class?: string }>();
const model = defineModel<string | null>();
</script>

<template>
    <textarea
        v-model="model"
        :class="
            cn(
                'flex min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 md:text-sm dark:bg-input/30',
                $props.class,
            )
        "
    />
</template>
