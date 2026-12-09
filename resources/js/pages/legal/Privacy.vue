<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Kebijakan Privasi" />
    <article class="mx-auto max-w-3xl space-y-4 px-4 py-10 leading-relaxed">
        <h1 class="text-2xl font-bold">Kebijakan Privasi</h1>
        <p
            class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200"
        >
            Draf awal. Teks final wajib ditinjau pemilik proyek (sebaiknya
            dengan penasihat hukum) sebelum rilis, sesuai UU Pelindungan Data
            Pribadi.
        </p>
        <h2 class="text-lg font-semibold">Data yang kami kumpulkan</h2>
        <p>
            Nama, username, email, nomor WhatsApp, jenis kelamin, dan tanggal
            lahir. Kami juga mencatat perangkat dan alamat IP saat login untuk
            membatasi akun ke 3 perangkat aktif, serta riwayat belajar dan nilai
            test.
        </p>
        <h2 class="text-lg font-semibold">Penggunaan data</h2>
        <p>
            Data dipakai untuk mengelola akun, memberi akses konten yang dibeli,
            memproses pembayaran, mengirim email terkait akun dan pesanan, serta
            menampilkan hasil belajar.
        </p>
        <h2 class="text-lg font-semibold">Penyimpanan dan keamanan</h2>
        <p>
            Data disimpan di server kami dan penyimpanan file privat. Hanya
            admin yang dapat melihat data pribadi peserta. Bukti transfer hanya
            dapat dilihat pemilik pesanan dan admin.
        </p>
        <h2 class="text-lg font-semibold">Hak Anda</h2>
        <p>
            Anda dapat memperbarui data di halaman pengaturan akun, atau
            menghapus akun. Untuk permintaan lain, hubungi admin.
        </p>
    </article>
</template>
