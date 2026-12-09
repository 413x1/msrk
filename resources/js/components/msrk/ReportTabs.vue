<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { isCurrentUrl } = useCurrentUrl();
const tabs = [
    ['/admin/laporan/penjualan', 'Penjualan'],
    ['/admin/laporan/akses', 'Akses'],
    ['/admin/laporan/peserta', 'Peserta'],
    ['/admin/laporan/hasil-test', 'Hasil test'],
    ['/admin/log-aktivitas', 'Log aktivitas'],
];
</script>

<template>
    <nav class="mb-6 flex gap-2 overflow-x-auto">
        <Link
            v-for="t in tabs"
            :key="t[0]"
            :href="t[0]"
            class="min-h-10 shrink-0 rounded-full border px-4 py-2 text-sm"
            :class="
                isCurrentUrl(t[0])
                    ? 'bg-primary text-primary-foreground'
                    : 'hover:bg-accent'
            "
            >{{ t[1] }}</Link
        >
    </nav>
</template>
