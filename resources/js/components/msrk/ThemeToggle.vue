<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

// Ikon dipilih lewat CSS (kelas .dark di <html>), bukan state JS, supaya HTML
// dari server sama dengan di browser (tidak ada hydration mismatch).
const { updateAppearance } = useAppearance();
const toggle = () =>
    updateAppearance(
        document.documentElement.classList.contains('dark') ? 'light' : 'dark',
    );
</script>

<template>
    <button
        type="button"
        class="inline-flex size-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
        aria-label="Ganti tema terang/gelap"
        title="Ganti tema terang/gelap"
        @click="toggle"
    >
        <Sun class="hidden size-5 dark:block" />
        <Moon class="size-5 dark:hidden" />
    </button>
</template>
