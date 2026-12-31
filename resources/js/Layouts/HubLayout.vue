<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Compass,
    Home,
    LogIn,
    LogOut,
    MessageCircle,
    MessageSquare,
    Search,
    ShieldAlert,
    SlidersHorizontal,
    Sparkles,
    User,
    Users,
    Zap,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));
const currentUrl = computed(() => page.url.split('?')[0]);
const formattedXp = computed(() => {
    const raw = Number(page.props.hubStats?.xp ?? 0);
    return new Intl.NumberFormat('id-ID').format(raw) + ' XP';
});

const isAdmin = computed(() =>
    user.value && ['admin', 'super_admin', 'staff', 'executive_director'].includes(String(user.value.role).toLowerCase())
);

// 5 Menu Utama V6 Professional (Desktop & Mobile Bottom Nav)
const primaryNav = [
    { label: 'Beranda', href: '/', icon: Home, match: (u) => u === '/' },
    { label: 'Jelajah', href: '/kegiatan', icon: Compass, match: (u) => u.startsWith('/kegiatan') || u.startsWith('/jelajah') },
    { label: 'Ruang', href: '/komunitas', icon: Users, match: (u) => u.startsWith('/komunitas') || u.startsWith('/ruang') || u.startsWith('/pesan') || u.startsWith('/temukan') },
    { label: 'Saya', href: '/profil', icon: User, match: (u) => u.startsWith('/profil') || u.startsWith('/saya') || u.startsWith('/bergabung') },
    { label: 'Siaga', href: '/siaga', icon: ShieldAlert, match: (u) => u.startsWith('/siaga') },
];

const demoSignIn = () => router.post('/auth/demo-login');
const signOut = () => router.post('/auth/logout');
</script>

<template>
    <!-- PUBLIC / GUEST SHELL (V6 Professional) -->
    <div v-if="!user" class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col font-sans antialiased">
        <header class="sticky top-0 z-30 bg-[#163A35] text-white border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-3 shrink-0">
                    <img src="/logo.png" alt="Yota Adiwidya Center" class="h-8 w-auto object-contain brightness-0 invert" />
                    <span class="h-6 w-px bg-white/20" />
                    <div>
                        <p class="font-bold tracking-wide text-sm leading-none text-white">YOTA HUB</p>
                        <p class="text-[10px] text-[#D8E0DD] mt-0.5">Community &amp; Impact Platform</p>
                    </div>
                </Link>

                <nav class="hidden md:flex items-center gap-6 text-xs font-semibold text-[#D8E0DD]">
                    <Link href="/" :class="currentUrl === '/' ? 'text-white' : 'hover:text-white transition'">Beranda</Link>
                    <Link href="/kegiatan" :class="currentUrl.startsWith('/kegiatan') ? 'text-white' : 'hover:text-white transition'">Jelajah</Link>
                    <Link href="/komunitas" :class="currentUrl.startsWith('/komunitas') ? 'text-white' : 'hover:text-white transition'">Ruang</Link>
                    <Link href="/siaga" :class="currentUrl.startsWith('/siaga') ? 'text-white' : 'hover:text-white transition'">Siaga</Link>
                    <a href="https://edu.siyota.or.id" class="hover:text-white transition">EDU</a>
                    <a href="https://siyota.or.id" class="hover:text-white transition">siyota.or.id</a>
                </nav>

                <div class="flex items-center gap-2">
                    <button
                        v-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="hidden sm:inline-flex px-3 py-2 rounded-[10px] border border-white/20 text-[#D8E0DD] text-xs font-semibold hover:bg-white/10 transition"
                    >
                        Demo Lokal
                    </button>
                    <a
                        href="/auth/login"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-[10px] bg-white text-[#163A35] text-xs font-bold hover:bg-[#F3F5F4] transition"
                    >
                        <LogIn class="w-4 h-4" />
                        <span>Masuk YOTA ID</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 sm:py-8 max-w-7xl w-full mx-auto">
            <div v-if="page.props.flash?.success" class="mb-5 rounded-[10px] bg-white border border-[#17644E]/30 px-4 py-3 text-xs font-semibold text-[#163A35]">
                {{ page.props.flash.success }}
            </div>
            <div v-if="page.props.flash?.error" class="mb-5 rounded-[10px] bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800">
                {{ page.props.flash.error }}
            </div>
            <slot />
        </main>

        <footer class="border-t border-[#D8E0DD] bg-white mt-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <p>Yayasan Yota Wujudkan Asa — YOTA HUB Impact Platform</p>
                <div class="flex items-center gap-4">
                    <a href="https://siyota.or.id" class="hover:text-[#17644E]">siyota.or.id</a>
                    <a href="https://edu.siyota.or.id" class="hover:text-[#17644E]">edu.siyota.or.id</a>
                    <a href="https://os.siyota.or.id" class="hover:text-[#17644E]">os.siyota.or.id</a>
                </div>
            </div>
        </footer>
    </div>

    <!-- AUTHENTICATED MEMBER WORKSPACE (V6 Professional: Forest #163A35 Sidebar + 5 Bottom Nav) -->
    <div v-else class="min-h-screen bg-[#F3F5F4] text-[#182B2A] pb-20 md:pb-0 md:flex font-sans antialiased">
        <aside class="hidden md:flex md:w-[248px] md:flex-col md:fixed md:inset-y-0 bg-[#163A35] text-white border-r border-black/10 select-none">
            <div class="px-5 pt-6 pb-5 flex items-center gap-3 border-b border-white/10">
                <img src="/logo.png" alt="Yota Adiwidya Center" class="h-8 w-auto max-w-[100px] object-contain brightness-0 invert shrink-0" />
                <div class="h-6 w-px bg-white/20 shrink-0" />
                <div class="min-w-0">
                    <p class="font-bold tracking-wide text-sm leading-none text-white">YOTA HUB</p>
                    <p class="text-[10px] text-[#B38B45] font-semibold mt-0.5 truncate">Impact Workspace</p>
                </div>
            </div>

            <nav class="flex-1 px-3.5 py-4 space-y-1">
                <Link
                    v-for="item in primaryNav"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-[10px] text-xs font-semibold transition"
                    :class="item.match(currentUrl)
                        ? 'bg-[#17644E] text-white border border-white/10'
                        : 'text-[#D8E0DD] hover:bg-white/10 hover:text-white'"
                >
                    <component :is="item.icon" class="w-4 h-4" />
                    <span>{{ item.label }}</span>
                </Link>

                <div class="pt-4 mt-4 border-t border-white/10 space-y-1">
                    <p class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-white/45">Ruang Kolaborasi</p>
                    <Link
                        href="/pesan"
                        class="flex items-center gap-3 px-3.5 py-2 rounded-[10px] text-xs font-medium transition"
                        :class="currentUrl.startsWith('/pesan') ? 'bg-[#17644E] text-white' : 'text-[#D8E0DD] hover:bg-white/10'"
                    >
                        <MessageSquare class="w-4 h-4" />
                        <span>Pesan &amp; Forum</span>
                    </Link>
                    <Link
                        href="/temukan"
                        class="flex items-center gap-3 px-3.5 py-2 rounded-[10px] text-xs font-medium transition"
                        :class="currentUrl.startsWith('/temukan') ? 'bg-[#17644E] text-white' : 'text-[#D8E0DD] hover:bg-white/10'"
                    >
                        <Compass class="w-4 h-4" />
                        <span>Temukan Kawan</span>
                    </Link>
                    <Link
                        v-if="isAdmin"
                        href="/admin/studio"
                        class="flex items-center gap-3 px-3.5 py-2 rounded-[10px] text-xs font-semibold transition"
                        :class="currentUrl.startsWith('/admin/studio') ? 'bg-[#B38B45] text-[#163A35]' : 'text-[#E7D3A8] hover:bg-white/10'"
                    >
                        <SlidersHorizontal class="w-4 h-4" />
                        <span>Admin Studio</span>
                    </Link>
                </div>
            </nav>

            <div class="p-4 border-t border-white/10 space-y-2.5">
                <div class="px-3 py-2.5 rounded-[10px] bg-black/20 border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#B38B45]">YOTA ID</p>
                    <p class="text-xs font-bold text-white truncate mt-0.5">{{ user.full_name }}</p>
                    <p class="text-[11px] font-mono text-[#D8E0DD]">{{ user.yota_id }}</p>
                </div>
                <button
                    @click="signOut"
                    class="w-full flex items-center justify-center gap-2 py-2 rounded-[10px] text-xs font-semibold text-[#D8E0DD] hover:bg-white/10 hover:text-white transition"
                >
                    <LogOut class="w-3.5 h-3.5" /> Keluar
                </button>
            </div>
        </aside>

        <div class="flex-1 md:pl-[248px] flex flex-col min-h-screen">
            <header class="sticky top-0 z-20 bg-white border-b border-[#D8E0DD] px-4 py-2.5 md:px-8 flex items-center justify-between">
                <div class="flex items-center gap-2 md:hidden">
                    <img src="/logo.png" alt="Yota Adiwidya Center" class="h-7 w-auto object-contain" />
                    <span class="h-4 w-px bg-[#D8E0DD]" />
                    <p class="font-bold text-xs text-[#163A35]">YOTA HUB</p>
                </div>
                <p class="hidden md:block text-xs font-medium text-slate-600">
                    Ruang Anggota YOTA · <span class="font-mono text-[#17644E]">hub.siyota.or.id</span>
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        href="/profil"
                        title="Total XP & Perjalanan"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[10px] bg-[#F3F5F4] border border-[#D8E0DD] hover:border-[#17644E] text-[#163A35] text-xs font-bold transition"
                    >
                        <Zap class="w-3.5 h-3.5 text-[#17644E]" />
                        <span>{{ formattedXp }}</span>
                    </Link>
                    <Link
                        href="/temukan"
                        aria-label="Cari Kawan & Kegiatan"
                        title="Cari Kawan & Kegiatan"
                        class="w-9 h-9 rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] flex items-center justify-center text-[#163A35] transition"
                    >
                        <Search class="w-4 h-4" />
                    </Link>
                    <Link
                        href="/pesan"
                        aria-label="Pesan & Notifikasi"
                        title="Pesan & Forum"
                        class="relative w-9 h-9 rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] flex items-center justify-center text-[#163A35] transition"
                    >
                        <MessageCircle class="w-4 h-4" />
                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#B38B45]" />
                    </Link>
                    <Link
                        href="/siaga"
                        aria-label="Misi & Cek Siaga"
                        title="Misi & Cek Siaga"
                        class="w-9 h-9 rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] flex items-center justify-center text-[#163A35] transition"
                    >
                        <Sparkles class="w-4 h-4" />
                    </Link>
                    <Link
                        href="/profil"
                        aria-label="Profil Saya"
                        title="Profil Saya"
                        class="w-9 h-9 rounded-full bg-[#E8EFEA] border border-[#D8E0DD] hover:border-[#17644E] flex items-center justify-center text-[#163A35] transition"
                    >
                        <User class="w-4 h-4" />
                    </Link>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 md:px-8 max-w-7xl w-full mx-auto">
                <div v-if="page.props.flash?.success" class="mb-5 rounded-[10px] bg-white border border-[#17644E]/40 px-4 py-3 text-xs font-semibold text-[#163A35]">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="mb-5 rounded-[10px] bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800">
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>

        <!-- Mobile Bottom Navigation (5 Menu Utama V6: Beranda, Jelajah, Ruang, Saya, Siaga) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#D8E0DD] grid grid-cols-5 px-1 py-1.5">
            <Link
                v-for="item in primaryNav"
                :key="item.href"
                :href="item.href"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-[9px] text-[10px] font-semibold transition"
                :class="item.match(currentUrl) ? 'text-[#17644E] bg-[#F3F5F4]' : 'text-slate-500'"
            >
                <component :is="item.icon" class="w-4 h-4" :stroke-width="item.match(currentUrl) ? 2.4 : 1.8" />
                <span class="truncate">{{ item.label }}</span>
            </Link>
        </nav>
    </div>
</template>
