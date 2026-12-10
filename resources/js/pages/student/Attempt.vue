<script setup lang="ts">
import QuestionText from '@/components/msrk/QuestionText.vue';
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Grid3x3, TriangleAlert } from '@lucide/vue';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import { formatCountdown } from '@/lib/format';

/*
 * CAT screen (UI_UX_GUIDELINES). Server owns the state: drawn questions, option order and deadlines.
 * Each click is saved; failed saves are queued (also in localStorage) and retried automatically.
 */
type Option = {
    id: number;
    label: string;
    body: string | null;
    image_url: string | null;
};
type Question = {
    id: number;
    number: number;
    subtest_id: number;
    body: string | null;
    image_url: string | null;
    passage: string | null;
    text_format: string;
    passage_image_url: string | null;
    options: Option[];
    answer: number | null;
    doubtful: boolean;
};
type Subtest = {
    id: number;
    name: string;
    minutes: number | null;
    deadline_at: string | null;
};

const props = defineProps<{
    attempt: {
        id: number;
        title: string;
        timer_mode: 'overall' | 'per_subtest';
        deadline_at: string;
        server_now: string;
        subtests: Subtest[];
    };
    questions: Question[];
}>();

const qs = reactive(props.questions.map((q) => ({ ...q })));
const subtests = reactive(props.attempt.subtests.map((s) => ({ ...s })));
const storageKey = `msrk-attempt-${props.attempt.id}`;
const index = ref(Number(localStorage.getItem(storageKey + '-pos') ?? 0) || 0);
const current = computed(() => qs[Math.min(index.value, qs.length - 1)]);
const currentSubtest = computed(() =>
    subtests.find((s) => s.id === current.value.subtest_id)!,
);

// ---- Server-based timer ----
const offset = new Date(props.attempt.server_now).getTime() - Date.now();
const now = ref(Date.now() + offset);
const attemptDeadline = new Date(props.attempt.deadline_at).getTime();
const activeDeadline = computed(() => {
    if (
        props.attempt.timer_mode === 'per_subtest' &&
        currentSubtest.value.deadline_at
    ) {
        return Math.min(
            new Date(currentSubtest.value.deadline_at).getTime(),
            attemptDeadline,
        );
    }

    return attemptDeadline;
});
const remaining = computed(() =>
    Math.max(0, (activeDeadline.value - now.value) / 1000),
);
const subtestExpired = computed(
    () =>
        props.attempt.timer_mode === 'per_subtest' &&
        !!currentSubtest.value.deadline_at &&
        remaining.value <= 0,
);

// ---- Save queue ----
type Pending = {
    question_id: number;
    option_id: number | null;
    doubtful: boolean;
};
const queue = reactive<Record<number, Pending>>(
    JSON.parse(localStorage.getItem(storageKey) ?? '{}'),
);
const saveState = ref<'idle' | 'saving' | 'saved' | 'offline'>('idle');
let flushing = false;
let finished = false;

function csrf(): string {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return m ? decodeURIComponent(m[1]) : '';
}

async function post(url: string, body: unknown = {}): Promise<Response> {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
}

function persistQueue() {
    localStorage.setItem(storageKey, JSON.stringify(queue));
}

function goToResult() {
    if (finished) {
        return;
    }
    finished = true;
    localStorage.removeItem(storageKey);
    localStorage.removeItem(storageKey + '-pos');
    router.visit(`/pengerjaan/${props.attempt.id}/hasil`);
}

async function flush() {
    if (flushing || finished) {
        return;
    }
    flushing = true;
    try {
        for (const key of Object.keys(queue)) {
            const item = queue[Number(key)];
            saveState.value = 'saving';
            const res = await post(
                `/pengerjaan/${props.attempt.id}/jawab`,
                item,
            );
            if (res.status === 409) {
                goToResult(); // waktu habis / sudah dikumpulkan
                return;
            }
            if (!res.ok && res.status !== 422 && res.status !== 404) {
                throw new Error(String(res.status));
            }
            if (queue[Number(key)] === item) {
                delete queue[Number(key)];
            }
            persistQueue();
        }
        saveState.value = 'saved';
    } catch {
        saveState.value = 'offline';
    } finally {
        flushing = false;
    }
}

function record(q: Question) {
    queue[q.id] = {
        question_id: q.id,
        option_id: q.answer,
        doubtful: q.doubtful,
    };
    persistQueue();
    void flush();
}

function choose(option: Option) {
    if (subtestExpired.value) {
        return;
    }
    current.value.answer =
        current.value.answer === option.id ? null : option.id;
    record(current.value);
}

function toggleDoubt() {
    if (subtestExpired.value) {
        return;
    }
    current.value.doubtful = !current.value.doubtful;
    record(current.value);
}

// ---- Navigation ----
const panelOpen = ref(false);
function go(i: number) {
    index.value = Math.max(0, Math.min(qs.length - 1, i));
    panelOpen.value = false;
}
watch(index, (i) => localStorage.setItem(storageKey + '-pos', String(i)));

// Per-subtest timer: start the clock of a subtest when it is opened.
watch(
    () => currentSubtest.value.id,
    async () => {
        const s = currentSubtest.value;
        if (props.attempt.timer_mode !== 'per_subtest' || s.deadline_at) {
            return;
        }
        const res = await post(
            `/pengerjaan/${props.attempt.id}/subtes/${s.id}`,
        );
        if (res.ok) {
            s.deadline_at = (await res.json()).deadline_at;
        }
    },
    { immediate: true },
);

const unanswered = computed(() => qs.filter((q) => q.answer === null).length);
const doubtful = computed(() => qs.filter((q) => q.doubtful).length);

// ---- Submit ----
const confirmOpen = ref(false);
const submitting = ref(false);
async function submit() {
    if (submitting.value || finished) {
        return;
    }
    submitting.value = true;
    await flush();
    finished = true;
    localStorage.removeItem(storageKey);
    localStorage.removeItem(storageKey + '-pos');
    router.post(
        `/pengerjaan/${props.attempt.id}/selesai`,
        {},
        { onFinish: () => (submitting.value = false) },
    );
}

// ---- Anti-cheat ringan: catat + peringatkan pindah tab ----
const tabWarning = ref(false);
function onVisibility() {
    if (document.visibilityState === 'hidden' && !finished) {
        void post(`/pengerjaan/${props.attempt.id}/pindah-tab`);
    } else if (document.visibilityState === 'visible' && !finished) {
        tabWarning.value = true;
        void flush();
    }
}

let ticker: number | undefined;
let retry: number | undefined;
onMounted(() => {
    document.addEventListener('visibilitychange', onVisibility);
    window.addEventListener('online', flush);
    ticker = window.setInterval(() => {
        now.value = Date.now() + offset;
        if (!finished && now.value >= attemptDeadline + 1000) {
            void submit();
        }
        // Per-subtest: all subtests opened and expired → submit.
        if (
            !finished &&
            props.attempt.timer_mode === 'per_subtest' &&
            subtests.every(
                (s) =>
                    s.deadline_at &&
                    new Date(s.deadline_at).getTime() <= now.value,
            )
        ) {
            void submit();
        }
    }, 1000);
    retry = window.setInterval(
        () => Object.keys(queue).length && flush(),
        3000,
    );
    if (Object.keys(queue).length) {
        void flush();
    }
});
onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', onVisibility);
    window.removeEventListener('online', flush);
    window.clearInterval(ticker);
    window.clearInterval(retry);
});

const statusClass = (q: Question, i: number) => [
    i === index.value ? 'ring-2 ring-primary ring-offset-1' : '',
    q.doubtful
        ? 'bg-amber-400 text-black border-amber-500'
        : q.answer !== null
          ? 'bg-green-600 text-white border-green-700'
          : 'bg-muted text-foreground',
];
</script>

<template>
    <Head :title="attempt.title" />
    <div
        class="flex min-h-svh flex-col bg-background select-none"
        @copy.prevent
        @cut.prevent
        @contextmenu.prevent
    >
        <!-- Atas: nama test, subtes aktif, timer besar -->
        <header
            class="sticky top-0 z-20 border-b bg-background/95 backdrop-blur"
        >
            <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2">
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold">
                        {{ attempt.title }}
                    </div>
                    <div class="truncate text-xs text-muted-foreground">
                        Subtes: {{ currentSubtest.name }}
                    </div>
                </div>
                <div class="text-right">
                    <div
                        class="font-mono text-2xl font-bold tabular-nums sm:text-3xl"
                        :class="remaining < 300 ? 'text-red-600' : ''"
                        role="timer"
                        :aria-label="`Sisa waktu ${formatCountdown(remaining)}`"
                    >
                        {{ formatCountdown(remaining) }}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        <span v-if="saveState === 'saving'">Menyimpan…</span>
                        <span
                            v-else-if="saveState === 'saved'"
                            class="text-green-700 dark:text-green-400"
                            >Tersimpan</span
                        >
                        <span
                            v-else-if="saveState === 'offline'"
                            class="text-red-600"
                            >Offline, menyimpan ulang…</span
                        >
                        <span v-else>sisa waktu</span>
                    </div>
                </div>
            </div>
        </header>

        <div
            class="mx-auto grid w-full max-w-6xl flex-1 gap-6 px-4 py-4 lg:grid-cols-[1fr_280px]"
        >
            <!-- Tengah: bacaan, soal, pilihan -->
            <main class="min-w-0 pb-28 lg:pb-4">
                <div class="mb-3 flex items-center justify-between">
                    <div class="text-sm font-medium">
                        Soal {{ current.number }} dari {{ qs.length }}
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        class="lg:hidden"
                        @click="panelOpen = true"
                        ><Grid3x3 class="size-4" /> Nomor soal</Button
                    >
                </div>

                <div
                    v-if="subtestExpired"
                    class="mb-3 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-200"
                >
                    Waktu subtes ini sudah habis. Jawaban di subtes ini tidak
                    bisa diubah.
                </div>

                <div
                    v-if="current.passage || current.passage_image_url"
                    class="mb-4 max-h-72 overflow-y-auto rounded-lg border bg-muted/40 p-4 text-sm leading-relaxed whitespace-pre-line"
                >
                    <QuestionText :text="current.passage" format="rich" />
                    <img
                        v-if="current.passage_image_url"
                        :src="current.passage_image_url"
                        alt="Gambar bacaan"
                        class="mt-2 max-h-64 rounded"
                    />
                </div>

                <QuestionText
                    :format="current.text_format"
                    class="text-base leading-relaxed"
                    :text="current.body"
                />
                <img
                    v-if="current.image_url"
                    :src="current.image_url"
                    alt="Gambar soal"
                    class="mt-3 max-h-80 rounded border"
                />

                <div class="mt-5 grid gap-3">
                    <button
                        v-for="o in current.options"
                        :key="o.id"
                        type="button"
                        class="flex min-h-14 items-start gap-3 rounded-lg border p-3 text-left transition-colors disabled:opacity-60"
                        :class="
                            current.answer === o.id
                                ? 'border-primary bg-primary/10'
                                : 'bg-card hover:bg-accent'
                        "
                        :disabled="subtestExpired"
                        :aria-pressed="current.answer === o.id"
                        @click="choose(o)"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full border font-semibold"
                            :class="
                                current.answer === o.id
                                    ? 'bg-primary text-primary-foreground'
                                    : ''
                            "
                            >{{ o.label }}</span
                        >
                        <span class="pt-1">
                            <QuestionText
                                :text="o.body"
                                :format="current.text_format"
                            />
                            <img
                                v-if="o.image_url"
                                :src="o.image_url"
                                :alt="`Pilihan ${o.label}`"
                                class="mt-2 max-h-40 rounded"
                            />
                        </span>
                    </button>
                </div>
            </main>

            <!-- Panel nomor soal (desktop) -->
            <aside class="hidden lg:block">
                <div class="sticky top-20 rounded-xl border bg-card p-4">
                    <template v-for="s in subtests" :key="s.id">
                        <div
                            class="mt-2 mb-2 text-xs font-semibold text-muted-foreground uppercase first:mt-0"
                        >
                            {{ s.name }}
                        </div>
                        <div class="grid grid-cols-5 gap-1.5">
                            <template v-for="(q, i) in qs" :key="q.id">
                                <button
                                    v-if="q.subtest_id === s.id"
                                    class="h-10 rounded-md border text-sm font-medium"
                                    :class="statusClass(q, i)"
                                    @click="go(i)"
                                >
                                    {{ q.number }}
                                </button>
                            </template>
                        </div>
                    </template>
                    <div class="mt-4 grid gap-1 text-xs text-muted-foreground">
                        <span
                            ><i
                                class="mr-1 inline-block size-3 rounded-sm bg-green-600 align-middle"
                            />Dijawab</span
                        >
                        <span
                            ><i
                                class="mr-1 inline-block size-3 rounded-sm bg-amber-400 align-middle"
                            />Ragu-ragu</span
                        >
                        <span
                            ><i
                                class="mr-1 inline-block size-3 rounded-sm bg-muted align-middle"
                            />Belum dijawab</span
                        >
                    </div>
                    <Button
                        class="mt-4 w-full"
                        variant="destructive"
                        @click="confirmOpen = true"
                        >Selesai</Button
                    >
                </div>
            </aside>
        </div>

        <!-- Bawah: Sebelumnya, Ragu-ragu, Berikutnya -->
        <footer
            class="fixed inset-x-0 bottom-0 z-20 border-t bg-background/95 backdrop-blur"
        >
            <div class="mx-auto flex max-w-6xl items-center gap-2 px-4 py-3">
                <Button
                    variant="outline"
                    class="h-12 flex-1 sm:flex-none"
                    :disabled="index === 0"
                    @click="go(index - 1)"
                    ><ChevronLeft class="size-4" /> Sebelumnya</Button
                >
                <Button
                    variant="outline"
                    class="h-12 flex-1 sm:flex-none"
                    :class="
                        current.doubtful
                            ? 'border-amber-500 bg-amber-100 dark:bg-amber-950'
                            : ''
                    "
                    :disabled="subtestExpired"
                    @click="toggleDoubt"
                    >Ragu-ragu</Button
                >
                <Button
                    v-if="index < qs.length - 1"
                    class="h-12 flex-1 sm:ml-auto sm:flex-none"
                    @click="go(index + 1)"
                    >Berikutnya <ChevronRight class="size-4"
                /></Button>
                <Button
                    v-else
                    variant="destructive"
                    class="h-12 flex-1 sm:ml-auto sm:flex-none"
                    @click="confirmOpen = true"
                    >Selesai</Button
                >
            </div>
        </footer>

        <!-- Panel nomor soal (HP: drawer) -->
        <Sheet v-model:open="panelOpen">
            <SheetContent side="bottom" class="max-h-[80svh] overflow-y-auto">
                <SheetHeader><SheetTitle>Nomor soal</SheetTitle></SheetHeader>
                <div class="px-4 pb-6">
                    <template v-for="s in subtests" :key="s.id">
                        <div
                            class="mt-3 mb-2 text-xs font-semibold text-muted-foreground uppercase"
                        >
                            {{ s.name }}
                        </div>
                        <div class="grid grid-cols-6 gap-2">
                            <template v-for="(q, i) in qs" :key="q.id">
                                <button
                                    v-if="q.subtest_id === s.id"
                                    class="h-11 rounded-md border text-sm font-medium"
                                    :class="statusClass(q, i)"
                                    @click="go(i)"
                                >
                                    {{ q.number }}
                                </button>
                            </template>
                        </div>
                    </template>
                    <Button
                        class="mt-5 h-11 w-full"
                        variant="destructive"
                        @click="((panelOpen = false), (confirmOpen = true))"
                        >Selesai</Button
                    >
                </div>
            </SheetContent>
        </Sheet>

        <!-- Konfirmasi selesai -->
        <Dialog v-model:open="confirmOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Selesaikan test?</DialogTitle>
                    <DialogDescription>
                        Belum dijawab: <b>{{ unanswered }}</b> soal. Ragu-ragu:
                        <b>{{ doubtful }}</b> soal. Setelah dikumpulkan, jawaban
                        tidak bisa diubah.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="confirmOpen = false"
                        >Kembali</Button
                    >
                    <Button
                        variant="destructive"
                        :disabled="submitting"
                        @click="submit"
                        >Ya, kumpulkan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Peringatan pindah tab -->
        <Dialog v-model:open="tabWarning">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2"
                        ><TriangleAlert class="size-5 text-amber-500" /> Anda
                        meninggalkan halaman test</DialogTitle
                    >
                    <DialogDescription
                        >Perpindahan tab dicatat. Tetap di halaman ini sampai
                        test selesai. Timer terus berjalan.</DialogDescription
                    >
                </DialogHeader>
                <DialogFooter
                    ><Button @click="tabWarning = false"
                        >Lanjutkan mengerjakan</Button
                    ></DialogFooter
                >
            </DialogContent>
        </Dialog>
        <Toaster rich-colors position="top-center" />
    </div>
</template>
