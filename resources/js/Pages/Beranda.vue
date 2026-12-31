<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import {
    Award,
    CalendarDays,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Compass,
    ExternalLink,
    Gift,
    Lightbulb,
    MessageCircle,
    ShieldAlert,
    Sprout,
    Target,
    Ticket,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    upcomingEvents: Array,
    featuredCommunities: Array,
    banners: Array,
    missions: Array,
    todaySiaga: Object,
    xpSummary: Object,
    ecosystemApps: Array,
    stats: Object,
    latestApplication: Object,
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const defaultBanners = [
    {
        id: 'default-1',
        badge: 'PROGRAM PRIORITAS',
        title: 'YOTA Jaga Bencana Anak 2026 — Rekrutmen Relawan & Kolaborator',
        subtitle: 'Bergabung dalam gerakan kesiapsiagaan bencana berbasis sekolah, edukasi SAVIORA, dan perangkat mitigasi lapangan.',
        cta_label: 'Jelajah Kegiatan',
        cta_url: '/kegiatan',
    },
    {
        id: 'default-2',
        badge: 'KEPEMUDAAN & INOVASI',
        title: 'Cek Kesiapsiagaan Harian di Menu Siaga',
        subtitle: 'Pastikan kesiapan pribadi, perlengkapan Tas Siaga, dan kotak P3K Anda setiap hari.',
        cta_label: 'Buka Siaga',
        cta_url: '/siaga',
    },
];

const activeBanners = computed(() => (props.banners?.length ? props.banners : defaultBanners));
const bannerIdx = ref(0);
const currentBanner = computed(() => activeBanners.value[bannerIdx.value % activeBanners.value.length]);

const prevBanner = () => {
    bannerIdx.value = (bannerIdx.value - 1 + activeBanners.value.length) % activeBanners.value.length;
};
const nextBanner = () => {
    bannerIdx.value = (bannerIdx.value + 1) % activeBanners.value.length;
};

const xpPercent = computed(() => {
    const xp = props.xpSummary?.xp ?? 0;
    const next = props.xpSummary?.next_level_xp ?? 150;
    const base = Math.max(0, next - 150);
    return Math.min(100, Math.round(((xp - base) / 150) * 100));
});
</script>

<template>
    <HubLayout>
        <Head title="Beranda" />

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- CENTRAL WORKSPACE (8 cols) -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Editorial Hero Banner (V6 Professional: Forest #163A35 + hero.jpg) -->
                <section class="relative rounded-[12px] overflow-hidden bg-[#163A35] text-white border border-[#163A35]">
                    <img
                        src="/images/hub-hero.jpg"
                        alt="YOTA Hub Impact"
                        class="absolute inset-0 w-full h-full object-cover opacity-25"
                    />
                    <div class="relative z-10 p-6 sm:p-8 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-[7px] bg-white/15 border border-white/15 text-[10px] font-bold tracking-wider uppercase text-[#E7D3A8]">
                                {{ user ? 'RUANG ANGGOTA YOTA HUB' : 'YOTA HUB · IMPACT PLATFORM' }}
                            </span>
                            <span v-if="user" class="text-[11px] font-mono text-[#D8E0DD]">
                                {{ user.yota_id }}
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight leading-snug max-w-2xl">
                            {{ user ? `Selamat datang kembali, ${user.full_name}` : 'Kolaborasi Sosial, Pembelajaran, dan Kesiapsiagaan dalam Satu Ruang' }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-xl leading-relaxed">
                            Ikuti kegiatan situasional, selesaikan misi harian, bangun komunitas, dan jaga kesiapsiagaan pribadi Anda melalui ekosistem YOTA.
                        </p>

                        <div class="flex flex-wrap gap-2.5 pt-1">
                            <Link
                                href="/kegiatan"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-semibold border border-white/15 transition"
                            >
                                <Compass class="w-4 h-4" />
                                <span>Jelajah Kegiatan</span>
                            </Link>
                            <Link
                                href="/siaga"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-white text-[#163A35] hover:bg-[#F3F5F4] text-xs font-bold transition"
                            >
                                <ShieldAlert class="w-4 h-4" />
                                <span>Cek Siaga Hari Ini</span>
                            </Link>
                            <Link
                                v-if="!user"
                                href="/bergabung"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-transparent border border-white/30 text-white hover:bg-white/10 text-xs font-semibold transition"
                            >
                                <span>Daftar Anggota / Relawan</span>
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- Interactive Banner Carousel (Admin-Manageable) -->
                <section v-if="currentBanner" class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <span v-if="currentBanner.badge" class="inline-block px-2 py-0.5 rounded-[7px] bg-[#F3F5F4] border border-[#D8E0DD] text-[#B38B45] text-[10px] font-bold uppercase tracking-wider">
                            {{ currentBanner.badge }}
                        </span>
                        <h2 class="text-sm sm:text-base font-bold text-[#182B2A]">{{ currentBanner.title }}</h2>
                        <p v-if="currentBanner.subtitle" class="text-xs text-slate-600 leading-relaxed">{{ currentBanner.subtitle }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            v-if="activeBanners.length > 1"
                            type="button"
                            @click="prevBanner"
                            class="p-2 rounded-[8px] border border-[#D8E0DD] hover:bg-[#F3F5F4] text-[#182B2A]"
                            aria-label="Banner sebelumnya"
                        >
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                        <button
                            v-if="activeBanners.length > 1"
                            type="button"
                            @click="nextBanner"
                            class="p-2 rounded-[8px] border border-[#D8E0DD] hover:bg-[#F3F5F4] text-[#182B2A]"
                            aria-label="Banner berikutnya"
                        >
                            <ChevronRight class="w-4 h-4" />
                        </button>
                        <Link
                            :href="currentBanner.cta_url || '/kegiatan'"
                            class="px-4 py-2 rounded-[9px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-semibold transition"
                        >
                            {{ currentBanner.cta_label || 'Lihat Detail' }}
                        </Link>
                    </div>
                </section>

                <!-- Daily Missions -->
                <section v-if="missions?.length" class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                            <Target class="w-4 h-4 text-[#17644E]" /> Misi Harian &amp; Kontribusi
                        </h2>
                        <span class="text-[11px] font-semibold text-slate-500">
                            {{ missions.filter((m) => m.completed_today).length }}/{{ missions.length }} selesai hari ini
                        </span>
                    </div>
                    <div class="divide-y divide-[#D8E0DD]">
                        <div
                            v-for="m in missions"
                            :key="m.id"
                            class="py-3 flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <CheckCircle2
                                    class="w-4 h-4 shrink-0"
                                    :class="m.completed_today ? 'text-[#17644E]' : 'text-slate-300'"
                                />
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#182B2A] truncate">{{ m.title }}</p>
                                    <p class="text-[11px] text-slate-500 uppercase">{{ m.category }} · +{{ m.xp_reward }} XP</p>
                                </div>
                            </div>
                            <Link
                                :href="m.target_url || '/siaga'"
                                class="px-3 py-1.5 rounded-[8px] border border-[#D8E0DD] hover:border-[#17644E] text-xs font-semibold text-[#182B2A] shrink-0"
                            >
                                {{ m.completed_today ? 'Tercatat' : 'Kerjakan' }}
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- Upcoming Events -->
                <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                            <CalendarDays class="w-4 h-4 text-[#17644E]" /> Kegiatan &amp; Kesempatan Terbuka
                        </h2>
                        <Link href="/kegiatan" class="text-xs font-semibold text-[#17644E] hover:underline">
                            Lihat Semua
                        </Link>
                    </div>
                    <div v-if="upcomingEvents?.length" class="grid sm:grid-cols-2 gap-3.5">
                        <div
                            v-for="ev in upcomingEvents"
                            :key="ev.id"
                            class="rounded-[10px] border border-[#D8E0DD] p-4 flex flex-col justify-between gap-3 hover:border-[#17644E]/60 transition"
                        >
                            <div>
                                <span class="px-2 py-0.5 rounded-[6px] bg-[#F3F5F4] text-[#17644E] text-[10px] font-bold uppercase">
                                    {{ ev.category || 'Kegiatan' }}
                                </span>
                                <h3 class="text-sm font-bold text-[#182B2A] mt-2 leading-snug">{{ ev.title }}</h3>
                                <p class="text-[11px] text-slate-500 mt-1">{{ ev.location || 'Hybrid / Bandung' }}</p>
                            </div>
                            <Link
                                href="/kegiatan"
                                class="text-xs font-semibold text-[#17644E] inline-flex items-center gap-1 hover:underline"
                            >
                                <span>Detail &amp; Pendaftaran</span>
                                <ChevronRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-500 py-4 text-center">Belum ada kegiatan terjadwal saat ini.</p>
                </section>
            </div>

            <!-- RIGHT SUMMARY PANEL (4 cols — V6 Desktop Spec) -->
            <aside class="lg:col-span-4 space-y-4">
                <!-- Card 1: Petualanganmu (Level & XP) -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#182B2A]">Petualanganmu</h3>
                        <span class="px-2.5 py-1 rounded-[7px] bg-[#E8EFEA] text-[#17644E] text-[11px] font-bold tracking-wide uppercase">
                            LEVEL {{ String(xpSummary?.level ?? 1).padStart(2, '0') }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-[10px] bg-[#E8EFEA] border border-[#D8E0DD] flex items-center justify-center shrink-0">
                            <Award class="w-5 h-5 text-[#17644E]" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#182B2A] leading-tight">
                                {{ (xpSummary?.level ?? 1) >= 6 ? 'Builder' : (xpSummary?.level ?? 1) >= 3 ? 'Explorer' : 'Starter' }}
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">Green Explorer</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="w-full h-2 rounded-full bg-[#E8EFEA] overflow-hidden">
                            <div class="h-full bg-[#17644E] rounded-full transition-all" :style="{ width: `${xpPercent}%` }" />
                        </div>
                        <div class="flex items-center justify-between text-xs font-bold text-[#182B2A]">
                            <span>{{ new Intl.NumberFormat('id-ID').format(xpSummary?.xp ?? 0) }} XP</span>
                            <span class="text-slate-600">{{ new Intl.NumberFormat('id-ID').format(xpSummary?.next_level_xp ?? 150) }} XP</span>
                        </div>
                    </div>
                    <Link
                        href="/profil"
                        class="block w-full text-center py-2.5 rounded-[10px] border border-[#D8E0DD] hover:border-[#17644E] text-xs font-bold text-[#182B2A] transition"
                    >
                        Lihat peta petualangan
                    </Link>
                </div>

                <!-- Card 2: Misi pilihan minggu ini -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                    <h3 class="text-sm font-bold text-[#182B2A]">Misi pilihan minggu ini</h3>
                    <div class="space-y-3">
                        <template v-if="missions?.length">
                            <div
                                v-for="(m, idx) in missions.slice(0, 3)"
                                :key="m.id"
                                class="flex items-center gap-3 text-xs font-medium text-[#182B2A]"
                            >
                                <CheckCircle2 v-if="m.completed_today || idx === 0" class="w-4 h-4 text-[#17644E] shrink-0" />
                                <Sprout v-else-if="idx === 1" class="w-4 h-4 text-[#17644E] shrink-0" />
                                <Lightbulb v-else class="w-4 h-4 text-[#17644E] shrink-0" />
                                <span class="truncate">{{ m.title }}</span>
                            </div>
                        </template>
                        <template v-else>
                            <div class="flex items-center gap-3 text-xs font-medium text-[#182B2A]">
                                <CheckCircle2 class="w-4 h-4 text-[#17644E] shrink-0" />
                                <span>Kenali minatmu</span>
                            </div>
                            <div class="flex items-center gap-3 text-xs font-medium text-[#182B2A]">
                                <Sprout class="w-4 h-4 text-[#17644E] shrink-0" />
                                <span>Ikuti 1 aksi lingkungan</span>
                            </div>
                            <div class="flex items-center gap-3 text-xs font-medium text-[#182B2A]">
                                <Lightbulb class="w-4 h-4 text-[#17644E] shrink-0" />
                                <span>Bagikan satu gagasan</span>
                            </div>
                        </template>
                    </div>
                    <Link
                        href="/siaga"
                        class="block w-full text-center py-2.5 rounded-[10px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-bold transition"
                    >
                        Lihat misi
                    </Link>
                </div>

                <!-- Card 3: Agenda & pesan -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-2">
                    <h3 class="text-sm font-bold text-[#182B2A] mb-2">Agenda &amp; pesan</h3>
                    <div class="divide-y divide-[#F3F5F4]">
                        <Link
                            href="/kegiatan"
                            class="py-3 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                        >
                            <span class="flex items-center gap-3">
                                <Ticket class="w-4 h-4 text-[#17644E]" />
                                <span>Tiket aktif</span>
                            </span>
                            <ChevronRight class="w-4 h-4 text-slate-400" />
                        </Link>
                        <Link
                            href="/pesan"
                            class="py-3 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                        >
                            <span class="flex items-center gap-3">
                                <MessageCircle class="w-4 h-4 text-[#17644E]" />
                                <span>Pesan &amp; undangan</span>
                            </span>
                            <ChevronRight class="w-4 h-4 text-slate-400" />
                        </Link>
                        <Link
                            href="/profil"
                            class="py-3 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                        >
                            <span class="flex items-center gap-3">
                                <Gift class="w-4 h-4 text-[#17644E]" />
                                <span>Koleksi reward</span>
                            </span>
                            <ChevronRight class="w-4 h-4 text-slate-400" />
                        </Link>
                    </div>
                </div>

                <!-- Siaga Daily Status Card -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Status Siaga Hari Ini</h3>
                        <ShieldAlert class="w-4 h-4 text-[#17644E]" />
                    </div>
                    <div v-if="todaySiaga" class="rounded-[9px] bg-[#F3F5F4] border border-[#D8E0DD] p-3 text-xs">
                        <p class="font-bold text-[#163A35]">
                            Status: {{ todaySiaga.status === 'sudah' ? 'Sudah Cek (Siap)' : todaySiaga.status === 'perlu_bantuan' ? 'Perlu Bantuan' : 'Belum Lengkap' }}
                        </p>
                        <p v-if="todaySiaga.quiz_score !== null" class="text-[11px] text-slate-600 mt-0.5">
                            Skor Quiz Siaga: {{ todaySiaga.quiz_score }}/100
                        </p>
                    </div>
                    <p v-else class="text-xs text-slate-600">
                        Anda belum melakukan cek kesiapsiagaan harian untuk hari ini.
                    </p>
                    <Link
                        href="/siaga"
                        class="block w-full text-center py-2.5 rounded-[9px] bg-[#163A35] hover:bg-[#17644E] text-white text-xs font-semibold transition"
                    >
                        {{ todaySiaga ? 'Perbarui Checklist Siaga' : 'Isi Cek Siaga Harian' }}
                    </Link>
                </div>

                <!-- Featured Communities -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                            <Users class="w-3.5 h-3.5 text-[#17644E]" /> Ruang Komunitas
                        </h3>
                        <Link href="/komunitas" class="text-[11px] font-semibold text-[#17644E] hover:underline">Buka</Link>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="com in featuredCommunities"
                            :key="com.id"
                            class="rounded-[9px] bg-[#F3F5F4] border border-[#D8E0DD] px-3 py-2.5"
                        >
                            <p class="text-xs font-bold text-[#182B2A] truncate">{{ com.name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ com.focus_area || 'Komunitas YOTA' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Connected YOTA Ecosystem -->
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <Award class="w-3.5 h-3.5 text-[#B38B45]" /> Portal Terhubung
                    </h3>
                    <div class="grid grid-cols-2 gap-2">
                        <a
                            v-for="app in ecosystemApps"
                            :key="app.code"
                            :href="app.url"
                            class="rounded-[9px] border border-[#D8E0DD] hover:border-[#17644E] p-2.5 text-xs transition"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#182B2A]">{{ app.name }}</span>
                                <ExternalLink class="w-3 h-3 text-slate-400" />
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5 truncate">{{ app.desc }}</p>
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </HubLayout>
</template>
