<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import MathText from '@/components/msrk/MathText.vue';
import { hasMath, mathErrors } from '@/lib/math';
import { cn } from '@/lib/utils';

/**
 * Editor teks soal bergaya Overleaf: kode LaTeX di kiri, pratinjau langsung di kanan.
 * Mode `compact` (pilihan jawaban): pratinjau muncul di bawah hanya jika ada rumus.
 */
const props = withDefaults(
    defineProps<{
        compact?: boolean;
        rows?: number;
        placeholder?: string;
        class?: string;
    }>(),
    {
        compact: false,
        rows: 6,
        placeholder: '',
        class: '',
    },
);
const model = defineModel<string | null>({ default: '' });
const area = ref<HTMLTextAreaElement | null>(null);

// `|` menandai posisi kursor setelah disisipkan.
const tools: { label: string; title: string; snippet: string }[] = [
    { label: '$x$', title: 'Rumus dalam baris', snippet: '$|$' },
    { label: '$$x$$', title: 'Rumus di baris sendiri', snippet: '\n$$|$$\n' },
    { label: 'a/b', title: 'Pecahan', snippet: '\\frac{|}{}' },
    { label: '√', title: 'Akar', snippet: '\\sqrt{|}' },
    { label: 'ⁿ√', title: 'Akar pangkat n', snippet: '\\sqrt[|]{}' },
    { label: 'xⁿ', title: 'Pangkat', snippet: '^{|}' },
    { label: 'xₙ', title: 'Indeks bawah', snippet: '_{|}' },
    { label: '×', title: 'Kali', snippet: '\\times |' },
    { label: '÷', title: 'Bagi', snippet: '\\div |' },
    { label: '±', title: 'Plus minus', snippet: '\\pm |' },
    { label: '≤', title: 'Kurang dari sama dengan', snippet: '\\le |' },
    { label: '≥', title: 'Lebih dari sama dengan', snippet: '\\ge |' },
    { label: '≠', title: 'Tidak sama dengan', snippet: '\\ne |' },
    { label: '≈', title: 'Kira-kira', snippet: '\\approx |' },
    { label: 'π', title: 'Pi', snippet: '\\pi |' },
    { label: '°', title: 'Derajat', snippet: '^\\circ|' },
    { label: 'log', title: 'Logaritma', snippet: '\\log_{|}' },
    { label: 'Σ', title: 'Sigma (jumlah)', snippet: '\\sum_{i=1}^{n} |' },
    { label: '∫', title: 'Integral', snippet: '\\int_{a}^{b} |\\,dx' },
    { label: 'lim', title: 'Limit', snippet: '\\lim_{x \\to |}' },
    {
        label: '[ ]',
        title: 'Matriks',
        snippet: '\\begin{pmatrix} | & \\\\  &  \\end{pmatrix}',
    },
];

const insert = async (snippet: string) => {
    const el = area.value;
    const value = model.value ?? '';
    const start = el?.selectionStart ?? value.length;
    const end = el?.selectionEnd ?? value.length;
    const selected = value.slice(start, end);
    const cursor = snippet.indexOf('|');
    // Teks yang dipilih masuk ke posisi kursor, mis. pilih "2" lalu klik √ → \sqrt{2}.
    const text = snippet.replace('|', selected);
    model.value = value.slice(0, start) + text + value.slice(end);
    await nextTick();
    el?.focus();
    const pos = start + (cursor < 0 ? text.length : cursor + selected.length);
    el?.setSelectionRange(pos, pos);
};

const errors = computed(() => mathErrors(model.value));
const showPreview = computed(() => !props.compact || hasMath(model.value));
const help =
    'Rumus ditulis dengan LaTeX di antara $…$ (dalam baris) atau $$…$$ (baris sendiri). Contoh: $\\frac{1}{2} + x^2$. Tulis \\$ untuk tanda dolar biasa.';
</script>

<template>
    <div :class="cn('grid gap-2', props.class)">
        <div
            class="flex flex-wrap gap-1"
            role="toolbar"
            aria-label="Sisipkan rumus"
        >
            <button
                v-for="t in compact ? tools.slice(0, 8) : tools"
                :key="t.title"
                type="button"
                class="h-8 min-w-8 rounded-md border bg-card px-2 font-mono text-xs hover:bg-accent"
                :title="t.title"
                :aria-label="t.title"
                @click="insert(t.snippet)"
            >
                {{ t.label }}
            </button>
        </div>
        <div :class="compact ? 'grid gap-2' : 'grid gap-3 md:grid-cols-2'">
            <textarea
                ref="area"
                v-model="model"
                :rows="compact ? 2 : rows"
                :placeholder="placeholder"
                spellcheck="false"
                class="w-full rounded-md border border-input bg-card px-3 py-2 font-mono text-sm leading-relaxed outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
            />
            <div
                v-if="showPreview"
                class="min-h-12 overflow-x-auto rounded-md border border-dashed bg-muted/40 px-3 py-2 text-sm leading-relaxed"
                aria-live="polite"
            >
                <div
                    class="mb-1 text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                >
                    Pratinjau
                </div>
                <MathText v-if="model" :text="model" />
                <span v-else class="text-muted-foreground"
                    >Belum ada teks.</span
                >
            </div>
        </div>
        <p v-if="errors.length" class="text-xs text-destructive">
            Rumus belum benar: {{ errors[0] }}
        </p>
        <p v-else-if="!compact" class="text-xs text-muted-foreground">
            {{ help }}
        </p>
    </div>
</template>
