import DOMPurify from 'dompurify';
import katex from 'katex';

/**
 * Teks soal berformat LaTeX (gaya Overleaf): teks biasa + rumus di antara
 * $...$ atau \(...\) (dalam baris) dan $$...$$ atau \[...\] (baris sendiri).
 * Tulis \$ untuk tanda dolar biasa.
 *
 * Teks di luar rumus selalu di-escape; rumus dirender KaTeX dengan trust: false,
 * jadi hasilnya aman dipakai dengan v-html.
 */

type Segment = { type: 'text' | 'inline' | 'display'; value: string };

const DELIMITERS: {
    open: string;
    close: string;
    type: 'inline' | 'display';
}[] = [
    { open: '$$', close: '$$', type: 'display' },
    { open: '\\[', close: '\\]', type: 'display' },
    { open: '\\(', close: '\\)', type: 'inline' },
    { open: '$', close: '$', type: 'inline' },
];

export function splitMath(source: string): Segment[] {
    const segments: Segment[] = [];
    let text = '';
    let i = 0;

    const pushText = () => {
        if (text) {
            segments.push({ type: 'text', value: text });
            text = '';
        }
    };

    while (i < source.length) {
        if (source.startsWith('\\$', i)) {
            text += '$';
            i += 2;
            continue;
        }

        const delimiter = DELIMITERS.find((d) => source.startsWith(d.open, i));
        if (delimiter) {
            const start = i + delimiter.open.length;
            const end = findClose(source, delimiter.close, start);
            if (end > start) {
                pushText();
                segments.push({
                    type: delimiter.type,
                    value: source.slice(start, end),
                });
                i = end + delimiter.close.length;
                continue;
            }
        }

        text += source[i];
        i++;
    }
    pushText();

    return segments;
}

/** Cari penutup rumus, lewati \$ di dalam rumus. */
function findClose(source: string, close: string, from: number): number {
    let i = from;
    while (i < source.length) {
        if (source[i] === '\\' && close === '$' && source[i + 1] === '$') {
            i += 2;
            continue;
        }
        if (source.startsWith(close, i)) {
            return i;
        }
        i++;
    }

    return -1;
}

const escapeHtml = (value: string) =>
    value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

export function renderMath(source: string | null | undefined): string {
    if (!source) {
        return '';
    }

    const segments = splitMath(source);

    return segments
        .map((segment, index) => {
            if (segment.type === 'text') {
                // Rumus blok sudah tampil di baris sendiri: buang satu baris baru di
                // sekitarnya agar tidak muncul baris kosong berlebih (whitespace-pre-line).
                let value = segment.value;
                if (segments[index - 1]?.type === 'display') {
                    value = value.replace(/^\r?\n/, '');
                }
                if (segments[index + 1]?.type === 'display') {
                    value = value.replace(/\r?\n$/, '');
                }

                return escapeHtml(value);
            }

            return katex.renderToString(segment.value, {
                displayMode: segment.type === 'display',
                throwOnError: false,
                errorColor: '#dc2626',
                trust: false,
                strict: 'ignore',
                maxExpand: 500,
                maxSize: 20,
                output: 'htmlAndMathml',
            });
        })
        .join('');
}

export function hasMath(source: string | null | undefined): boolean {
    return (
        !!source && splitMath(source).some((segment) => segment.type !== 'text')
    );
}

/** Rumus yang gagal dibaca KaTeX, untuk pesan di editor. */
export function mathErrors(source: string | null | undefined): string[] {
    if (!source) {
        return [];
    }

    const errors: string[] = [];
    for (const segment of splitMath(source)) {
        if (segment.type === 'text') {
            continue;
        }
        try {
            katex.renderToString(segment.value, {
                throwOnError: true,
                trust: false,
                strict: 'ignore',
                maxExpand: 500,
            });
        } catch (error) {
            errors.push(
                error instanceof Error
                    ? error.message.replace(/^KaTeX parse error: /, '')
                    : String(error),
            );
        }
    }

    return errors;
}

const RICH_TAGS = [
    'p',
    'br',
    'strong',
    'b',
    'em',
    'i',
    'u',
    's',
    'sub',
    'sup',
    'ul',
    'ol',
    'li',
    'blockquote',
    'img',
];

/** Bersihkan HTML lalu kembalikan sebagai elemen (bukan string) untuk diolah. */
function sanitizeToElement(html: string, attributes: string[]): HTMLElement {
    const node = DOMPurify.sanitize(html, {
        ALLOWED_TAGS: RICH_TAGS,
        ALLOWED_ATTR: attributes,
        RETURN_DOM: true,
    });

    return node instanceof HTMLElement ? node : document.createElement('body');
}

/**
 * HTML dari editor biasa: dibersihkan lagi di browser (lapis kedua setelah server),
 * lalu rumus $...$ di dalam teks dirender KaTeX.
 */
export function renderRich(html: string | null | undefined): string {
    if (!html) {
        return '';
    }

    const root = sanitizeToElement(html, ['src', 'alt', 'data-file']);

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes: Text[] = [];
    while (walker.nextNode()) {
        nodes.push(walker.currentNode as Text);
    }
    for (const node of nodes) {
        if (hasMath(node.data)) {
            const span = document.createElement('span');
            span.innerHTML = renderMath(node.data);
            node.replaceWith(span);
        }
    }

    return root.innerHTML;
}

/** Teks biasa → paragraf HTML (baris kosong = paragraf baru). */
export function plainToRich(text: string | null | undefined): string {
    const value = (text ?? '').replace(/\r\n/g, '\n').trim();
    if (!value) {
        return '';
    }
    const escape = (s: string) =>
        s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    return value
        .split(/\n\s*\n/)
        .map((p) => `<p>${escape(p.trim()).replace(/\n/g, '<br>')}</p>`)
        .join('');
}

/** HTML editor biasa → teks biasa (gambar dibuang). */
export function richToPlain(html: string | null | undefined): string {
    if (!html) {
        return '';
    }
    const root = sanitizeToElement(html, []);
    root.querySelectorAll('br').forEach((br) => br.replaceWith('\n'));
    root.querySelectorAll('li').forEach((li) => li.prepend('- '));
    root.querySelectorAll('p, li, blockquote').forEach((el) =>
        el.append('\n\n'),
    );

    return (root.textContent ?? '').replace(/\n{3,}/g, '\n\n').trim();
}

export function richHasImage(html: string | null | undefined): boolean {
    return !!html && /<img\b/i.test(html);
}
