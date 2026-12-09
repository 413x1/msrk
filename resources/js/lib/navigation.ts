import {
    BadgeCheck,
    Bell,
    BookOpen,
    ChartColumn,
    ClipboardCheck,
    ClipboardList,
    FileQuestion,
    GraduationCap,
    House,
    LayoutDashboard,
    ListChecks,
    MessagesSquare,
    Package,
    Receipt,
    ScrollText,
    Settings,
    ShieldCheck,
    Store,
    Users,
} from '@lucide/vue';
import type { NavItem } from '@/types';

// UI_UX_GUIDELINES: navigasi per role.
export const studentNav: NavItem[] = [
    { title: 'Beranda', href: '/dashboard', icon: House },
    { title: 'Kursus Saya', href: '/kursus', icon: BookOpen },
    { title: 'Test', href: '/test', icon: ClipboardList },
    { title: 'Pesanan', href: '/pesanan', icon: Receipt },
    { title: 'Notifikasi', href: '/notifikasi', icon: Bell },
    { title: 'Katalog', href: '/', icon: Store },
];

export const teacherNav: NavItem[] = [
    { title: 'Konten', href: '/guru/kursus', icon: GraduationCap },
    { title: 'Bank Soal', href: '/guru/soal', icon: FileQuestion },
    { title: 'Test Set', href: '/guru/test-set', icon: ListChecks },
    { title: 'Produk', href: '/guru/produk', icon: Package },
    { title: 'Diskusi', href: '/guru/diskusi', icon: MessagesSquare },
    { title: 'Nilai Peserta', href: '/guru/nilai', icon: BadgeCheck },
];

export const adminNav: NavItem[] = [
    { title: 'Dashboard Tugas', href: '/admin', icon: LayoutDashboard },
    { title: 'Pengguna', href: '/admin/pengguna', icon: Users },
    { title: 'Kursus', href: '/admin/kursus', icon: BookOpen },
    { title: 'Persetujuan', href: '/admin/persetujuan', icon: ClipboardCheck },
    { title: 'Pesanan', href: '/admin/pesanan', icon: Receipt },
    {
        title: 'Pengajuan Guru',
        href: '/admin/pengajuan-guru',
        icon: ShieldCheck,
    },
    { title: 'Laporan', href: '/admin/laporan/penjualan', icon: ChartColumn },
    { title: 'Log Aktivitas', href: '/admin/log-aktivitas', icon: ScrollText },
    { title: 'Pengaturan', href: '/admin/pengaturan', icon: Settings },
];
