<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import Textarea from './Textarea.vue';

// Action button with confirmation; optional required note (reject flows).
const props = defineProps<{
    url: string;
    method?: 'post' | 'put' | 'delete';
    title: string;
    description?: string;
    confirmLabel?: string;
    variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost';
    size?: 'default' | 'sm' | 'lg';
    withNote?: boolean;
    noteLabel?: string;
    data?: Record<string, unknown>;
}>();

const open = ref(false);
const note = ref('');
const processing = ref(false);
const error = ref<string | null>(null);

function submit() {
    processing.value = true;
    error.value = null;
    router.visit(props.url, {
        method: props.method ?? 'post',
        data: {
            ...props.data,
            ...(props.withNote ? { note: note.value } : {}),
        },
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            note.value = '';
        },
        onError: (errors) => {
            error.value = Object.values(errors)[0] ?? 'Terjadi kesalahan.';
        },
        onFinish: () => (processing.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant ?? 'default'" :size="size ?? 'sm'"
                ><slot
            /></Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">{{
                    description
                }}</DialogDescription>
            </DialogHeader>
            <div v-if="withNote" class="grid gap-2">
                <label class="text-sm font-medium">{{
                    noteLabel ?? 'Catatan'
                }}</label>
                <Textarea v-model="note" />
            </div>
            <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            <DialogFooter>
                <Button variant="outline" @click="open = false">Batal</Button>
                <Button
                    :variant="
                        variant === 'destructive' ? 'destructive' : 'default'
                    "
                    :disabled="processing"
                    @click="submit"
                >
                    {{ confirmLabel ?? 'Ya, lanjutkan' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
