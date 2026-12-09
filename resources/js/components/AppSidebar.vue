<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { adminNav, studentNav, teacherNav } from '@/lib/navigation';

const page = usePage();
const auth = computed(() => page.props.auth);
const student = computed(() =>
    studentNav.map((i) =>
        i.href === '/notifikasi'
            ? { ...i, badge: auth.value.unreadNotifications }
            : i,
    ),
);
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="auth.isAdmin ? '/admin' : '/dashboard'">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain v-if="auth.isAdmin" label="Admin" :items="adminNav" />
            <NavMain
                v-if="auth.isTeacher || auth.isAdmin"
                label="Guru"
                :items="teacherNav"
            />
            <NavMain label="Belajar" :items="student" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
