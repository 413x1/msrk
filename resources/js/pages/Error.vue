<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{ status: number; message?: string | null }>();

const text = computed(
    () =>
        props.message ||
        {
            403: 'Anda tidak punya akses ke halaman ini.',
            404: 'Halaman tidak ditemukan.',
            429: 'Terlalu banyak percobaan, coba lagi beberapa menit lagi.',
            500: 'Terjadi kesalahan. Coba lagi atau hubungi admin.',
            503: 'Sedang ada pemeliharaan. Coba lagi sebentar lagi.',
        }[props.status] ||
        'Terjadi kesalahan.',
);
</script>

<template>
    <Head :title="String(status)" />
    <div
        class="mx-auto flex max-w-md flex-col items-center px-4 py-20 text-center"
    >
        <div class="text-5xl font-bold text-muted-foreground">{{ status }}</div>
        <p class="mt-4">{{ text }}</p>
        <Button as-child class="mt-6"
            ><Link href="/">Kembali ke beranda</Link></Button
        >
    </div>
</template>
