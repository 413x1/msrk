// Formats from UI_UX_GUIDELINES: "9 Des 2026", "13:19 WIB", "Rp150.000", "90 menit".
const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];
const TZ = 'Asia/Jakarta';

function parts(value: string | Date) {
    const d = typeof value === 'string' ? new Date(value) : value;
    const f = new Intl.DateTimeFormat('en-GB', {
        timeZone: TZ,
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).formatToParts(d);
    const get = (t: string) => f.find((p) => p.type === t)?.value ?? '';

    return {
        day: Number(get('day')),
        month: Number(get('month')),
        year: get('year'),
        hour: get('hour'),
        minute: get('minute'),
    };
}

export function formatDate(value?: string | null): string {
    if (!value) {
        return '-';
    }
    const p = parts(value);

    return `${p.day} ${MONTHS[p.month - 1]} ${p.year}`;
}

export function formatDateTime(value?: string | null): string {
    if (!value) {
        return '-';
    }
    const p = parts(value);

    return `${p.day} ${MONTHS[p.month - 1]} ${p.year}, ${p.hour}:${p.minute} WIB`;
}

export function formatRupiah(amount?: number | null): string {
    if (amount === null || amount === undefined) {
        return '-';
    }

    return 'Rp' + amount.toLocaleString('id-ID');
}

export function formatScore(score?: number | null): string {
    if (score === null || score === undefined) {
        return '-';
    }

    return Number(score).toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

export function formatDuration(minutes?: number | null): string {
    return minutes ? `${minutes} menit` : '-';
}

/** mm:ss or h:mm:ss for countdowns. */
export function formatCountdown(totalSeconds: number): string {
    const s = Math.max(0, Math.floor(totalSeconds));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    const pad = (n: number) => String(n).padStart(2, '0');

    return h > 0 ? `${h}:${pad(m)}:${pad(sec)}` : `${pad(m)}:${pad(sec)}`;
}
