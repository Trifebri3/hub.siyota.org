<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import {
    BookOpen,
    CalendarDays,
    CheckSquare,
    Compass,
    MapPin,
    Users,
} from 'lucide-vue-next';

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

const eventPhotos = [
    'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=600&q=75',
    'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=600&q=75',
    'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=600&q=75',
];
</script>

<template>
    <Head title="Beranda" />
    <HubLayout>
        <div class="space-y-6">
            <!-- Personal Greeting -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">
                        Halo, {{ user ? user.full_name : 'Kawan YOTA' }} 👋
                    </h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Siap melanjutkan kontribusi hari ini?
                    </p>
                </div>

                <div v-if="!user" class="flex flex-wrap gap-2">
                    <a
                        href="/auth/login"
                        class="px-4 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-semibold hover:bg-[#0D381E] transition"
                    >
                        Masuk / Daftar dengan Google
                    </a>
                    <button
                        v-if="demoAuthEnabled"
                        @click="demoSignIn"
                        class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-[#144D29] text-sm font-semibold"
                    >
                        Coba Demo
                    </button>
                </div>
            </div>

            <!-- Featured Deep Green Volunteer Recruitment Banner (Matching Mockup) -->
            <section class="relative rounded-3xl overflow-hidden bg-gradient-to-r from-[#0E3B20] via-[#15542E] to-[#1D6B3B] text-white p-6 shadow-sm">
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-2.5 max-w-lg">
                        <span class="inline-block px-3 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-bold">
                            Dibuka hingga 10 Jan 2027
                        </span>
                        <h2 class="text-xl sm:text-2xl font-bold leading-snug">
                            Pendaftaran Volunteer YOTA Jaga Bencana
                        </h2>
                        <p class="text-xs sm:text-sm text-emerald-100/90">
                            Mari bertumbuh dan berdampak bersama dalam kesiapsiagaan bencana &amp; pemberdayaan desa binaan.
                        </p>
                    </div>
                    <Link
                        href="/bergabung"
                        class="px-5 py-3 rounded-xl bg-white text-[#0D381E] text-sm font-bold hover:bg-emerald-50 transition self-start sm:self-center shrink-0 shadow"
                    >
                        Daftar Sekarang →
                    </Link>
                </div>
            </section>

            <!-- 4-Tile Quick Actions ("Apa yang bisa kamu lakukan hari ini?") -->
            <section class="space-y-2.5">
                <h2 class="text-sm font-bold text-slate-800">Apa yang bisa kamu lakukan hari ini?</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <Link href="/kegiatan" class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col items-center text-center gap-2 hover:border-[#144D29]/40 transition">
                        <div class="h-11 w-11 rounded-2xl bg-[#E8F3EB] text-[#144D29] flex items-center justify-center">
                            <CalendarDays class="w-5 h-5" />
                        </div>
                        <span class="text-xs font-bold text-slate-900">Kegiatan</span>
                    </Link>

                    <a href="https://edu.siyota.org" class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col items-center text-center gap-2 hover:border-[#144D29]/40 transition">
                        <div class="h-11 w-11 rounded-2xl bg-[#E8F3EB] text-[#144D29] flex items-center justify-center">
                            <BookOpen class="w-5 h-5" />
                        </div>
                        <span class="text-xs font-bold text-slate-900">Kelas (Edu)</span>
                    </a>

                    <Link href="/komunitas" class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col items-center text-center gap-2 hover:border-[#144D29]/40 transition">
                        <div class="h-11 w-11 rounded-2xl bg-[#E8F3EB] text-[#144D29] flex items-center justify-center">
                            <Users class="w-5 h-5" />
                        </div>
                        <span class="text-xs font-bold text-slate-900">Komunitas</span>
                    </Link>

                    <Link href="/temukan" class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col items-center text-center gap-2 hover:border-[#144D29]/40 transition">
                        <div class="h-11 w-11 rounded-2xl bg-[#E8F3EB] text-[#144D29] flex items-center justify-center">
                            <Compass class="w-5 h-5" />
                        </div>
                        <span class="text-xs font-bold text-slate-900">Temukan Kawan</span>
                    </Link>
                </div>
            </section>

            <!-- Tugas Saya + Kegiatan Terdekat -->
            <div class="grid lg:grid-cols-12 gap-5">
                <!-- Tugas Saya -->
                <section class="lg:col-span-5 rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h2 class="font-bold text-base text-slate-900">Tugas Saya</h2>
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold">2</span>
                        </div>
                        <Link href="/profil" class="text-xs font-semibold text-[#144D29]">Lihat Semua</Link>
                    </div>

                    <div class="space-y-2.5">
                        <Link href="/profil" class="flex items-center gap-3 p-3 rounded-xl bg-[#F4F6F3] hover:bg-emerald-50/70 transition">
                            <CheckSquare class="w-4 h-4 text-[#144D29] shrink-0" />
                            <span class="text-xs font-medium text-slate-800">Lengkapi profil &amp; minat keanggotaan</span>
                        </Link>
                        <Link href="/kegiatan" class="flex items-center gap-3 p-3 rounded-xl bg-[#F4F6F3] hover:bg-emerald-50/70 transition">
                            <CheckSquare class="w-4 h-4 text-[#144D29] shrink-0" />
                            <span class="text-xs font-medium text-slate-800">Daftar kegiatan komunitas minggu ini</span>
                        </Link>
                    </div>
                </section>

                <!-- Kegiatan Terdekat -->
                <section class="lg:col-span-7 rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3.5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-base text-slate-900">Kegiatan Terdekat</h2>
                        <Link href="/kegiatan" class="text-xs font-semibold text-[#144D29]">Lihat Semua</Link>
                    </div>

                    <div class="space-y-3">
                        <Link
                            v-for="(event, idx) in upcomingEvents"
                            :key="event.id"
                            href="/kegiatan"
                            class="flex items-center gap-3.5 p-2.5 rounded-xl hover:bg-[#F4F6F3] transition"
                        >
                            <img
                                :src="eventPhotos[idx % eventPhotos.length]"
                                :alt="event.title"
                                class="w-16 h-16 rounded-xl object-cover shrink-0"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-sm text-slate-900 truncate">{{ event.title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1 truncate">
                                    <MapPin class="w-3.5 h-3.5 text-[#144D29] shrink-0" />
                                    {{ event.location_name }}
                                </p>
                                <span
                                    class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                    :class="event.visibility === 'public' ? 'bg-emerald-50 text-[#144D29]' : 'bg-amber-50 text-amber-800'"
                                >
                                    {{ event.visibility === 'public' ? 'Terbuka untuk Umum' : 'Khusus Anggota' }}
                                </span>
                            </div>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </HubLayout>
</template>
