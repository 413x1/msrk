<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Field from '@/components/msrk/Field.vue';
import NativeSelect from '@/components/msrk/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    user: {
        name: string;
        username: string | null;
        phone_wa: string | null;
        email: string;
    };
    genders: { value: string; label: string }[];
    canSetPassword: boolean;
}>();

defineOptions({
    layout: {
        title: 'Lengkapi profil',
        description: 'Satu langkah lagi sebelum mulai belajar',
    },
});

const form = useForm({
    name: props.user.name,
    username: props.user.username ?? '',
    phone_wa: props.user.phone_wa ?? '',
    gender: null as string | null,
    birth_date: '',
    password: '',
    password_confirmation: '',
});
</script>

<template>
    <Head title="Lengkapi profil" />
    <form class="grid gap-5" @submit.prevent="form.put('/lengkapi-profil')">
        <p class="text-sm text-muted-foreground">
            Masuk sebagai {{ user.email }}
        </p>
        <Field label="Nama lengkap" :error="form.errors.name"
            ><Input v-model="form.name" required
        /></Field>
        <Field label="Username" :error="form.errors.username"
            ><Input v-model="form.username" required
        /></Field>
        <Field label="Nomor WhatsApp" :error="form.errors.phone_wa"
            ><Input
                v-model="form.phone_wa"
                type="tel"
                required
                placeholder="081234567890"
        /></Field>
        <div class="grid grid-cols-2 gap-4">
            <Field label="Jenis kelamin" :error="form.errors.gender"
                ><NativeSelect
                    v-model="form.gender"
                    :options="genders"
                    placeholder="Pilih"
            /></Field>
            <Field label="Tanggal lahir" :error="form.errors.birth_date"
                ><Input v-model="form.birth_date" type="date" required
            /></Field>
        </div>
        <template v-if="canSetPassword">
            <Field
                label="Password (opsional)"
                hint="Buat password agar bisa masuk tanpa Google."
                :error="form.errors.password"
            >
                <Input
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                />
            </Field>
            <Field v-if="form.password" label="Ulangi password"
                ><Input
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
            /></Field>
        </template>
        <Button type="submit" class="h-11" :disabled="form.processing"
            >Simpan dan lanjutkan</Button
        >
    </form>
</template>
