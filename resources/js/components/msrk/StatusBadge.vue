<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

// UI_UX_GUIDELINES: hijau = berhasil/aktif, kuning = menunggu/ragu, merah = gagal/habis/ditolak, abu = draf.
const props = defineProps<{ status: string; label?: string }>();

const tone = computed(() => {
    switch (props.status) {
        case 'terbit':
        case 'aktif':
        case 'diverifikasi':
        case 'disetujui':
            return 'bg-green-100 text-green-800 border-green-200 dark:bg-green-950 dark:text-green-300 dark:border-green-900';
        case 'menunggu':
        case 'menunggu_bukti':
        case 'menunggu_verifikasi':
            return 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950 dark:text-amber-300 dark:border-amber-900';
        case 'ditolak':
        case 'habis':
        case 'ditutup':
        case 'kedaluwarsa':
            return 'bg-red-100 text-red-800 border-red-200 dark:bg-red-950 dark:text-red-300 dark:border-red-900';
        default:
            return 'bg-muted text-muted-foreground border-border';
    }
});
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                tone,
            )
        "
    >
        {{ label ?? status }}
    </span>
</template>
