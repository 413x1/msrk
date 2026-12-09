<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Syarat dan Ketentuan" />
    <article class="mx-auto max-w-3xl space-y-4 px-4 py-10 leading-relaxed">
        <h1 class="text-2xl font-bold">Syarat dan Ketentuan</h1>
        <p
            class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200"
        >
            Draf awal berdasarkan aturan bisnis MSRK. Teks final ditentukan
            pemilik proyek sebelum rilis.
        </p>
        <ul class="list-disc space-y-2 pl-5">
            <li>
                Satu akun dapat aktif di maksimal 3 perangkat. Login di
                perangkat ke-4 mengakhiri sesi perangkat terlama.
            </li>
            <li>Email wajib diverifikasi sebelum membeli.</li>
            <li>
                Pembayaran dilakukan lewat transfer ke rekening yang tertera.
                Bukti transfer harus diunggah dalam 1 jam, jika tidak pesanan
                kedaluwarsa.
            </li>
            <li>
                Masa akses dihitung sejak pembayaran diverifikasi admin: paket
                satuan, bundling, dan langganan bulanan berlaku 1 bulan;
                langganan tahunan berlaku 1 tahun.
            </li>
            <li>
                Tidak ada pengembalian dana setelah pembayaran diverifikasi.
            </li>
            <li>
                Materi dan dokumen hanya untuk penggunaan pribadi. Dokumen
                diberi tanda air nama dan email peserta; dilarang
                menyebarluaskan.
            </li>
            <li>
                Riwayat nilai dan pembahasan tetap dapat dilihat setelah masa
                akses habis.
            </li>
        </ul>
    </article>
</template>
