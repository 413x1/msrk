<script setup lang="ts">
import type { Node as PmNode } from '@tiptap/pm/model';
import type { EditorView } from '@tiptap/pm/view';
import Image from '@tiptap/extension-image';
import { Placeholder } from '@tiptap/extension-placeholder';
import Subscript from '@tiptap/extension-subscript';
import Superscript from '@tiptap/extension-superscript';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    ImagePlus,
    Italic,
    List,
    ListOrdered,
    Loader2,
    Quote,
    Redo2,
    Sigma,
    Strikethrough,
    Subscript as SubIcon,
    Superscript as SupIcon,
    Underline,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import QuestionText from '@/components/msrk/QuestionText.vue';
import { hasMath } from '@/lib/math';
import { cn } from '@/lib/utils';

/**
 * Editor teks biasa untuk soal (gaya pengolah kata). Gambar bisa ditempel (Ctrl+V),
 * diseret ke editor, atau dipilih dari tombol gambar; semuanya diunggah ke server
 * (maks 2 MB) lalu disisipkan. Rumus LaTeX $...$ tetap bisa diketik.
 */
const props = withDefaults(
    defineProps<{ compact?: boolean; placeholder?: string; class?: string }>(),
    { compact: false, placeholder: 'Tulis di sini…', class: '' },
);
const model = defineModel<string | null>({ default: '' });

const UPLOAD_URL = '/guru/soal/gambar';
const MAX_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const uploading = ref(0);
const fileInput = ref<HTMLInputElement | null>(null);

// Gambar menyimpan path file (data-file); src hanya URL sementara untuk ditampilkan.
const InlineImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            file: {
                default: null,
                parseHTML: (el: HTMLElement) => el.getAttribute('data-file'),
                renderHTML: (attrs: Record<string, unknown>) =>
                    attrs.file ? { 'data-file': attrs.file } : {},
            },
        };
    },
}).configure({ inline: false, allowBase64: true });

const xsrfToken = () =>
    decodeURIComponent(
        document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

async function upload(
    file: File,
): Promise<{ file: string; url: string } | null> {
    if (!IMAGE_TYPES.includes(file.type)) {
        toast.error('Gambar harus JPG, PNG, atau WebP.');

        return null;
    }
    if (file.size > MAX_BYTES) {
        toast.error('Ukuran gambar maksimal 2 MB.');

        return null;
    }
    const body = new FormData();
    body.append('image', file, file.name || 'gambar.png');
    uploading.value++;
    try {
        const res = await fetch(UPLOAD_URL, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrfToken(),
            },
        });
        if (!res.ok) {
            const data = await res.json().catch(() => null);
            toast.error(
                data?.errors?.image?.[0] ??
                    data?.message ??
                    'Gambar gagal diunggah. Coba lagi.',
            );

            return null;
        }

        return await res.json();
    } catch {
        toast.error('Koneksi terputus. Gambar belum terunggah.');

        return null;
    } finally {
        uploading.value--;
    }
}

async function insertFiles(files: File[], pos?: number) {
    for (const file of files) {
        const result = await upload(file);
        if (!result || !editor.value) {
            continue;
        }
        const image = {
            type: 'image',
            attrs: { src: result.url, alt: 'Gambar', file: result.file },
        };
        const chain = editor.value.chain().focus();
        (pos !== undefined
            ? chain.insertContentAt(pos, image)
            : chain.insertContent(image)
        ).run();
    }
}

const imageFiles = (list: FileList | null | undefined) =>
    Array.from(list ?? []).filter((f) => f.type.startsWith('image/'));

/**
 * Gambar yang ikut tersalin sebagai HTML (dari web, Word, Google Docs) belum ada di server.
 * Coba ambil lalu unggah; jika tidak bisa (diblokir situs asal), gambar dibuang.
 */
async function adoptForeignImages(view: EditorView) {
    const foreign: { node: PmNode; pos: number }[] = [];
    view.state.doc.descendants((node, pos) => {
        if (node.type.name === 'image' && !node.attrs.file) {
            foreign.push({ node, pos });
        }
    });
    let failed = 0;
    for (const { node } of foreign) {
        let result: { file: string; url: string } | null = null;
        try {
            const blob = await (await fetch(node.attrs.src)).blob();
            result = await upload(
                new File([blob], 'tempel', { type: blob.type }),
            );
        } catch {
            result = null;
        }
        // Posisi bisa bergeser selama menunggu: cari ulang node yang sama.
        const current = editor.value;
        if (!current) {
            return;
        }
        let at = -1;
        current.state.doc.descendants((n, p) => {
            if (
                at < 0 &&
                n.type.name === 'image' &&
                !n.attrs.file &&
                n.attrs.src === node.attrs.src
            ) {
                at = p;
            }
        });
        if (at < 0) {
            continue;
        }
        const tr = current.state.tr;
        if (result) {
            tr.setNodeMarkup(at, undefined, {
                ...node.attrs,
                src: result.url,
                file: result.file,
            });
        } else {
            tr.delete(at, at + node.nodeSize);
            failed++;
        }
        current.view.dispatch(tr);
    }
    if (failed) {
        toast.warning(
            `${failed} gambar dari teks yang ditempel tidak bisa disalin. Salin gambarnya saja (klik kanan → Salin gambar) lalu tempel lagi.`,
        );
    }
}

const editor = useEditor({
    content: model.value || '',
    extensions: [
        StarterKit.configure({
            heading: false,
            code: false,
            codeBlock: false,
            horizontalRule: false,
            link: false,
        }),
        Subscript,
        Superscript,
        InlineImage,
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    editorProps: {
        attributes: {
            class: cn(
                'rich-content min-h-[inherit] px-3 py-2 text-base leading-relaxed outline-none md:text-sm',
            ),
        },
        handlePaste(view, event) {
            const files = imageFiles(event.clipboardData?.files);
            if (files.length) {
                event.preventDefault();
                void insertFiles(files);

                return true;
            }
            setTimeout(() => void adoptForeignImages(view), 0);

            return false;
        },
        handleDrop(view, event, _slice, moved) {
            const files = imageFiles(event.dataTransfer?.files);
            if (moved || !files.length) {
                return false;
            }
            event.preventDefault();
            const pos = view.posAtCoords({
                left: event.clientX,
                top: event.clientY,
            })?.pos;
            void insertFiles(files, pos);

            return true;
        },
    },
    onUpdate: ({ editor: e }) => {
        model.value = e.isEmpty ? '' : e.getHTML();
    },
});

watch(model, (value) => {
    const e = editor.value;
    if (e && (value || '') !== (e.isEmpty ? '' : e.getHTML())) {
        e.commands.setContent(value || '', { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

const pickImage = () => fileInput.value?.click();
const onPicked = (event: Event) => {
    const input = event.target as HTMLInputElement;
    void insertFiles(imageFiles(input.files));
    input.value = '';
};

type Tool = {
    title: string;
    icon: unknown;
    run: () => void;
    active?: () => boolean;
};
const tools = computed<Tool[]>(() => {
    const e = editor.value;
    if (!e) {
        return [];
    }
    const all: (Tool & { full?: boolean })[] = [
        {
            title: 'Tebal (Ctrl+B)',
            icon: Bold,
            run: () => e.chain().focus().toggleBold().run(),
            active: () => e.isActive('bold'),
        },
        {
            title: 'Miring (Ctrl+I)',
            icon: Italic,
            run: () => e.chain().focus().toggleItalic().run(),
            active: () => e.isActive('italic'),
        },
        {
            title: 'Garis bawah (Ctrl+U)',
            icon: Underline,
            run: () => e.chain().focus().toggleUnderline().run(),
            active: () => e.isActive('underline'),
        },
        {
            title: 'Coret',
            icon: Strikethrough,
            run: () => e.chain().focus().toggleStrike().run(),
            active: () => e.isActive('strike'),
            full: true,
        },
        {
            title: 'Subskrip (H₂O)',
            icon: SubIcon,
            run: () => e.chain().focus().toggleSubscript().run(),
            active: () => e.isActive('subscript'),
        },
        {
            title: 'Superskrip (x²)',
            icon: SupIcon,
            run: () => e.chain().focus().toggleSuperscript().run(),
            active: () => e.isActive('superscript'),
        },
        {
            title: 'Daftar berpoin',
            icon: List,
            run: () => e.chain().focus().toggleBulletList().run(),
            active: () => e.isActive('bulletList'),
            full: true,
        },
        {
            title: 'Daftar bernomor',
            icon: ListOrdered,
            run: () => e.chain().focus().toggleOrderedList().run(),
            active: () => e.isActive('orderedList'),
            full: true,
        },
        {
            title: 'Kutipan',
            icon: Quote,
            run: () => e.chain().focus().toggleBlockquote().run(),
            active: () => e.isActive('blockquote'),
            full: true,
        },
        {
            title: 'Sisipkan rumus LaTeX ($…$)',
            icon: Sigma,
            run: () => {
                e.chain().focus().insertContent('$  $').run();
                e.commands.setTextSelection(e.state.selection.from - 2);
            },
        },
        {
            title: 'Sisipkan gambar (atau tempel dengan Ctrl+V)',
            icon: ImagePlus,
            run: pickImage,
        },
        {
            title: 'Urungkan (Ctrl+Z)',
            icon: Undo2,
            run: () => e.chain().focus().undo().run(),
            full: true,
        },
        {
            title: 'Ulangi (Ctrl+Y)',
            icon: Redo2,
            run: () => e.chain().focus().redo().run(),
            full: true,
        },
    ];

    return all.filter((t) => !props.compact || !t.full);
});

const showMathPreview = computed(() => hasMath(model.value));
</script>

<template>
    <div :class="cn('grid gap-2', props.class)">
        <div
            class="overflow-hidden rounded-md border border-input bg-card focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
        >
            <div
                class="flex flex-wrap items-center gap-0.5 border-b bg-muted/40 px-1 py-1"
                role="toolbar"
                aria-label="Format teks"
            >
                <button
                    v-for="t in tools"
                    :key="t.title"
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded hover:bg-accent"
                    :class="
                        t.active?.()
                            ? 'bg-accent text-primary'
                            : 'text-muted-foreground'
                    "
                    :title="t.title"
                    :aria-label="t.title"
                    :aria-pressed="t.active ? t.active() : undefined"
                    @mousedown.prevent
                    @click="t.run()"
                >
                    <component :is="t.icon" class="size-4" />
                </button>
                <span
                    v-if="uploading"
                    class="ml-auto inline-flex items-center gap-1 px-2 text-xs text-muted-foreground"
                    aria-live="polite"
                >
                    <Loader2 class="size-3.5 animate-spin" /> Mengunggah gambar…
                </span>
            </div>
            <EditorContent
                :editor="editor"
                :class="compact ? 'min-h-16' : 'min-h-40'"
            />
        </div>
        <input
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            class="hidden"
            @change="onPicked"
        />
        <div
            v-if="showMathPreview"
            class="rounded-md border border-dashed bg-muted/40 px-3 py-2 text-sm [&_img]:max-h-20"
            aria-live="polite"
        >
            <div
                class="mb-1 text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
            >
                Pratinjau rumus
            </div>
            <QuestionText :text="model" format="rich" />
        </div>
        <p v-if="!compact" class="text-xs text-muted-foreground">
            Gambar bisa ditempel (Ctrl+V) atau diseret ke sini, maks 2 MB. Rumus
            bisa ditulis di antara $…$.
        </p>
    </div>
</template>
