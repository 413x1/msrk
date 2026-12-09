<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

// UI_UX_GUIDELINES: label di atas input, pesan error di bawah input.
defineProps<{ label: string; for?: string; error?: string; hint?: string }>();
</script>

<template>
    <div class="grid gap-2">
        <Label :for="$props.for">{{ label }}</Label>
        <slot />
        <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
        <InputError :message="error" />
    </div>
</template>
