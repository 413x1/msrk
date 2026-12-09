<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Textarea from '@/components/msrk/Textarea.vue';
import { Button } from '@/components/ui/button';
import InputError from '@/components/InputError.vue';
import { formatDateTime } from '@/lib/format';

type Post = {
    id: number;
    user: string;
    body: string;
    image_url: string | null;
    is_best_answer: boolean;
    is_hidden: boolean;
    created_at: string;
};
type Thread = Post & { replies: Post[] };

const props = defineProps<{
    threads: Thread[];
    discussableType: 'material' | 'subject';
    discussableId: number;
    canModerate: boolean;
    title: string;
}>();

const ask = useForm({
    discussable_type: props.discussableType,
    discussable_id: props.discussableId,
    body: '',
    image: null as File | null,
});
const replyTo = ref<number | null>(null);
const reply = useForm({ body: '', image: null as File | null });

const submitQuestion = () =>
    ask.post('/diskusi', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => ask.reset('body', 'image'),
    });
const submitReply = (id: number) =>
    reply.post(`/diskusi/${id}/balas`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            reply.reset();
            replyTo.value = null;
        },
    });
const act = (url: string) => router.post(url, {}, { preserveScroll: true });
</script>

<template>
    <section class="rounded-xl border bg-card p-5">
        <h2 class="font-semibold">{{ title }}</h2>

        <form class="mt-3 grid gap-2" @submit.prevent="submitQuestion">
            <Textarea
                v-model="ask.body"
                placeholder="Tulis pertanyaan Anda…"
                class="min-h-20"
            />
            <InputError :message="ask.errors.body || ask.errors.image" />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="text-sm"
                    @input="
                        ask.image =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
                />
                <Button
                    type="submit"
                    size="sm"
                    :disabled="ask.processing || !ask.body"
                    >Kirim pertanyaan</Button
                >
            </div>
        </form>

        <p
            v-if="threads.length === 0"
            class="mt-4 text-sm text-muted-foreground"
        >
            Belum ada diskusi.
        </p>
        <ul class="mt-4 grid gap-4">
            <li
                v-for="t in threads"
                :key="t.id"
                class="rounded-lg border bg-card p-4"
                :class="t.is_hidden ? 'opacity-50' : ''"
            >
                <div class="text-sm">
                    <b>{{ t.user }}</b> <span class="text-muted-foreground"
                        >· {{ formatDateTime(t.created_at) }}</span
                    >
                </div>
                <p class="mt-1 text-sm whitespace-pre-line">{{ t.body }}</p>
                <img
                    v-if="t.image_url"
                    :src="t.image_url"
                    alt="Lampiran pertanyaan"
                    class="mt-2 max-h-64 rounded border"
                />
                <div class="mt-2 flex flex-wrap gap-3 text-xs">
                    <button
                        class="underline"
                        @click="replyTo = replyTo === t.id ? null : t.id"
                    >
                        Balas
                    </button>
                    <button
                        v-if="canModerate"
                        class="text-red-600 underline"
                        @click="act(`/diskusi/${t.id}/sembunyikan`)"
                    >
                        {{ t.is_hidden ? 'Tampilkan' : 'Sembunyikan' }}
                    </button>
                </div>

                <ul
                    v-if="t.replies.length"
                    class="mt-3 grid gap-3 border-l-2 pl-4"
                >
                    <li
                        v-for="r in t.replies"
                        :key="r.id"
                        :class="[
                            r.is_hidden ? 'opacity-50' : '',
                            r.is_best_answer
                                ? 'rounded-md bg-green-50 p-2 dark:bg-green-950/40'
                                : '',
                        ]"
                    >
                        <div class="text-sm">
                            <b>{{ r.user }}</b> <span
                                class="text-muted-foreground"
                                >· {{ formatDateTime(r.created_at) }}</span
                            >
                            <span
                                v-if="r.is_best_answer"
                                class="ml-1 text-xs font-medium text-green-700 dark:text-green-400"
                                >Jawaban terbaik</span
                            >
                        </div>
                        <p class="mt-1 text-sm whitespace-pre-line">
                            {{ r.body }}
                        </p>
                        <img
                            v-if="r.image_url"
                            :src="r.image_url"
                            alt="Lampiran balasan"
                            class="mt-2 max-h-64 rounded border"
                        />
                        <div v-if="canModerate" class="mt-1 flex gap-3 text-xs">
                            <button
                                v-if="!r.is_best_answer"
                                class="underline"
                                @click="act(`/diskusi/${r.id}/terbaik`)"
                            >
                                Tandai terbaik
                            </button>
                            <button
                                class="text-red-600 underline"
                                @click="act(`/diskusi/${r.id}/sembunyikan`)"
                            >
                                {{ r.is_hidden ? 'Tampilkan' : 'Sembunyikan' }}
                            </button>
                        </div>
                    </li>
                </ul>

                <form
                    v-if="replyTo === t.id"
                    class="mt-3 grid gap-2"
                    @submit.prevent="submitReply(t.id)"
                >
                    <Textarea
                        v-model="reply.body"
                        placeholder="Tulis balasan…"
                        class="min-h-16"
                    />
                    <InputError :message="reply.errors.body" />
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="text-sm"
                            @input="
                                reply.image =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="reply.processing || !reply.body"
                            >Kirim balasan</Button
                        >
                    </div>
                </form>
            </li>
        </ul>
    </section>
</template>
