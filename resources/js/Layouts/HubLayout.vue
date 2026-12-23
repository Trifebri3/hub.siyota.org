<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    CalendarDays,
    Compass,
    Home,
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
    <div class="min-h-screen bg-[#F2F5F0] text-slate-900 pb-20 md:pb-0 md:flex">
        <!-- Desktop Sidebar (6 Main Menus) -->
        <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-white border-r border-slate-200/80">
            <div class="px-6 py-6 flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#144D29] text-white font-bold flex items-center justify-center text-lg shadow-sm">
                    Y
                </div>
                <div>
                    <p class="font-semibold text-slate-900 leading-tight">YOTA Hub</p>
                    <p class="text-xs text-slate-500">Connect · Learn · Contribute</p>
                </div>
            </div>

            <nav class="flex-1 px-3 space-y-1">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-colors"
                    :class="isActive(item.href)
                        ? 'bg-[#144D29] text-white shadow-sm'
                        : 'text-slate-600 hover:bg-[#F2F5F0] hover:text-[#144D29]'"
                >
                    <component :is="item.icon" class="w-5 h-5" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="p-4 border-t border-slate-100">
                <div v-if="user" class="space-y-3">
                    <div class="px-3 py-2 rounded-xl bg-[#F2F5F0]">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ user.full_name }}</p>
                        <p class="text-xs font-mono text-[#144D29]">{{ user.yota_id }}</p>
                    </div>
                    <button
                        @click="signOut"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 transition"
                    >
                        <LogOut class="w-4 h-4" />
                        Keluar
                    </button>
                </div>
                <div v-else class="space-y-2">
                    <a
                        href="/auth/login"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition"
                    >
                        <LogIn class="w-4 h-4" />
                        Masuk / Daftar dengan Google
                    </a>
                    <button
                        v-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="w-full px-3 py-2 rounded-xl border border-[#144D29]/25 text-[#144D29] text-xs font-medium hover:bg-[#F2F5F0] transition"
                    >
                        Masuk Akun Demo Lokal
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 md:pl-64 flex flex-col min-h-screen">
            <!-- Mobile / Top Header -->
            <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-slate-200/70 px-4 py-3 md:px-8 flex items-center justify-between">
                <div class="flex items-center gap-2.5 md:hidden">
                    <div class="h-8 w-8 rounded-lg bg-[#144D29] text-white font-bold flex items-center justify-center text-sm">
                        Y
                    </div>
                    <span class="font-semibold text-slate-900">YOTA Hub</span>
                </div>
                <div class="hidden md:block text-sm text-slate-500">
                    Satu identitas untuk seluruh ekosistem YOTA.
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        aria-label="Notifikasi"
                        class="relative p-2 rounded-full text-slate-600 hover:bg-[#F2F5F0] hover:text-[#144D29] transition"
                    >
                        <Bell class="w-5 h-5" />
                        <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-emerald-600"></span>
                    </button>
                    <Link
                        v-if="user"
                        href="/profil"
                        class="md:hidden px-2.5 py-1 rounded-full bg-[#F2F5F0] text-xs font-mono font-semibold text-[#144D29]"
                    >
                        {{ user.yota_id }}
                    </Link>
                    <button
                        v-else-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="md:hidden px-3 py-1.5 rounded-full bg-[#144D29] text-white text-xs font-medium"
                    >
                        Demo Masuk
                    </button>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 md:px-8 md:py-8 max-w-5xl w-full mx-auto">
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
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-lg text-[11px] font-medium transition-colors"
                :class="isActive(item.href) ? 'text-[#144D29]' : 'text-slate-500'"
            >
                <component :is="item.icon" class="w-5 h-5" :stroke-width="isActive(item.href) ? 2.4 : 1.8" />
                <span class="truncate">{{ item.label }}</span>
            </Link>
        </nav>
    </div>
</template>
