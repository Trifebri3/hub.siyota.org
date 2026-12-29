<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    CalendarDays,
    ChevronRight,
    Compass,
    Home,
    Leaf,
    LogIn,
    LogOut,
    MessageCircle,
    User,
    Users,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));
const currentUrl = computed(() => page.url.split('?')[0]);

const navItems = [
    { label: 'Beranda', href: '/', icon: Home },
    { label: 'Kegiatan', href: '/kegiatan', icon: CalendarDays },
    { label: 'Komunitas', href: '/komunitas', icon: Users },
    { label: 'Temukan', href: '/temukan', icon: Compass },
    { label: 'Pesan', href: '/pesan', icon: MessageCircle },
    { label: 'Profil', href: '/profil', icon: User },
];

const isActive = (href) => (href === '/' ? currentUrl.value === '/' : currentUrl.value.startsWith(href));
const demoSignIn = () => router.post('/auth/demo-login');
const signOut = () => router.post('/auth/logout');
</script>

<template>
    <!-- PUBLIC / GUEST SHELL (No Internal Sidebar) -->
    <div v-if="!user" class="min-h-screen bg-[#F4F6F3] text-slate-900 flex flex-col font-sans">
        <header class="sticky top-0 z-30 bg-[#0D381E] text-white border-b border-white/10 shadow-sm">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-2.5 shrink-0">
                    <img
                        src="/logo.png"
                        alt="Yota Adiwidya Center"
                        class="h-8 sm:h-9 w-auto max-w-[115px] object-contain brightness-0 invert"
                    />
                    <span class="h-6 w-px bg-white/25" />
                    <div>
                        <p class="font-extrabold tracking-wider text-sm sm:text-base leading-none text-white">HUB</p>
                        <p class="text-[10px] text-emerald-200/85 mt-0.5">Community Platform</p>
                    </div>
                </Link>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-emerald-100/85">
                    <Link href="/" :class="isActive('/') ? 'text-white font-semibold' : 'hover:text-white transition'">Beranda</Link>
                    <Link href="/kegiatan" :class="isActive('/kegiatan') ? 'text-white font-semibold' : 'hover:text-white transition'">Kegiatan Terbuka</Link>
                    <Link href="/komunitas" :class="isActive('/komunitas') ? 'text-white font-semibold' : 'hover:text-white transition'">Komunitas</Link>
                    <a href="https://edu.siyota.or.id" class="hover:text-white transition">YOTA EDU</a>
                    <a href="https://siyota.or.id" class="hover:text-white transition">siyota.or.id</a>
                </nav>

                <div class="flex items-center gap-2">
                    <button
                        v-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="hidden sm:inline-flex px-3 py-2 rounded-xl border border-white/20 text-emerald-100 text-xs font-semibold hover:bg-white/10 transition"
                    >
                        Demo Lokal
                    </button>
                    <a
                        href="/auth/login"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-[#0D381E] text-xs sm:text-sm font-bold hover:bg-emerald-50 transition shadow-sm"
                    >
                        <LogIn class="w-4 h-4" />
                        <span>Masuk dengan Google</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 sm:py-8 max-w-6xl w-full mx-auto">
            <div
                v-if="page.props.flash?.success"
                class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-[#144D29] font-medium"
            >
                {{ page.props.flash.success }}
            </div>
            <div
                v-if="page.props.flash?.error"
                class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium"
            >
                {{ page.props.flash.error }}
            </div>
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white mt-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <p>© {{ new Date().getFullYear() }} Yayasan Yota Wujudkan Asa — YOTA Digital Ecosystem</p>
                <div class="flex items-center gap-4">
                    <a href="https://siyota.or.id" class="hover:text-[#144D29]">siyota.or.id</a>
                    <a href="https://edu.siyota.or.id" class="hover:text-[#144D29]">edu.siyota.or.id</a>
                    <a href="https://os.siyota.or.id" class="hover:text-[#144D29]">os.siyota.or.id</a>
                </div>
            </div>
        </footer>
    </div>

    <!-- AUTHENTICATED MEMBER WORKSPACE (With 6-Menu Deep Green Sidebar) -->
    <div v-else class="min-h-screen bg-[#F4F6F3] text-slate-900 pb-20 md:pb-0 md:flex font-sans">
        <!-- Deep Forest Green Desktop Sidebar (Consistent with YOTA EDU) -->
        <aside class="hidden md:flex md:w-[252px] md:flex-col md:fixed md:inset-y-0 bg-[#0D381E] text-white overflow-hidden select-none">
            <svg viewBox="0 0 220 260" class="pointer-events-none absolute -bottom-6 -left-6 w-52 h-60 text-[#1D5E36]/45" fill="currentColor">
                <path d="M25 250 C25 180, 60 120, 125 90 C90 140, 80 190, 85 250 Z" />
                <path d="M90 250 C100 185, 145 145, 200 135 C155 170, 140 210, 145 250 Z" />
            </svg>

            <div class="relative z-10 px-5 pt-6 pb-5 flex items-center gap-2.5 border-b border-white/10">
                <img
                    src="/logo.png"
                    alt="Yota Adiwidya Center"
                    class="h-9 w-auto max-w-[110px] object-contain brightness-0 invert shrink-0"
                />
                <div class="h-7 w-px bg-white/25 shrink-0" />
                <div class="min-w-0">
                    <p class="font-extrabold tracking-wider text-base leading-none text-white">HUB</p>
                    <p class="text-[10px] text-emerald-200/85 mt-0.5 truncate">Community Platform</p>
                </div>
            </div>

            <nav class="relative z-10 flex-1 px-3.5 space-y-1">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition"
                    :class="isActive(item.href)
                        ? 'bg-[#1D6B3B] text-white shadow-sm'
                        : 'text-emerald-100/80 hover:bg-white/10 hover:text-white'"
                >
                    <component :is="item.icon" class="w-[18px] h-[18px]" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="relative z-10 p-4 space-y-2.5">
                <a
                    href="https://edu.siyota.or.id"
                    class="block rounded-2xl bg-[#134928]/90 hover:bg-[#195C33] border border-white/10 p-3.5 transition"
                >
                    <p class="text-xs font-semibold text-white">YOTA Ecosystem</p>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <p class="text-[11px] text-emerald-200/80 leading-snug">Edu · OS · Core · RUMA</p>
                        <ChevronRight class="w-4 h-4 text-emerald-300 shrink-0" />
                    </div>
                </a>

                <div v-if="user" class="space-y-1.5">
                    <div class="px-3 py-2 rounded-xl bg-white/10">
                        <p class="text-xs font-semibold text-white truncate">{{ user.full_name }}</p>
                        <p class="text-[11px] font-mono text-emerald-200">{{ user.yota_id }}</p>
                    </div>
                    <button
                        @click="signOut"
                        class="w-full flex items-center justify-center gap-2 py-2 rounded-xl text-xs font-medium text-emerald-200/80 hover:bg-white/10 hover:text-white transition"
                    >
                        <LogOut class="w-3.5 h-3.5" /> Keluar
                    </button>
                </div>
                <div v-else class="space-y-1.5">
                    <a
                        href="/auth/login"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-white text-[#0D381E] text-xs font-semibold hover:bg-emerald-50 transition"
                    >
                        <LogIn class="w-3.5 h-3.5" /> Masuk / Daftar Google
                    </a>
                    <button
                        v-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="w-full py-1.5 rounded-xl border border-white/20 text-emerald-100 text-[11px] font-medium hover:bg-white/10"
                    >
                        Masuk Akun Demo Lokal
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 md:pl-[252px] flex flex-col min-h-screen">
            <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200/70 px-4 py-3 md:px-8 flex items-center justify-between">
                <div class="flex items-center gap-2 md:hidden">
                    <img src="/logo.png" alt="Yota Adiwidya Center" class="h-7 w-auto object-contain" />
                    <span class="h-5 w-px bg-slate-300" />
                    <div>
                        <p class="font-extrabold text-xs text-[#0D381E] leading-none">HUB</p>
                        <p class="text-[9px] text-slate-500">Community Platform</p>
                    </div>
                </div>
                <p class="hidden md:block text-sm text-slate-500">
                    Connect. Learn. Contribute. — Satu akun untuk seluruh ekosistem YOTA.
                </p>

                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        aria-label="Notifikasi"
                        class="relative p-2 rounded-full text-slate-600 hover:bg-[#F4F6F3] transition"
                    >
                        <Bell class="w-5 h-5" />
                        <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-rose-500 ring-2 ring-white" />
                    </button>
                    <Link
                        v-if="user"
                        href="/profil"
                        class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full hover:bg-[#F4F6F3] transition"
                    >
                        <div class="h-8 w-8 rounded-full bg-[#144D29] text-white text-xs font-bold flex items-center justify-center">
                            {{ user.full_name?.slice(0, 2).toUpperCase() }}
                        </div>
                        <span class="hidden sm:inline text-xs font-mono font-semibold text-[#144D29]">{{ user.yota_id }}</span>
                    </Link>
                    <a
                        v-else
                        href="/auth/login"
                        class="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-semibold"
                    >
                        Masuk Google
                    </a>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 md:px-8 md:py-7 max-w-5xl w-full mx-auto">
                <div
                    v-if="page.props.flash?.success"
                    class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-[#144D29] font-medium"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium"
                >
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>

        <!-- Mobile Bottom Navigation (6 Main Menus) -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 grid grid-cols-6 px-1 py-1.5">
            <Link
                v-for="item in navItems"
                :key="item.href"
                :href="item.href"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl text-[10px] font-semibold transition"
                :class="isActive(item.href) ? 'text-[#144D29] bg-emerald-50/70' : 'text-slate-500'"
            >
                <component :is="item.icon" class="w-5 h-5" :stroke-width="isActive(item.href) ? 2.4 : 1.8" />
                <span class="truncate">{{ item.label }}</span>
            </Link>
        </nav>
    </div>
</template>
