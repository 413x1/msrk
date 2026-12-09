<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import Page from '@/components/msrk/Page.vue';
import PageHeader from '@/components/msrk/PageHeader.vue';
import Pagination from '@/components/msrk/Pagination.vue';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    users: {
        data: {
            id: number;
            name: string;
            username: string | null;
            email: string;
            is_admin: boolean;
            is_teacher: boolean;
            verified: boolean;
            created_at: string;
        }[];
        links: any[];
    };
    filters: { q?: string; role?: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pengguna', href: '/admin/pengguna' }] },
});

const q = ref(props.filters.q ?? '');
const role = ref(props.filters.role ?? null);
let t: number | undefined;
watch([q, role], () => {
    window.clearTimeout(t);
    t = window.setTimeout(
        () =>
            router.get(
                '/admin/pengguna',
                { q: q.value || undefined, role: role.value || undefined },
                { preserveState: true, replace: true },
            ),
        300,
    );
});
</script>

<template>
    <Head title="Pengguna" />
    <Page>
        <PageHeader title="Pengguna" />
        <div class="mb-4 grid gap-2 sm:grid-cols-3">
            <Input
                v-model="q"
                class="sm:col-span-2"
                placeholder="Cari nama, email, username…"
            />
            <NativeSelect
                v-model="role"
                :options="[{ value: 'guru', label: 'Guru saja' }]"
                placeholder="Semua pengguna"
            />
        </div>
        <ul class="divide-y rounded-xl border bg-card">
            <li v-for="u in users.data" :key="u.id">
                <Link
                    :href="`/admin/pengguna/${u.id}`"
                    class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 hover:bg-accent"
                >
                    <span class="min-w-0">
                        <span class="block font-medium"
                            >{{ u.name }}
                            <span class="text-xs text-muted-foreground"
                                >@{{ u.username }}</span
                            ></span
                        >
                        <span class="text-xs text-muted-foreground"
                            >{{ u.email }} · daftar {{ formatDate(u.created_at)
                            }}<span v-if="!u.verified">
                                · belum verifikasi</span
                            ></span
                        >
                    </span>
                    <span class="flex gap-1 text-xs">
                        <span v-if="u.is_admin" class="rounded-full border px-2"
                            >Admin</span
                        >
                        <span
                            v-if="u.is_teacher"
                            class="rounded-full border px-2"
                            >Guru</span
                        >
                    </span>
                </Link>
            </li>
        </ul>
        <Pagination :links="users.links" />
    </Page>
</template>
