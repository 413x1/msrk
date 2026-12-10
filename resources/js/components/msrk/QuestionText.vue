<script setup lang="ts">
import 'katex/dist/katex.min.css';
import { computed } from 'vue';
import MathText from '@/components/msrk/MathText.vue';
import { renderRich } from '@/lib/math';

/**
 * Teks soal sesuai formatnya: `rich` = HTML editor biasa (bisa berisi gambar dan $rumus$),
 * `latex` = teks biasa + rumus LaTeX.
 */
const props = withDefaults(
    defineProps<{
        text: string | null | undefined;
        format?: string;
        tag?: string;
    }>(),
    { format: 'latex', tag: 'div' },
);
const html = computed(() =>
    props.format === 'rich' ? renderRich(props.text) : '',
);
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -->
    <component
        v-if="format === 'rich'"
        :is="tag"
        class="rich-content"
        v-html="html"
    />
    <MathText v-else :tag="tag" :text="text" />
</template>
