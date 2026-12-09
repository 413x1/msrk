<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';

const { resolvedAppearance, updateAppearance } = useAppearance();
const isDark = computed(() => resolvedAppearance.value === 'dark');
const toggle = () => updateAppearance(isDark.value ? 'light' : 'dark');
</script>

<template>
    <button
        type="button"
        class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
        :aria-label="isDark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
        :title="isDark ? 'Tema terang' : 'Tema gelap'"
        @click="toggle"
    >
        <Sun v-if="isDark" class="size-5" />
        <Moon v-else class="size-5" />
    </button>
</template>
