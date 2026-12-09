<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

// SECURITY.md: PDF dirender PDF.js tanpa tombol unduh; watermark nama + email peserta di setiap halaman.
const props = defineProps<{ url: string; watermark: string }>();

const container = ref<HTMLDivElement | null>(null);
const status = ref<'loading' | 'ready' | 'error'>('loading');
let destroyed = false;

function drawWatermark(ctx: CanvasRenderingContext2D, w: number, h: number) {
    ctx.save();
    ctx.globalAlpha = 0.12;
    ctx.fillStyle = '#000';
    ctx.font = `${Math.max(14, Math.round(w / 40))}px sans-serif`;
    ctx.translate(w / 2, h / 2);
    ctx.rotate(-Math.PI / 6);
    const step = Math.max(140, Math.round(h / 6));
    for (let y = -h; y < h; y += step) {
        for (let x = -w; x < w; x += Math.round(w / 1.6)) {
            ctx.fillText(props.watermark, x, y);
        }
    }
    ctx.restore();
}

onMounted(async () => {
    try {
        const pdfjs = await import('pdfjs-dist');
        const worker = await import('pdfjs-dist/build/pdf.worker.min.mjs?url');
        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

        const doc = await pdfjs.getDocument({ url: props.url }).promise;
        const width = Math.min(container.value?.clientWidth ?? 800, 900);

        for (let n = 1; n <= doc.numPages && !destroyed; n++) {
            const page = await doc.getPage(n);
            const base = page.getViewport({ scale: 1 });
            const scale = (width / base.width) * (window.devicePixelRatio || 1);
            const viewport = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            canvas.style.width = '100%';
            canvas.className = 'rounded border bg-white shadow-sm';
            const ctx = canvas.getContext('2d')!;
            await page.render({ canvas, canvasContext: ctx, viewport }).promise;
            drawWatermark(ctx, canvas.width, canvas.height);
            container.value?.appendChild(canvas);
        }
        status.value = 'ready';
    } catch {
        status.value = 'error';
    }
});

onBeforeUnmount(() => (destroyed = true));
</script>

<template>
    <div class="select-none" @contextmenu.prevent>
        <p
            v-if="status === 'loading'"
            class="py-6 text-center text-sm text-muted-foreground"
        >
            Memuat dokumen…
        </p>
        <p
            v-if="status === 'error'"
            class="py-6 text-center text-sm text-red-600"
        >
            Dokumen gagal dimuat. Muat ulang halaman.
        </p>
        <div ref="container" class="grid gap-3" />
    </div>
</template>
