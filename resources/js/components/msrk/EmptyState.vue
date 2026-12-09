<script setup lang="ts">
defineProps<{ message: string }>();
</script>

<template>
    <div
        class="rounded-xl border border-dashed bg-card p-8 text-center text-sm text-muted-foreground"
    >
        {{ message }}
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
