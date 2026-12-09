<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { studentNav } from '@/lib/navigation';

// UI_UX_GUIDELINES: navigasi bawah di HP untuk peserta.
const { isCurrentUrl } = useCurrentUrl();
const page = usePage();
const unread = computed(() => page.props.auth.unreadNotifications);
const items = studentNav.slice(0, 5);
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t bg-background/95 backdrop-blur md:hidden"
    >
        <Link
            v-for="item in items"
            :key="item.title"
            :href="item.href"
            class="relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px]"
            :class="
                isCurrentUrl(item.href)
                    ? 'font-medium text-primary'
                    : 'text-muted-foreground'
            "
        >
            <component :is="item.icon" class="size-5" />
            <span>{{ item.title.replace('Kursus Saya', 'Kursus') }}</span>
            <span
                v-if="item.href === '/notifikasi' && unread"
                class="absolute top-1.5 right-1/4 rounded-full bg-red-600 px-1.5 text-[10px] leading-4 text-white"
                >{{ unread }}</span
            >
        </Link>
    </nav>
</template>
