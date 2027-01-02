<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Award,
    BookOpen,
    BriefcaseBusiness,
    CalendarDays,
    ChartNoAxesCombined,
    ChevronRight,
    ClipboardList,
    Folder,
    Gift,
    Handshake,
    History,
    KeyRound,
    LayoutDashboard,
    Lightbulb,
    Link2,
    ListChecks,
    LogOut,
    Megaphone,
    Menu,
    PanelsTopLeft,
    Puzzle,
    ScanLine,
    Settings,
    ShieldCheck,
    Trophy,
    UserRound,
    UsersRound,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    activePage: { type: String, default: 'home' },
    breadcrumb: { type: String, default: 'Ringkasan' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isSuperAdmin = computed(() => Boolean(user.value?.is_super_admin));
const mobileOpen = ref(false);

const groups = [
    {
        id: 'ops',
        name: 'Operasi HUB',
        icon: CalendarDays,
        items: [
            { id: 'events', label: 'Kegiatan & event', href: '/admin/m/events' },
            { id: 'applications', label: 'Pendaftar & seleksi', href: '/admin/m/applications' },
            { id: 'attendance', label: 'Presensi & check-in', href: '/admin/m/attendance' },
            { id: 'certificates', label: 'Credential Studio', href: '/admin/m/certificates' },
            { id: 'challenges', label: 'Challenge & lomba', href: '/admin/m/challenges' },
            { id: 'rewards', label: 'Rewards & katalog', href: '/admin/m/rewards' },
        ],
    },
    {
        id: 'community',
        name: 'Komunitas',
        icon: UsersRound,
        items: [
            { id: 'ideas', label: 'Ruang ide', href: '/admin/m/ideas' },
            { id: 'collaborations', label: 'Official collaborator', href: '/admin/m/collaborations' },
            { id: 'moderation', label: 'Forum & moderasi', href: '/admin/m/moderation' },
            { id: 'portfolio', label: 'Portofolio & karya', href: '/admin/m/portfolio' },
            { id: 'onboarding', label: 'Onboarding & icebreaker', href: '/admin/m/onboarding' },
        ],
    },
    {
        id: 'publications',
        name: 'Publikasi',
        icon: Megaphone,
        items: [
            { id: 'banners', label: 'Banner & kampanye', href: '/admin/m/banners' },
            { id: 'landing', label: 'Halaman publik & CTA', href: '/admin/m/landing' },
            { id: 'partners', label: 'Mitra & usulan program', href: '/admin/m/partners' },
            { id: 'email-center', label: 'Email Center', href: '/admin/email-center' },
        ],
    },
    {
        id: 'readiness',
        name: 'Siaga',
        icon: ShieldCheck,
        items: [
            { id: 'missions', label: 'Siaga Mission Studio', href: '/admin/m/missions' },
            { id: 'resources', label: 'Materi & panduan Siaga', href: '/admin/m/resources' },
        ],
    },
    {
        id: 'control',
        name: 'Kontrol',
        icon: Settings,
        items: [
            { id: 'approvals', label: 'Pusat persetujuan', href: '/admin/approvals' },
            { id: 'directory', label: 'Direktori pengguna', href: '/admin/directory', superOnly: true },
            { id: 'access', label: 'Akses & delegasi', href: '/admin/access', superOnly: true },
            { id: 'audit', label: 'Audit log', href: '/admin/audit' },
            { id: 'analytics', label: 'Insight & laporan', href: '/admin/analytics' },
            { id: 'integrations', label: 'Integrasi eksternal', href: '/admin/integrations', superOnly: true },
        ],
    },
];

const openGroup = ref(
    groups.find((g) => g.items.some((i) => i.id === props.activePage))?.id || 'ops'
);

const toggleGroup = (id) => {
    openGroup.value = openGroup.value === id ? '' : id;
};

const visibleItems = (group) =>
    group.items.filter((item) => !item.superOnly || isSuperAdmin.value);

const initials = computed(() => {
    const name = user.value?.full_name || 'SA';
    return name.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
});

const signOut = () => router.post('/auth/logout');
</script>

<template>
    <div class="min-h-screen bg-[#F3F5F4] text-[#192C27] grid md:grid-cols-[248px_minmax(0,1fr)]">
        <div
            v-if="mobileOpen"
            class="fixed inset-0 bg-[#102C22]/60 z-40 md:hidden"
            @click="mobileOpen = false"
        />

        <!-- Sidebar -->
        <aside
            class="fixed md:sticky top-0 left-0 z-50 h-screen w-[248px] bg-[#163A35] text-[#D9E7E0] flex flex-col overflow-y-auto p-3.5 transition-transform duration-200 md:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#3B5C52] mb-3.5">
                <Link href="/admin" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-[8px] bg-[#285747] border border-[#668A79] grid place-items-center text-white shrink-0">
                        <LayoutDashboard class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-[18px] font-extrabold text-white leading-none tracking-tight">SIYOTA</div>
                        <div class="text-[9px] tracking-[0.08em] text-[#BFD0C7] font-semibold mt-1">PUBLIC ADMIN · HUB</div>
                    </div>
                </Link>
                <button type="button" class="md:hidden p-1.5 rounded hover:bg-white/10" @click="mobileOpen = false">
                    <X class="w-4 h-4" />
                </button>
            </div>

            <div class="px-2.5 py-2.5 rounded-[8px] bg-[#21483E] border border-[#46665A] flex items-center gap-2.5 mb-3.5">
                <ShieldCheck class="w-5 h-5 text-[#C5D9CB] shrink-0" />
                <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ isSuperAdmin ? 'Super Admin' : 'Admin Program' }}</div>
                    <div class="text-[11px] text-[#C8D9CF] truncate">{{ isSuperAdmin ? 'Kontrol semua folder' : 'Folder didelegasikan' }}</div>
                </div>
            </div>

            <div class="text-[10px] tracking-[0.08em] uppercase text-[#A8BFB2] px-2 pb-1.5 font-semibold">Workspace</div>
            <nav class="space-y-0.5 flex-1" aria-label="Menu admin">
                <Link
                    :href="isSuperAdmin ? '/super-admin' : '/admin'"
                    class="flex items-center gap-2.5 px-2.5 py-2.5 rounded-[7px] text-[13px] font-semibold transition"
                    :class="activePage === 'home' ? 'bg-[#285648] text-white shadow-[inset_3px_0_0_#C1A46D]' : 'text-[#DDE9E0] hover:bg-[#275146]'"
                    @click="mobileOpen = false"
                >
                    <LayoutDashboard class="w-4 h-4 shrink-0" />
                    <span>Ringkasan</span>
                </Link>
                <Link
                    href="/admin/folders"
                    class="flex items-center gap-2.5 px-2.5 py-2.5 rounded-[7px] text-[13px] font-semibold transition"
                    :class="activePage === 'folders' ? 'bg-[#285648] text-white shadow-[inset_3px_0_0_#C1A46D]' : 'text-[#DDE9E0] hover:bg-[#275146]'"
                    @click="mobileOpen = false"
                >
                    <Folder class="w-4 h-4 shrink-0" />
                    <span>Folder program</span>
                </Link>
                <Link
                    href="/admin/guide"
                    class="flex items-center gap-2.5 px-2.5 py-2.5 rounded-[7px] text-[13px] font-semibold transition"
                    :class="activePage === 'guide' ? 'bg-[#285648] text-white shadow-[inset_3px_0_0_#C1A46D]' : 'text-[#DDE9E0] hover:bg-[#275146]'"
                    @click="mobileOpen = false"
                >
                    <BookOpen class="w-4 h-4 shrink-0" />
                    <span>Panduan Admin</span>
                </Link>

                <div v-for="g in groups" :key="g.id">
                    <button
                        v-if="visibleItems(g).length"
                        type="button"
                        @click="toggleGroup(g.id)"
                        class="w-full flex items-center gap-2.5 px-2.5 py-2.5 rounded-[7px] text-[13px] font-semibold transition text-left"
                        :class="openGroup === g.id ? 'bg-[#285648] text-white' : 'text-[#DDE9E0] hover:bg-[#275146]'"
                    >
                        <component :is="g.icon" class="w-4 h-4 shrink-0" />
                        <span class="flex-1">{{ g.name }}</span>
                        <ChevronRight class="w-3.5 h-3.5 transition-transform" :class="openGroup === g.id ? 'rotate-90' : ''" />
                    </button>
                    <div v-if="openGroup === g.id" class="pl-3.5 my-0.5 space-y-0.5">
                        <Link
                            v-for="item in visibleItems(g)"
                            :key="item.id"
                            :href="item.href"
                            @click="mobileOpen = false"
                            class="block px-3 py-1.5 rounded-[6px] text-[12px] border-l border-[#648376] transition"
                            :class="activePage === item.id ? 'bg-[#315C4E] text-white font-bold' : 'text-[#C8D9CF] hover:bg-[#285448]'"
                        >
                            {{ item.label }}
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="mt-4 pt-3 border-t border-[#3B5C52]">
                <div class="rounded-[8px] border border-[#4B6D5D] bg-[#21483E] p-2.5 text-[11px] text-[#D4E3D9] leading-relaxed">
                    <strong class="block text-white">Lingkup eksternal</strong>
                    HUB dan informasi publik. Operasi internal OS tidak tersedia di sini.
                </div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="min-w-0 flex flex-col">
            <div
                v-if="page.props.impersonation?.active"
                class="bg-amber-500 text-slate-950 px-4 py-2 text-xs font-semibold flex flex-wrap items-center justify-between gap-2"
            >
                <span>
                    Mode Impersonate aktif: Anda masuk sebagai <strong>{{ page.props.impersonation.target_name }}</strong>.
                </span>
                <button
                    type="button"
                    @click="router.post('/admin/impersonate/stop')"
                    class="rounded-lg bg-slate-950 px-3 py-1 text-[11px] font-bold text-white hover:bg-slate-800 transition"
                >
                    Kembali ke Super Admin
                </button>
            </div>
            <header class="sticky top-0 z-30 h-[64px] bg-white border-b border-[#D8E1DC] px-4 md:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" class="md:hidden p-2 rounded-[8px] border border-[#D8E1DC]" @click="mobileOpen = true" aria-label="Buka navigasi">
                        <Menu class="w-4 h-4" />
                    </button>
                    <div class="flex items-center gap-1.5 text-xs text-[#62786B] min-w-0">
                        <span>YOTA HUB</span>
                        <ChevronRight class="w-3.5 h-3.5 shrink-0" />
                        <strong class="text-[#192C27] truncate">{{ breadcrumb }}</strong>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] border border-[#CFDAD3] hover:bg-[#EDF3EF] text-[#163A35] text-xs font-semibold transition"
                    >
                        <UserRound class="w-3.5 h-3.5" />
                        <span>Mode user</span>
                    </Link>
                    <div class="hidden sm:grid w-8 h-8 rounded-full bg-[#E9F0EB] place-items-center text-[#17644E] text-[11px] font-bold">
                        {{ initials }}
                    </div>
                    <button
                        type="button"
                        @click="signOut"
                        title="Keluar"
                        class="p-2 rounded-[8px] border border-[#D8E1DC] hover:border-rose-300 hover:bg-rose-50 text-[#42584E] hover:text-rose-700 transition"
                    >
                        <LogOut class="w-4 h-4" />
                    </button>
                </div>
            </header>

            <main class="flex-1 max-w-[1650px] w-full mx-auto p-4 md:p-6 space-y-5">
                <div v-if="page.props.flash?.success" class="rounded-[9px] bg-[#E7F1E9] border border-[#17644E]/30 px-4 py-2.5 text-xs font-semibold text-[#163A35]">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="rounded-[9px] bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs font-semibold text-rose-800">
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
