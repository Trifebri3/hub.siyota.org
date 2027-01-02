<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Award,
    CheckCircle2,
    ChevronRight,
    Compass,
    Gift,
    Home,
    Lightbulb,
    LogIn,
    LogOut,
    Map as MapIcon,
    MessageCircle,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Sprout,
    Ticket,
    Trophy,
    User,
    X,
    Zap,
} from 'lucide-vue-next';

const props = defineProps({
    showRail: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));
const currentUrl = computed(() => page.url.split('?')[0]);

const isAdmin = computed(() =>
    Boolean(user.value?.is_admin) ||
    (user.value && ['admin', 'super_admin', 'staff', 'executive_director'].includes(String(user.value.role).toLowerCase()))
);

const isAdminView = computed(() => currentUrl.value.startsWith('/admin'));

const xpValue = computed(() => Number(page.props.hubStats?.xp ?? 0));
const formattedXp = computed(() => `${new Intl.NumberFormat('id-ID').format(xpValue.value)} XP`);

const primaryNav = [
    { label: 'Beranda', href: '/', icon: Home, match: (u) => u === '/' },
    { label: 'Jelajah', href: '/kegiatan', icon: Compass, match: (u) => u.startsWith('/kegiatan') || u.startsWith('/jelajah') },
    { label: 'Aktivitas saya', href: '/aktivitas', icon: Ticket, match: (u) => u.startsWith('/aktivitas') || u.startsWith('/tiket-saya') || u.startsWith('/kredensial') || u.startsWith('/challenge') || u.startsWith('/misi') },
    { label: 'Adopsi Pohon', href: '/adopsi-pohon', icon: Sprout, match: (u) => u.startsWith('/adopsi-pohon') },
    { label: 'Ruang', href: '/komunitas', icon: MessageCircle, match: (u) => u.startsWith('/komunitas') || u.startsWith('/ruang') || u.startsWith('/ide') || u.startsWith('/pesan') || u.startsWith('/temukan') },
    { label: 'Tulis & Publikasi', href: '/publikasi-saya', icon: Sparkles, match: (u) => u.startsWith('/publikasi-saya') },
    { label: 'Siaga', href: '/siaga', icon: ShieldCheck, match: (u) => u.startsWith('/siaga') },
    { label: 'Profil & portofolio', href: '/profil', icon: User, match: (u) => u.startsWith('/profil') || u.startsWith('/saya') || u.startsWith('/rewards') || u.startsWith('/bergabung') },
];

const quickLinks = [
    { label: 'Tulis berita & artikel', href: '/publikasi-saya', icon: Sparkles },
    { label: 'Challenge & lomba', href: '/challenge', icon: Trophy },
    { label: 'Tiket & check-in', href: '/tiket-saya', icon: Ticket },
    { label: 'Piagam & bukti', href: '/kredensial', icon: Award },
    { label: 'Adopsi pohon BioTag', href: '/adopsi-pohon', icon: Sprout },
    { label: 'Poin & reward', href: '/rewards', icon: Gift },
];

const searchOpen = ref(false);
const searchQuery = ref('');
const reduceMotion = ref(false);

const searchableScreens = [
    { title: 'Beranda & Ringkasan', sub: 'Dashboard utama anggota YOTA', href: '/' },
    { title: 'Jelajah Kegiatan & Peluang', sub: 'Volunteer, seminar, lomba, dan belajar', href: '/kegiatan' },
    { title: 'Misi & Challenge Arena', sub: 'Selesaikan misi harian dan kumpulkan XP', href: '/misi' },
    { title: 'Ruang Karya & Gagasan', sub: 'Portofolio inisiatif dan karya komunitas', href: '/ruang-karya' },
    { title: 'Tulis Berita & Artikel', sub: 'Kirim liputan kegiatan/project & artikel opini ke OMC', href: '/publikasi-saya' },
    { title: 'Ruang Komunitas & Forum', sub: 'Diskusi, kolaborasi, dan proyek', href: '/komunitas' },
    { title: 'Pesan & Undangan', sub: 'Percakapan dan pembaruan kolaborasi', href: '/pesan' },
    { title: 'Temukan Kawan', sub: 'Cari kolaborator berdasarkan minat', href: '/temukan' },
    { title: 'Adopsi Pohon & Piagam BioTag', sub: 'Adopsi pohon langsung dari HUB dan pantau piagam konservasi', href: '/adopsi-pohon' },
    { title: 'Profil & Paspor Digital', sub: 'XP, level, karya, dan identitas CORE', href: '/profil' },
    { title: 'Siaga World', sub: 'Check-in harian, tas siaga, P3K, rencana rumah', href: '/siaga' },
    { title: 'Admin Studio', sub: 'Kelola banner promosi dan misi Siaga', href: '/admin/studio' },
];

const filteredScreens = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return searchableScreens;
    return searchableScreens.filter((s) => `${s.title} ${s.sub}`.toLowerCase().includes(q));
});

const toggleMotion = () => {
    reduceMotion.value = !reduceMotion.value;
    document.body.classList.toggle('reduce-motion', reduceMotion.value);
};

const demoSignIn = () => router.post('/auth/demo-login');
const signOut = () => router.post('/auth/logout');
</script>

<template>
    <!-- PUBLIC / GUEST SHELL (V6 Professional) -->
    <div v-if="!user" class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col font-sans antialiased">
        <header class="sticky top-0 z-30 h-[68px] bg-white border-b border-[#D8E0DD] px-4 sm:px-7 flex items-center justify-between gap-4">
            <Link href="/" class="flex items-center gap-2.5 shrink-0">
                <img src="/images/yota-hub-logo.png" alt="YOTA Hub" class="h-8 w-auto object-contain" />
            </Link>

            <nav class="hidden md:flex items-center gap-6 text-[13px] font-semibold text-[#566763]">
                <Link href="/" :class="currentUrl === '/' ? 'text-[#163A35] font-bold' : 'hover:text-[#163A35] transition'">Beranda</Link>
                <Link href="/kegiatan" :class="currentUrl.startsWith('/kegiatan') ? 'text-[#163A35] font-bold' : 'hover:text-[#163A35] transition'">Jelajah</Link>
                <Link href="/komunitas" :class="currentUrl.startsWith('/komunitas') ? 'text-[#163A35] font-bold' : 'hover:text-[#163A35] transition'">Ruang</Link>
                <Link href="/siaga" :class="currentUrl.startsWith('/siaga') ? 'text-[#163A35] font-bold' : 'hover:text-[#163A35] transition'">Siaga</Link>
                <a href="https://edu.siyota.or.id" class="hover:text-[#163A35] transition">EDU</a>
                <a href="https://siyota.or.id" class="hover:text-[#163A35] transition">siyota.or.id</a>
            </nav>

            <div class="flex items-center gap-2">
                <button
                    v-if="demoAuthEnabled"
                    @click="demoSignIn"
                    class="hidden sm:inline-flex px-3 py-2 rounded-[8px] border border-[#D8E0DD] text-[#163A35] text-xs font-semibold hover:bg-[#F3F5F4] transition"
                >
                    Demo Lokal
                </button>
                <a
                    href="/login"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] bg-[#163A35] text-white text-xs font-semibold hover:bg-[#17644E] transition"
                >
                    <LogIn class="w-4 h-4" />
                    <span>Masuk YOTA ID</span>
                </a>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-7 max-w-[1600px] w-full mx-auto">
            <div v-if="page.props.flash?.success" class="mb-5 rounded-[10px] bg-white border border-[#17644E]/40 px-4 py-3 text-xs font-semibold text-[#163A35]">
                {{ page.props.flash.success }}
            </div>
            <div v-if="page.props.flash?.error" class="mb-5 rounded-[10px] bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800">
                {{ page.props.flash.error }}
            </div>
            <slot />
        </main>

        <footer class="border-t border-[#D8E0DD] bg-white mt-10">
            <div class="max-w-[1600px] mx-auto px-4 sm:px-7 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#566763]">
                <p>Yayasan Yota Wujudkan Asa — YOTA HUB Impact Platform</p>
                <div class="flex items-center gap-4">
                    <a href="https://siyota.or.id" class="hover:text-[#17644E]">siyota.or.id</a>
                    <a href="https://edu.siyota.or.id" class="hover:text-[#17644E]">edu.siyota.or.id</a>
                    <a href="https://os.siyota.or.id" class="hover:text-[#17644E]">os.siyota.or.id</a>
                </div>
            </div>
        </footer>
    </div>

    <!-- AUTHENTICATED MEMBER WORKSPACE (V6 Professional Exact Shell) -->
    <div v-else class="min-h-screen bg-[#F3F5F4] text-[#182B2A] font-sans antialiased pb-24 md:pb-0">
        <!-- Impersonation Banner -->
        <div
            v-if="page.props.impersonation?.active"
            class="bg-amber-500 text-slate-950 px-4 py-2 text-xs font-semibold flex flex-wrap items-center justify-between gap-2"
        >
            <span>
                Mode Impersonate aktif: Anda melihat YOTA HUB sebagai <strong>{{ page.props.impersonation.target_name }}</strong> ({{ page.props.impersonation.target_email }}).
            </span>
            <button
                type="button"
                @click="router.post('/admin/impersonate/stop')"
                class="rounded-lg bg-slate-950 px-3 py-1 text-[11px] font-bold text-white hover:bg-slate-800 transition"
            >
                Kembali ke Super Admin
            </button>
        </div>
        <!-- Admin Quick Bar (khusus Admin/Super Admin saat di Mode User) -->
        <div
            v-if="isAdmin && !page.props.impersonation?.active"
            class="bg-[#0f4734] text-white border-b border-emerald-900/30 px-3.5 md:px-7 py-2 flex items-center gap-2 text-[11px] overflow-x-auto whitespace-nowrap"
        >
            <div class="flex items-center gap-1.5 font-semibold text-emerald-100 shrink-0">
                <ShieldCheck class="w-3.5 h-3.5 text-emerald-300 shrink-0" />
                <span class="hidden sm:inline">Pintasan Admin:</span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <Link
                    v-if="user?.is_super_admin"
                    href="/admin/m/banners?create=1"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    + Banner
                </Link>
                <Link
                    href="/admin/m/events?create=1"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    + Kegiatan
                </Link>
                <Link
                    href="/admin/m/missions?create=1"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    + Misi
                </Link>
                <Link
                    href="/admin/m/attendance"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    Scan QR
                </Link>
                <Link
                    href="/admin/approvals"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    Seleksi
                </Link>
                <Link
                    v-if="user?.is_super_admin"
                    href="/admin/directory"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-semibold transition shrink-0"
                >
                    Users
                </Link>
                <Link
                    :href="user?.is_super_admin ? '/super-admin' : '/admin'"
                    class="px-2.5 py-1 rounded-lg bg-white text-[#0f4734] hover:bg-emerald-50 font-bold transition shrink-0"
                >
                    Dashboard Admin
                </Link>
            </div>
        </div>
        <!-- Topbar (68px white bar) -->
        <header class="sticky top-0 z-30 h-[60px] md:h-[68px] bg-white border-b border-[#D8E0DD] px-3 sm:px-4 md:px-7 flex items-center justify-between gap-2">
            <Link href="/" class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <img src="/images/yota-hub-logo.png" alt="YOTA Hub" class="h-7 sm:h-8 w-auto object-contain" />
            </Link>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <Link
                    href="/profil"
                    title="Total XP & Perjalanan"
                    class="inline-flex items-center gap-1 px-2 sm:px-3 py-1.5 sm:py-2 rounded-[8px] bg-[#EEF2F0] border border-[#D8E0DD] hover:border-[#17644E] text-[#163A35] text-[11px] sm:text-[13px] font-bold transition whitespace-nowrap shrink-0"
                >
                    <Zap class="w-3.5 h-3.5 text-[#17644E] shrink-0" />
                    <span>{{ formattedXp }}</span>
                </Link>

                <button
                    type="button"
                    @click="searchOpen = true"
                    aria-label="Cari layar dan kegiatan"
                    title="Cari layar dan kegiatan"
                    class="w-8 h-8 md:w-[38px] md:h-[38px] rounded-[8px] bg-white border border-[#D8E0DD] hover:border-[#17644E] grid place-items-center text-[#203B35] transition"
                >
                    <Search class="w-4 h-4" />
                </button>

                <Link
                    href="/pesan"
                    aria-label="Pesan dan notifikasi"
                    title="Pesan & notifikasi"
                    class="relative w-8 h-8 md:w-[38px] md:h-[38px] rounded-[8px] bg-white border border-[#D8E0DD] hover:border-[#17644E] grid place-items-center text-[#203B35] transition"
                >
                    <MessageCircle class="w-4 h-4" />
                    <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-[#A17B3D] ring-2 ring-white" />
                </Link>

                <button
                    type="button"
                    @click="toggleMotion"
                    :aria-pressed="reduceMotion"
                    aria-label="Aktifkan atau kurangi animasi"
                    title="Aktifkan atau kurangi animasi"
                    class="w-8 h-8 md:w-[38px] md:h-[38px] rounded-[8px] bg-white border border-[#D8E0DD] hover:border-[#17644E] grid place-items-center text-[#203B35] transition"
                >
                    <Sparkles class="w-4 h-4" />
                </button>

                <Link
                    href="/profil"
                    aria-label="Profil pengguna"
                    title="Profil pengguna"
                    class="hidden sm:grid w-[38px] h-[38px] rounded-full bg-[#E8EFEC] border border-[#D5E0DB] hover:border-[#17644E] place-items-center text-[#163A35] transition"
                >
                    <User class="w-4 h-4" />
                </Link>

                <Link
                    v-if="isAdmin"
                    :href="isAdminView ? '/' : (user?.is_super_admin ? '/super-admin' : '/admin')"
                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-[8px] bg-[#163A35] hover:bg-[#17644E] text-white text-xs font-semibold transition shrink-0"
                >
                    <SlidersHorizontal class="w-3.5 h-3.5" />
                    <span>{{ isAdminView ? 'Mode Sobat' : 'Mode Admin' }}</span>
                </Link>

                <button
                    type="button"
                    @click="signOut"
                    aria-label="Keluar dari akun"
                    title="Keluar"
                    class="w-8 h-8 md:w-[38px] md:h-[38px] rounded-[8px] border border-[#D8E0DD] hover:border-rose-300 hover:bg-rose-50 text-[#42584E] hover:text-rose-700 grid place-items-center transition shrink-0"
                >
                    <LogOut class="w-4 h-4" />
                </button>
            </div>
        </header>

        <!-- 3-Column V6 Layout -->
        <div
            class="max-w-[1600px] mx-auto px-3 md:px-[26px] py-4 md:py-6 md:grid md:gap-6 items-start"
            :class="showRail && !isAdminView
                ? 'md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[226px_minmax(0,1fr)_284px]'
                : 'md:grid-cols-[226px_minmax(0,1fr)]'"
        >
            <!-- Left Floating Dark Forest Sidebar (V7 #153C34) -->
            <aside class="hidden md:block sticky top-[91px] bg-[#153C34] border border-[#153C34] text-white p-4 rounded-[14px] select-none">
                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#A5C4B8] px-2.5 mb-2">
                    Ruang Anggota
                </p>
                <nav class="space-y-1" aria-label="Navigasi utama">
                    <Link
                        v-for="item in primaryNav"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 px-3 py-2.5 rounded-[8px] text-[13px] font-semibold transition min-h-[42px]"
                        :class="item.match(currentUrl) && !isAdminView
                            ? 'bg-[#176C52] text-white'
                            : 'text-[#E3EEE7] hover:bg-[#176C52]/60 hover:text-white'"
                    >
                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#A5C4B8] px-2.5 mt-5 mb-2">
                    Akses cepat
                </p>
                <div class="space-y-1">
                    <Link
                        v-for="q in quickLinks"
                        :key="q.label"
                        :href="q.href"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[13px] font-semibold transition min-h-[40px]"
                        :class="currentUrl.startsWith(q.href) && !isAdminView
                            ? 'bg-[#176C52] text-white'
                            : 'text-[#DCE7E3] hover:bg-[#285346] hover:text-white'"
                    >
                        <component :is="q.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ q.label }}</span>
                    </Link>
                    <Link
                        v-if="isAdmin"
                        href="/admin/studio"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-[13px] font-semibold transition min-h-[42px]"
                        :class="isAdminView
                            ? 'bg-[#285346] text-white shadow-[inset_3px_0_0_#C6A36A]'
                            : 'text-[#E7D3A8] hover:bg-[#285346]'"
                    >
                        <SlidersHorizontal class="w-4 h-4 shrink-0" />
                        <span>Admin Studio</span>
                    </Link>
                </div>

                <!-- Sidebox: Punya gagasan? -->
                <div class="mt-4 border border-[#48675D] bg-[#20483F] rounded-[9px] p-3.5">
                    <h3 class="text-[14px] font-bold text-white flex items-center gap-1.5">
                        <Lightbulb class="w-4 h-4 text-[#C6A36A]" />
                        <span>Punya gagasan?</span>
                    </h3>
                    <p class="text-xs text-[#CCDBD5] mt-1.5 mb-3">Mulai proyek bareng Sobat YOTA.</p>
                    <Link
                        href="/komunitas"
                        class="block w-full text-center py-2 rounded-[7px] border border-[#729088] text-white text-xs font-semibold hover:bg-white/10 transition"
                    >
                        Buat proyek
                    </Link>
                </div>

                <!-- User Footer + Sign Out -->
                <div class="mt-3 pt-3 border-t border-white/10 flex items-center justify-between gap-2 px-1">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-white truncate">{{ user.full_name }}</p>
                        <p class="text-[10px] font-mono text-[#B2C5BD]">{{ user.yota_id }}</p>
                    </div>
                    <button
                        type="button"
                        @click="signOut"
                        title="Keluar"
                        class="p-1.5 rounded-[7px] text-[#DCE7E3] hover:bg-white/10 hover:text-white transition"
                    >
                        <LogOut class="w-3.5 h-3.5" />
                    </button>
                </div>
            </aside>

            <!-- Center Main Content -->
            <main class="min-w-0">
                <div v-if="page.props.flash?.success" class="mb-4 rounded-[10px] bg-white border border-[#17644E]/40 px-4 py-3 text-xs font-semibold text-[#163A35]">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="mb-4 rounded-[10px] bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800">
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>

            <!-- Right Rail (284px sticky on lg+) -->
            <aside v-if="showRail && !isAdminView" class="hidden lg:grid gap-4 sticky top-[91px] min-w-0">
                <slot name="rail">
                    <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-[18px] shadow-[0_2px_8px_rgba(16,43,37,0.06)] space-y-3.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-[15px] font-bold text-[#182B2A]">Petualanganmu</h3>
                            <span class="px-2.5 py-1 rounded-[5px] bg-[#E8EFEC] text-[#214B3D] text-[11px] font-semibold">
                                LEVEL 01
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-[52px] h-[52px] rounded-[9px] bg-[#E8EFEC] border border-[#D7E0DC] text-[#17644E] grid place-items-center shrink-0">
                                <Award class="w-6 h-6" />
                            </span>
                            <div>
                                <p class="text-sm font-bold text-[#182B2A]">Explorer</p>
                                <p class="text-xs text-[#566763]">Green Explorer</p>
                            </div>
                        </div>
                        <div class="w-full h-2 rounded-[4px] bg-[#E2E8E5] overflow-hidden">
                            <div class="h-full bg-[#17644E] rounded-[4px]" style="width: 45%" />
                        </div>
                        <div class="flex items-center justify-between text-xs font-bold text-[#182B2A]">
                            <span>{{ formattedXp }}</span>
                            <span class="text-[#566763]">2.500 XP</span>
                        </div>
                        <Link
                            href="/peta-petualangan"
                            class="block w-full text-center py-2.5 rounded-[8px] border border-[#CCD7D2] text-[#214B3D] text-xs font-semibold hover:bg-[#F1F5F3] transition"
                        >
                            Lihat peta petualangan
                        </Link>
                    </div>

                    <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-[18px] shadow-[0_2px_8px_rgba(16,43,37,0.06)] space-y-3">
                        <h3 class="text-[15px] font-bold text-[#182B2A]">Misi pilihan minggu ini</h3>
                        <div class="space-y-2.5 text-[13px] text-[#182B2A]">
                            <div class="flex items-center gap-2.5">
                                <CheckCircle2 class="w-4 h-4 text-[#28624F] shrink-0" />
                                <span>Kenali minatmu</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <Sprout class="w-4 h-4 text-[#28624F] shrink-0" />
                                <span>Ikuti 1 aksi lingkungan</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <Lightbulb class="w-4 h-4 text-[#28624F] shrink-0" />
                                <span>Bagikan satu gagasan</span>
                            </div>
                        </div>
                        <Link
                            href="/siaga"
                            class="block w-full text-center py-2.5 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition"
                        >
                            Lihat misi
                        </Link>
                    </div>

                    <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-[18px] shadow-[0_2px_8px_rgba(16,43,37,0.06)]">
                        <h3 class="text-[15px] font-bold text-[#182B2A] mb-1">Agenda &amp; pesan</h3>
                        <div class="divide-y divide-[#E2E7E4]">
                            <Link href="/tiket-saya" class="py-3 flex items-center justify-between text-xs font-semibold text-[#182B2A] hover:text-[#17644E]">
                                <span class="flex items-center gap-2.5"><Ticket class="w-4 h-4 text-[#28624F]" /> Tiket aktif</span>
                                <ChevronRight class="w-4 h-4 text-slate-400" />
                            </Link>
                            <Link href="/pesan" class="py-3 flex items-center justify-between text-xs font-semibold text-[#182B2A] hover:text-[#17644E]">
                                <span class="flex items-center gap-2.5"><MessageCircle class="w-4 h-4 text-[#28624F]" /> Pesan &amp; undangan</span>
                                <ChevronRight class="w-4 h-4 text-slate-400" />
                            </Link>
                            <Link href="/profil" class="py-3 flex items-center justify-between text-xs font-semibold text-[#182B2A] hover:text-[#17644E]">
                                <span class="flex items-center gap-2.5"><Gift class="w-4 h-4 text-[#28624F]" /> Koleksi reward</span>
                                <ChevronRight class="w-4 h-4 text-slate-400" />
                            </Link>
                        </div>
                    </div>
                </slot>
            </aside>
        </div>

        <!-- Mobile Bottom Navigation (5 Menu Utama V6) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#D4DED8] shadow-[0_-3px_12px_rgba(32,59,48,0.06)] grid grid-cols-5 px-1.5 py-1.5" aria-label="Navigasi mobile">
            <Link
                v-for="item in primaryNav"
                :key="item.href"
                :href="item.href"
                class="flex flex-col items-center justify-center gap-1 py-1.5 rounded-[6px] text-[10px] font-semibold transition"
                :class="item.match(currentUrl) ? 'text-[#17644E] bg-[#E8EFEC] font-bold' : 'text-[#566B60]'"
            >
                <component :is="item.icon" class="w-4 h-4" />
                <span class="truncate">{{ item.label }}</span>
            </Link>
        </nav>

        <!-- Quick Search Modal ("Jelajahi YOTA") -->
        <div v-if="searchOpen" class="fixed inset-0 z-50 bg-[#17332b]/40 backdrop-blur-[3px] grid place-items-center p-4" @click.self="searchOpen = false">
            <div class="bg-white border border-[#D8E0DD] rounded-[12px] w-full max-w-[540px] max-h-[85vh] overflow-auto p-5 shadow-lg space-y-3.5" role="dialog" aria-modal="true">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#182B2A]">Jelajahi YOTA</h2>
                    <button type="button" @click="searchOpen = false" class="w-9 h-9 rounded-[8px] border border-[#D8E0DD] grid place-items-center text-[#182B2A]" aria-label="Tutup">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-[8px] border border-[#CCD5D1] bg-[#FAFBFA]">
                    <Search class="w-4 h-4 text-[#536A60] shrink-0" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari fitur, kegiatan, atau halaman..."
                        class="w-full bg-transparent text-sm text-[#182B2A] outline-none"
                        autofocus
                    />
                </div>
                <div class="grid gap-2 max-h-[50vh] overflow-auto">
                    <Link
                        v-for="item in filteredScreens"
                        :key="item.href + item.title"
                        :href="item.href"
                        @click="searchOpen = false"
                        class="px-3.5 py-3 rounded-[9px] border border-[#E8EFEC] bg-[#F6F8F7] hover:border-[#17644E] transition block"
                    >
                        <p class="text-xs font-bold text-[#182B2A]">{{ item.title }}</p>
                        <p class="text-[11px] text-[#566763] mt-0.5">{{ item.sub }}</p>
                    </Link>
                    <p v-if="!filteredScreens.length" class="text-xs text-[#566763] py-4 text-center">Belum ada hasil yang cocok.</p>
                </div>
            </div>
        </div>
    </div>
</template>
