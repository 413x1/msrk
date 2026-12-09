<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import GoogleButton from '@/components/msrk/GoogleButton.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{ passwordRules: string }>();

defineOptions({
    layout: {
        title: 'Buat akun',
        description: 'Daftar untuk mulai belajar dan berlatih soal',
    },
});
</script>

<template>
    <Head title="Daftar" />

    <div class="grid gap-4">
        <GoogleButton />
        <div class="flex items-center gap-3 text-xs text-muted-foreground">
            <span class="h-px flex-1 bg-border" />atau dengan email<span
                class="h-px flex-1 bg-border"
            />
        </div>
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="name">Nama lengkap</Label>
                <Input id="name" name="name" required autocomplete="name" />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="username">Username</Label>
                <Input
                    id="username"
                    name="username"
                    required
                    autocomplete="username"
                    placeholder="huruf, angka, titik, garis bawah"
                />
                <InputError :message="errors.username" />
            </div>
            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="email@contoh.com"
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="phone_wa">Nomor WhatsApp</Label>
                <Input
                    id="phone_wa"
                    type="tel"
                    name="phone_wa"
                    required
                    autocomplete="tel"
                    placeholder="081234567890"
                />
                <InputError :message="errors.phone_wa" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <Label for="gender">Jenis kelamin</Label>
                    <select
                        id="gender"
                        name="gender"
                        required
                        class="h-10 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Pilih</option>
                        <option value="l">Laki-laki</option>
                        <option value="p">Perempuan</option>
                    </select>
                    <InputError :message="errors.gender" />
                </div>
                <div class="grid gap-2">
                    <Label for="birth_date">Tanggal lahir</Label>
                    <Input
                        id="birth_date"
                        type="date"
                        name="birth_date"
                        required
                    />
                    <InputError :message="errors.birth_date" />
                </div>
            </div>
            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <PasswordInput
                    id="password"
                    required
                    autocomplete="new-password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>
            <div class="grid gap-2">
                <Label for="password_confirmation">Ulangi password</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    autocomplete="new-password"
                    name="password_confirmation"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>
            <p class="text-xs text-muted-foreground">
                Dengan mendaftar, Anda menyetujui
                <a href="/syarat-ketentuan" class="underline"
                    >syarat dan ketentuan</a
                >
                serta
                <a href="/kebijakan-privasi" class="underline"
                    >kebijakan privasi</a
                >.
            </p>
            <Button
                type="submit"
                class="h-11 w-full"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Daftar
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Sudah punya akun?
            <TextLink :href="login()" class="underline underline-offset-4"
                >Masuk</TextLink
            >
        </div>
    </Form>
</template>
