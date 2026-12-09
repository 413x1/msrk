<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import ThemeToggle from '@/components/msrk/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';

// UI_UX_GUIDELINES: header (logo, katalog, masuk/daftar), konten, footer (kebijakan privasi, syarat ketentuan).
const page = usePage();
const user = computed(() => page.props.auth?.user);
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background">
        <header
            class="sticky top-0 z-30 border-b bg-background/95 backdrop-blur"
        >
            <div
                class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4"
            >
                <Link href="/" class="flex items-center gap-2"
                    ><AppLogo
                /></Link>
                <nav class="flex items-center gap-2">
                    <ThemeToggle />
                    <Link
                        href="/"
                        class="hidden px-3 py-2 text-sm hover:underline sm:inline"
                        >Katalog</Link
                    >
                    <template v-if="user">
                        <Button as-child size="sm"
                            ><Link href="/dashboard">Beranda</Link></Button
                        >
                    </template>
                    <template v-else>
                        <Button as-child size="sm" variant="ghost"
                            ><Link href="/login">Masuk</Link></Button
                        >
                        <Button as-child size="sm"
                            ><Link href="/register">Daftar</Link></Button
                        >
                    </template>
                </nav>
            </div>
        </header>
        <main class="flex-1"><slot /></main>
        <footer class="border-t">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:justify-between"
            >
                <span
                    >© {{ new Date().getFullYear() }} MSRK. Persiapan SNBT,
                    CPNS, dan BUMN.</span
                >
                <span class="flex gap-4">
                    <Link href="/kebijakan-privasi" class="hover:underline"
                        >Kebijakan Privasi</Link
                    >
                    <Link href="/syarat-ketentuan" class="hover:underline"
                        >Syarat & Ketentuan</Link
                    >
                </span>
            </div>
        </footer>
        <Toaster rich-colors position="top-center" />
    </div>
</template>
