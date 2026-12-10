<script setup lang="ts">
import 'katex/dist/katex.min.css';
import { computed } from 'vue';
import { renderMath } from '@/lib/math';

// Menampilkan teks soal yang boleh berisi rumus LaTeX. Teks biasa di-escape di renderMath.
const props = withDefaults(
    defineProps<{ text: string | null | undefined; tag?: string }>(),
    { tag: 'div' },
);
const html = computed(() => renderMath(props.text));
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -->
    <component :is="tag" class="math-text whitespace-pre-line" v-html="html" />
</template>

<style>
.math-text .katex-display {
    margin: 0.5em 0;
    overflow-x: auto;
    overflow-y: hidden;
    padding: 0.25em 0;
}
.math-text .katex {
    font-size: 1.1em;
}
</style>
