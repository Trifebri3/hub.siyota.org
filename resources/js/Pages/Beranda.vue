<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { ArrowRight, CalendarDays, Compass, MessageCircle, Sparkles } from 'lucide-vue-next';

defineProps({
    upcomingEvents: { type: Array, default: () => [] },
    featuredCommunities: { type: Array, default: () => [] },
    ecosystemApps: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));

const demoSignIn = () => router.post('/auth/demo-login');
</script>

<template>
    <Head title="Beranda" />
    <HubLayout>
        <div class="space-y-6">
            <!-- Greeting Hero -->
            <section class="rounded-2xl bg-white p-6 border border-slate-200/70 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#144D29]">
                            {{ user ? `Halo, ${user.yota_id}` : 'Selamat Datang di YOTA Hub' }}
                        </p>
                        <h1 class="text-2xl font-bold text-slate-900 mt-1">
                            {{ user ? `Selamat datang kembali, ${user.full_name}!` : 'Rumah Digital Komunitas YOTA' }}
                        </h1>
                        <p class="text-sm text-slate-600 mt-1.5 max-w-xl">
                            {{ user
                                ? 'Satu akun untuk menemukan kegiatan, terhubung dengan kawan, belajar di Edu, dan berkontribusi di proyek.'
                                : 'Bergabung dengan satu YOTA ID untuk mengikuti kegiatan, menjadi volunteer, dan bertumbuh bersama komunitas.' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 shrink-0">
                        <Link
                            v-if="user"
                            href="/kegiatan"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition"
                        >
                            Jelajahi Kegiatan
                            <ArrowRight class="w-4 h-4" />
                        </Link>
                        <template v-else>
                            <a
                                href="/auth/login"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition"
                            >
                                Masuk / Daftar dengan Google
                                <ArrowRight class="w-4 h-4" />
                            </a>
                            <button
                                v-if="demoAuthEnabled"
                                @click="demoSignIn"
                                class="px-4 py-2.5 rounded-xl border border-[#144D29]/30 text-[#144D29] text-sm font-medium hover:bg-[#F2F5F0] transition"
                            >
                                Coba Akun Demo
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Quick Shortcuts -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-5 border-t border-slate-100">
                    <Link href="/temukan" class="flex items-center gap-3 p-3 rounded-xl bg-[#F2F5F0] hover:bg-emerald-50 transition">
                        <Compass class="w-5 h-5 text-[#144D29]" />
                        <div>
                            <p class="text-xs font-semibold text-slate-900">Temukan Kawan</p>
                            <p class="text-[11px] text-slate-500">QR & Sekitar</p>
                        </div>
                    </Link>
                    <Link href="/pesan" class="flex items-center gap-3 p-3 rounded-xl bg-[#F2F5F0] hover:bg-emerald-50 transition">
                        <MessageCircle class="w-5 h-5 text-[#144D29]" />
                        <div>
                            <p class="text-xs font-semibold text-slate-900">Pesan</p>
                            <p class="text-[11px] text-slate-500">Live Chat</p>
                        </div>
                    </Link>
                    <Link href="/kegiatan" class="flex items-center gap-3 p-3 rounded-xl bg-[#F2F5F0] hover:bg-emerald-50 transition">
                        <CalendarDays class="w-5 h-5 text-[#144D29]" />
                        <div>
                            <p class="text-xs font-semibold text-slate-900">{{ stats.activeEvents }} Kegiatan</p>
                            <p class="text-[11px] text-slate-500">Terbuka sekarang</p>
                        </div>
                    </Link>
                    <Link href="/profil" class="flex items-center gap-3 p-3 rounded-xl bg-[#F2F5F0] hover:bg-emerald-50 transition">
                        <Sparkles class="w-5 h-5 text-[#144D29]" />
                        <div>
                            <p class="text-xs font-semibold text-slate-900">Perjalanan Saya</p>
                            <p class="text-[11px] text-slate-500">{{ stats.journeyCount }} rekam jejak</p>
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Upcoming Events -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Kegiatan Terdekat</h2>
                    <Link href="/kegiatan" class="text-sm font-medium text-[#144D29] hover:underline">Lihat semua</Link>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <article
                        v-for="event in upcomingEvents"
                        :key="event.id"
                        class="rounded-2xl bg-white p-5 border border-slate-200/70 flex flex-col justify-between gap-3"
                    >
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-medium"
                                    :class="event.visibility === 'public'
                                        ? 'bg-emerald-50 text-[#144D29]'
                                        : 'bg-amber-50 text-amber-800'"
                                >
                                    {{ event.visibility === 'public' ? 'Terbuka untuk Umum' : 'Khusus Anggota' }}
                                </span>
                            </div>
                            <h3 class="font-semibold text-slate-900">{{ event.title }}</h3>
                            <p class="text-sm text-slate-600 mt-1 line-clamp-2">{{ event.description }}</p>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                            <span>{{ event.location_name }}</span>
                            <Link href="/kegiatan" class="font-semibold text-[#144D29]">Detail →</Link>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Ecosystem Applications -->
            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Aplikasi Ekosistem YOTA</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <a
                        v-for="app in ecosystemApps"
                        :key="app.code"
                        :href="app.url"
                        class="rounded-2xl bg-white p-4 border border-slate-200/70 hover:border-[#144D29]/40 transition"
                    >
                        <span class="inline-flex h-8 w-8 rounded-lg bg-[#144D29]/10 text-[#144D29] font-bold text-xs items-center justify-center uppercase">
                            {{ app.code }}
                        </span>
                        <p class="font-semibold text-sm text-slate-900 mt-3">{{ app.name }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ app.desc }}</p>
                    </a>
                </div>
            </section>
        </div>
    </HubLayout>
</template>
