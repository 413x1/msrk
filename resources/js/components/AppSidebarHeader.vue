<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ThemeToggle from '@/components/msrk/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItem[] }>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const unread = computed(() => page.props.auth.unreadNotifications);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b bg-card px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs
                v-if="breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>
        <ThemeToggle />
        <Link
            href="/notifikasi"
            class="relative inline-flex size-11 items-center justify-center rounded-md hover:bg-accent"
            aria-label="Notifikasi"
        >
            <Bell class="size-5" />
            <span
                v-if="unread"
                class="absolute top-1.5 right-1.5 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 text-white"
                >{{ unread }}</span
            >
        </Link>
    </header>
</template>
