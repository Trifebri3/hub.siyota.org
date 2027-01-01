<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import {
    ArrowRight,
    Award,
    BookOpen,
    Calendar,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Compass,
    ExternalLink,
    Gift,
    Layers,
    Lightbulb,
    MapPin,
    MessageCircle,
    Pause,
    Play,
    ShieldCheck,
    Sprout,
    Target,
    Ticket,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    upcomingEvents: { type: Array, default: () => [] },
    featuredCommunities: { type: Array, default: () => [] },
    banners: { type: Array, default: () => [] },
    missions: { type: Array, default: () => [] },
    todaySiaga: { type: Object, default: null },
    xpSummary: { type: Object, default: () => ({ xp: 0, level: 1, next_level_xp: 150 }) },
    ecosystemApps: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ activeEvents: 0, communities: 0, journeyCount: 0 }) },
    latestApplication: { type: Object, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);

const firstName = computed(() => {
    const full = user.value?.full_name || '';
    if (!full) return '';
    return full.trim().split(/\s+/)[0];
});

const paddedLevel = computed(() => String(props.xpSummary?.level ?? 1).padStart(2, '0'));

const rankTitle = computed(() => {
    const lvl = props.xpSummary?.level ?? 1;
    if (lvl >= 10) return 'CHANGEMAKER';
    if (lvl >= 5) return 'BUILDER';
    return 'EXPLORER';
});

const rankName = computed(() => {
    const lvl = props.xpSummary?.level ?? 1;
    if (lvl >= 10) return 'Changemaker';
    if (lvl >= 5) return 'Builder';
    return 'Explorer';
});

const xpPercent = computed(() => {
    const xp = props.xpSummary?.xp ?? 0;
    const next = props.xpSummary?.next_level_xp ?? 150;
    const base = Math.max(0, next - 150);
    return Math.min(100, Math.max(6, Math.round(((xp - base) / 150) * 100)));
});

const formatNum = (val) => new Intl.NumberFormat('id-ID').format(Number(val ?? 0));

const defaultBanners = [
    {
        id: 'default-1',
        badge: 'PROGRAM UNGGULAN',
        title: 'YOTA Jaga Bencana Anak 2026',
        subtitle: 'Gerakan kesiapsiagaan bencana ramah anak di sekolah dan komunitas bersama SAVIORA.',
        cta_label: 'Lihat detail',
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
    {
        id: 'default-3',
        badge: 'KOMUNITAS & KARYA',
        title: 'Ruang Kolaborasi Karya Pemuda YOTA',
        subtitle: 'Bagikan inisiatif sosial, riset lapangan, atau karya inovatif Anda di Ruang Karya.',
        cta_label: 'Buka Ruang Karya',
        cta_url: '/ruang-karya',
    },
];

const bannerThemes = [
    'bg-[#253F4A]',
    'bg-[#204B3E]',
    'bg-[#433D2E]',
];

const activeBanners = computed(() => (props.banners?.length ? props.banners : defaultBanners));
const bannerIdx = ref(0);
const isPlaying = ref(true);
let bannerTimer = null;

const currentBanner = computed(() => activeBanners.value[bannerIdx.value % activeBanners.value.length]);
const currentBannerBg = computed(() => bannerThemes[bannerIdx.value % bannerThemes.length]);

const prevBanner = () => {
    bannerIdx.value = (bannerIdx.value - 1 + activeBanners.value.length) % activeBanners.value.length;
};
const nextBanner = () => {
    bannerIdx.value = (bannerIdx.value + 1) % activeBanners.value.length;
};
const togglePlay = () => {
    isPlaying.value = !isPlaying.value;
};

onMounted(() => {
    bannerTimer = setInterval(() => {
        if (isPlaying.value && activeBanners.value.length > 1) {
            nextBanner();
        }
    }, 6000);
});

onBeforeUnmount(() => {
    if (bannerTimer) clearInterval(bannerTimer);
});

const fallbackMissions = [
    { id: 'm1', title: 'Kenali minatmu', description: 'Lengkapi preferensi topik & peran di profil', xp_reward: 50, completed_today: false },
    { id: 'm2', title: 'Ikuti 1 aksi lingkungan', description: 'Gabung kegiatan lapangan atau kampanye aktif', xp_reward: 100, completed_today: false },
    { id: 'm3', title: 'Bagikan satu gagasan', description: 'Publikasikan inisiatif di Ruang Karya', xp_reward: 75, completed_today: false },
    { id: 'm4', title: 'Cek kesiapsiagaan harian', description: 'Selesaikan checklist 30 detik di Siaga', xp_reward: 30, completed_today: false },
];

const displayMissions = computed(() => (props.missions?.length ? props.missions.slice(0, 4) : fallbackMissions));
const railMissions = computed(() => (props.missions?.length ? props.missions.slice(0, 3) : fallbackMissions.slice(0, 3)));

const formatEventDate = (dateStr) => {
    if (!dateStr) return 'Jadwal menyusul';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const defaultEcoApps = [
    { code: 'edu', name: 'YOTA EDU', desc: 'Kelas & sertifikat belajar', url: 'https://edu.siyota.or.id' },
    { code: 'os', name: 'YOTA OS', desc: 'Manajemen proyek & lapangan', url: 'https://os.siyota.or.id' },
    { code: 'portal', name: 'SIYOTA Portal', desc: 'Informasi & publikasi resmi', url: 'https://siyota.or.id' },
    { code: 'form', name: 'SIYOTA Form', desc: 'Formulir & seleksi program', url: 'https://form.siyota.or.id' },
];

const displayEcoApps = computed(() => (props.ecosystemApps?.length ? props.ecosystemApps : defaultEcoApps));
</script>

<template>
    <HubLayout :show-rail="true">
        <Head title="Beranda" />

        <div class="space-y-6">
            <!-- Dashboard Heading -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B6D6A] mb-1">
                        Beranda / Ringkasan
                    </div>
                    <h1 class="text-[22px] sm:text-[24px] font-extrabold tracking-[-0.025em] text-[#182B2A] leading-tight">
                        {{ firstName ? `Selamat datang, ${firstName}.` : 'Selamat datang di YOTA Hub.' }}
                    </h1>
                    <p class="text-[13px] text-[#5B6D6A] mt-0.5">
                        Kelola aktivitas dan perjalanan kontribusimu di YOTA.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <Link
                        href="/profil"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[9px] bg-white border border-[#D8E0DD] text-xs font-semibold text-[#182B2A] hover:border-[#17644E] hover:text-[#17644E] transition"
                    >
                        <Compass class="w-3.5 h-3.5" />
                        <span>Peta perjalanan</span>
                    </Link>
                </div>
            </div>

            <!-- Hero Banner (V6 Forest Gradient + /images/hub-hero.jpg) -->
            <section class="relative min-h-[236px] rounded-[14px] overflow-hidden bg-[#163A35] text-white flex items-center">
                <img
                    src="/images/hub-hero.jpg"
                    alt="YOTA Hub"
                    class="absolute inset-0 w-full h-full object-cover"
                />
                <div
                    class="absolute inset-0"
                    style="background: linear-gradient(90deg, rgba(15,42,34,0.97) 0%, rgba(15,42,34,0.92) 32%, rgba(15,42,34,0.67) 58%, rgba(15,42,34,0.20) 100%);"
                ></div>

                <div class="relative z-10 p-6 sm:p-8 max-w-xl space-y-3.5">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-[7px] bg-white/15 border border-white/15 text-[10px] font-bold tracking-[0.06em] uppercase text-[#E7D3A8]">
                        LEVEL {{ paddedLevel }} · {{ rankTitle }}
                    </span>

                    <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-[-0.025em] leading-[1.2] text-white">
                        Bergerak bersama, ciptakan dampak.
                    </h2>

                    <p class="text-[13px] text-[#D8E0DD] leading-relaxed">
                        Ikuti kegiatan pilihan, selesaikan misi mingguan, dan rangkai portofolio dampakmu bersama komunitas YOTA.
                    </p>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <Link
                            href="/kegiatan"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-white text-[#163A35] hover:bg-[#F3F5F4] text-xs font-bold transition shadow-sm"
                        >
                            <span>Lanjutkan petualangan</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                        <Link
                            v-if="!user"
                            href="/bergabung"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold transition"
                        >
                            <span>Gabung Sekarang</span>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Siaga Callout -->
            <section class="rounded-[10px] bg-white border border-[#D8E0DD] border-l-4 border-l-[#17644E] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-[10px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <ShieldCheck class="w-6 h-6" />
                    </div>
                    <div class="min-w-0">
                        <span class="inline-block text-[10px] font-bold uppercase tracking-[0.06em] text-[#17644E] mb-0.5">
                            WAJIB · CEK HARIAN
                        </span>
                        <h3 class="text-sm font-bold text-[#182B2A]">
                            {{ todaySiaga?.status === 'sudah' ? 'Mantap, Sobat Siaga!' : 'Siaga hari ini' }}
                        </h3>
                        <p class="text-xs text-[#5B6D6A] mt-0.5">
                            <template v-if="todaySiaga?.status === 'sudah'">
                                Cek kesiapsiagaan harian Anda sudah tercatat hari ini. Tetap jaga kewaspadaan.
                            </template>
                            <template v-else-if="todaySiaga">
                                Checklist harian Anda belum selesai sepenuhnya. Lengkapi dalam 30 detik.
                            </template>
                            <template v-else>
                                Belum melakukan cek kesiapsiagaan hari ini. Luangkan 30 detik untuk cek siap.
                            </template>
                        </p>
                    </div>
                </div>
                <Link
                    href="/siaga"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-[9px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-bold shrink-0 transition"
                >
                    <span>{{ todaySiaga?.status === 'sudah' ? 'Lihat progres' : 'Mulai 30 detik' }}</span>
                    <ArrowRight class="w-3.5 h-3.5" />
                </Link>
            </section>

            <!-- 3-Card Metrics Row -->
            <section class="grid grid-cols-3 gap-3 sm:gap-3.5">
                <Link
                    href="/kegiatan"
                    class="rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] p-3.5 sm:p-4 flex items-center gap-3 transition"
                >
                    <div class="w-[38px] h-[38px] rounded-[9px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <Ticket class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-lg sm:text-xl font-extrabold text-[#182B2A] leading-none">
                            {{ stats?.activeEvents ?? 0 }}
                        </p>
                        <p class="text-[11px] font-medium text-[#5B6D6A] mt-1 truncate">Tiket aktif</p>
                    </div>
                </Link>

                <Link
                    href="/misi"
                    class="rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] p-3.5 sm:p-4 flex items-center gap-3 transition"
                >
                    <div class="w-[38px] h-[38px] rounded-[9px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <Target class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-lg sm:text-xl font-extrabold text-[#182B2A] leading-none">
                            {{ missions?.length ?? 0 }}
                        </p>
                        <p class="text-[11px] font-medium text-[#5B6D6A] mt-1 truncate">Misi aktif</p>
                    </div>
                </Link>

                <Link
                    href="/ruang-karya"
                    class="rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] p-3.5 sm:p-4 flex items-center gap-3 transition"
                >
                    <div class="w-[38px] h-[38px] rounded-[9px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <Layers class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-lg sm:text-xl font-extrabold text-[#182B2A] leading-none">
                            {{ stats?.journeyCount ?? 0 }}
                        </p>
                        <p class="text-[11px] font-medium text-[#5B6D6A] mt-1 truncate">Karya</p>
                    </div>
                </Link>
            </section>

            <!-- Misi Berikutnya (2x2 Quest Grid) -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-extrabold tracking-[-0.015em] text-[#182B2A]">
                        Misi berikutnya
                    </h2>
                    <Link
                        href="/misi"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-[#17644E] hover:underline"
                    >
                        <span>Lihat semua</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <Link
                        v-for="m in displayMissions"
                        :key="m.id"
                        href="/misi"
                        class="rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] p-3.5 flex items-center gap-3 transition group"
                    >
                        <div class="w-[42px] h-[42px] rounded-[10px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                            <CheckCircle2 v-if="m.completed_today" class="w-5 h-5" />
                            <Sprout v-else class="w-5 h-5" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5">
                                <p class="text-[13px] font-bold text-[#182B2A] truncate group-hover:text-[#17644E] transition">
                                    {{ m.title }}
                                </p>
                            </div>
                            <p class="text-[11px] text-[#5B6D6A] truncate mt-0.5">
                                {{ m.description || 'Selesaikan misi untuk memperoleh XP' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                v-if="m.completed_today"
                                class="px-2 py-0.5 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[10px] font-bold"
                            >
                                Selesai
                            </span>
                            <span
                                v-else-if="m.xp_reward"
                                class="px-2 py-0.5 rounded-[6px] bg-[#F7F3EA] text-[#A17B3D] text-[10px] font-bold"
                            >
                                +{{ m.xp_reward }} XP
                            </span>
                            <ChevronRight class="w-4 h-4 text-[#5B6D6A] group-hover:text-[#17644E] transition" />
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Jangan Lewatkan! (Promo Carousel) -->
            <section v-if="currentBanner" class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-extrabold tracking-[-0.015em] text-[#182B2A]">
                        Jangan lewatkan!
                    </h2>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="prevBanner"
                            class="w-7 h-7 rounded-[7px] bg-white border border-[#D8E0DD] hover:border-[#17644E] text-[#182B2A] flex items-center justify-center transition"
                            aria-label="Sebelumnya"
                        >
                            <ChevronLeft class="w-3.5 h-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="togglePlay"
                            class="w-7 h-7 rounded-[7px] bg-white border border-[#D8E0DD] hover:border-[#17644E] text-[#182B2A] flex items-center justify-center transition"
                            :aria-label="isPlaying ? 'Jeda' : 'Putar'"
                        >
                            <Pause v-if="isPlaying" class="w-3 h-3" />
                            <Play v-else class="w-3 h-3" />
                        </button>
                        <button
                            type="button"
                            @click="nextBanner"
                            class="w-7 h-7 rounded-[7px] bg-white border border-[#D8E0DD] hover:border-[#17644E] text-[#182B2A] flex items-center justify-center transition"
                            aria-label="Berikutnya"
                        >
                            <ChevronRight class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <div
                    :class="[
                        'relative overflow-hidden rounded-[14px] text-white p-5 sm:p-6 min-h-[150px] sm:min-h-[180px] flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors duration-300',
                        currentBannerBg,
                    ]"
                >
                    <img
                        v-if="currentBanner.image_url"
                        :src="currentBanner.image_url"
                        :alt="currentBanner.title"
                        class="absolute inset-0 h-full w-full object-cover"
                    />
                    <div
                        v-if="currentBanner.image_url"
                        class="absolute inset-0 bg-gradient-to-r from-[#0d2620]/85 via-[#0d2620]/60 to-[#0d2620]/35"
                    />
                    <div class="relative z-10 space-y-1.5 min-w-0 max-w-lg">
                        <span
                            v-if="currentBanner.badge"
                            class="inline-block px-2 py-0.5 rounded-[6px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-[0.06em]"
                        >
                            {{ currentBanner.badge }}
                        </span>
                        <h3 class="text-base sm:text-lg font-extrabold tracking-[-0.015em] text-white">
                            {{ currentBanner.title }}
                        </h3>
                        <p class="text-xs text-white/85 leading-relaxed">
                            {{ currentBanner.subtitle }}
                        </p>
                    </div>

                    <div class="relative z-10 shrink-0">
                        <Link
                            v-if="currentBanner.cta_url && currentBanner.cta_url.startsWith('/')"
                            :href="currentBanner.cta_url"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[9px] bg-white text-[#163A35] hover:bg-[#F3F5F4] text-xs font-bold transition"
                        >
                            <span>{{ currentBanner.cta_label || 'Lihat detail' }}</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                        <a
                            v-else
                            :href="currentBanner.cta_url || '/kegiatan'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[9px] bg-white text-[#163A35] hover:bg-[#F3F5F4] text-xs font-bold transition"
                        >
                            <span>{{ currentBanner.cta_label || 'Lihat detail' }}</span>
                            <ExternalLink class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>

                <!-- Dots -->
                <div v-if="activeBanners.length > 1" class="flex items-center justify-center gap-1.5">
                    <button
                        v-for="(b, idx) in activeBanners"
                        :key="b.id || idx"
                        type="button"
                        @click="bannerIdx = idx"
                        :class="[
                            'h-1.5 rounded-full transition-all',
                            bannerIdx % activeBanners.length === idx ? 'w-5 bg-[#17644E]' : 'w-1.5 bg-[#D8E0DD]',
                        ]"
                        :aria-label="`Slide ${idx + 1}`"
                    ></button>
                </div>
            </section>

            <!-- Peluang Pilihan (2-Col Activity Cards) -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-extrabold tracking-[-0.015em] text-[#182B2A]">
                        Peluang pilihan
                    </h2>
                    <Link
                        href="/kegiatan"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-[#17644E] hover:underline"
                    >
                        <span>Semua kegiatan</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </div>

                <div v-if="upcomingEvents.length" class="grid sm:grid-cols-2 gap-3.5">
                    <Link
                        v-for="(ev, idx) in upcomingEvents.slice(0, 4)"
                        :key="ev.id"
                        :href="`/kegiatan`"
                        class="rounded-[12px] bg-white border border-[#D8E0DD] hover:border-[#17644E] overflow-hidden transition group flex flex-col"
                    >
                        <div
                            :class="[
                                'h-24 px-4 py-3 flex items-start justify-between text-white',
                                idx % 2 === 0 ? 'bg-[#244C41]' : 'bg-[#4A4433]',
                            ]"
                        >
                            <span class="px-2 py-0.5 rounded-[6px] bg-white/15 text-[10px] font-bold uppercase tracking-wider text-white">
                                {{ ev.category || 'Kegiatan' }}
                            </span>
                            <Calendar class="w-4 h-4 text-white/75" />
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between space-y-2">
                            <div>
                                <h3 class="text-sm font-bold text-[#182B2A] group-hover:text-[#17644E] transition line-clamp-2">
                                    {{ ev.title }}
                                </h3>
                                <p v-if="ev.description" class="text-xs text-[#5B6D6A] line-clamp-2 mt-1">
                                    {{ ev.description }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#5B6D6A] pt-2 border-t border-[#F0F3F2]">
                                <span class="flex items-center gap-1 truncate">
                                    <MapPin class="w-3.5 h-3.5 text-[#17644E] shrink-0" />
                                    <span class="truncate">{{ ev.location || 'Online / Hybrid' }}</span>
                                </span>
                                <span class="font-semibold text-[#182B2A] shrink-0 ml-2">
                                    {{ formatEventDate(ev.starts_at) }}
                                </span>
                            </div>
                        </div>
                    </Link>
                </div>

                <div v-else class="rounded-[10px] bg-white border border-[#D8E0DD] p-6 text-center">
                    <p class="text-xs font-semibold text-[#182B2A]">Belum ada kegiatan terbaru yang dipublikasikan.</p>
                    <p class="text-[11px] text-[#5B6D6A] mt-1">Pantau terus halaman Kegiatan atau cek Ruang Komunitas.</p>
                </div>
            </section>

            <!-- Akses Ekosistem (2-Col Grid) -->
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-extrabold tracking-[-0.015em] text-[#182B2A]">
                        Akses ekosistem
                    </h2>
                    <span class="text-[11px] font-medium text-[#5B6D6A]">Terhubung dengan SSO YOTA</span>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <a
                        v-for="app in displayEcoApps"
                        :key="app.code"
                        :href="app.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-[10px] bg-white border border-[#D8E0DD] hover:border-[#17644E] p-3.5 flex items-center justify-between gap-3 transition group"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-[9px] bg-white border border-[#D7E1DA] text-[#176C52] flex items-center justify-center shrink-0 p-1.5">
                                <img v-if="app.code === 'hub'" src="/images/yota-hub-icon.png" alt="YOTA Hub" class="w-full h-full object-contain" />
                                <img v-else-if="app.code === 'edu'" src="/images/yota-edu-icon.png" alt="YOTA Edu" class="w-full h-full object-contain" />
                                <img v-else-if="app.code === 'os'" src="/images/yota-os-icon.png" alt="YOTA OS" class="w-full h-full object-contain" />
                                <Users v-else class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold text-[#182B2A] group-hover:text-[#17644E] transition truncate">
                                    {{ app.name }}
                                </p>
                                <p class="text-[11px] text-[#5B6D6A] truncate">{{ app.desc }}</p>
                            </div>
                        </div>
                        <ExternalLink class="w-4 h-4 text-[#5B6D6A] group-hover:text-[#17644E] shrink-0 transition" />
                    </a>
                </div>
            </section>
        </div>

        <!-- RIGHT RAIL (Exact V6 3 Cards) -->
        <template #rail>
            <!-- Card 1: Petualanganmu -->
            <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-[13px] font-extrabold text-[#182B2A]">Petualanganmu</h3>
                    <span class="px-2 py-0.5 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[10px] font-bold uppercase tracking-wider">
                        LEVEL {{ paddedLevel }}
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-[46px] h-[46px] rounded-[10px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <Award class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-[#182B2A] leading-tight">{{ rankName }}</p>
                        <p class="text-[11px] text-[#5B6D6A] mt-0.5">Green Explorer</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="h-1.5 rounded-full bg-[#E8EFEC] overflow-hidden">
                        <div
                            class="h-full rounded-full bg-[#17644E] transition-all duration-300"
                            :style="{ width: `${xpPercent}%` }"
                        ></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#182B2A]">
                        <span>{{ formatNum(xpSummary?.xp ?? 0) }} XP</span>
                        <span class="text-[#5B6D6A]">{{ formatNum(xpSummary?.next_level_xp ?? 150) }} XP</span>
                    </div>
                </div>

                <Link
                    href="/profil"
                    class="block w-full text-center py-2 rounded-[8px] border border-[#D8E0DD] hover:border-[#17644E] text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                >
                    Lihat peta petualangan
                </Link>
            </div>

            <!-- Card 2: Misi pilihan minggu ini -->
            <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-3">
                <h3 class="text-[13px] font-extrabold text-[#182B2A]">Misi pilihan minggu ini</h3>

                <div class="space-y-2.5">
                    <div
                        v-for="(m, idx) in railMissions"
                        :key="m.id"
                        class="flex items-center gap-2.5 text-xs"
                    >
                        <CheckCircle2 v-if="m.completed_today || idx === 0" class="w-4 h-4 text-[#17644E] shrink-0" />
                        <Sprout v-else-if="idx === 1" class="w-4 h-4 text-[#17644E] shrink-0" />
                        <Lightbulb v-else class="w-4 h-4 text-[#A17B3D] shrink-0" />
                        <span class="text-[#182B2A] font-medium truncate">{{ m.title }}</span>
                    </div>
                </div>

                <Link
                    href="/misi"
                    class="block w-full text-center py-2.5 rounded-[8px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-bold transition"
                >
                    Lihat misi
                </Link>
            </div>

            <!-- Card 3: Agenda & pesan -->
            <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4">
                <h3 class="text-[13px] font-extrabold text-[#182B2A] mb-2">Agenda &amp; pesan</h3>
                <div class="divide-y divide-[#F0F3F2]">
                    <Link
                        href="/kegiatan"
                        class="py-2.5 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                    >
                        <span class="flex items-center gap-2.5">
                            <Ticket class="w-4 h-4 text-[#17644E]" />
                            <span>Tiket aktif</span>
                        </span>
                        <ChevronRight class="w-4 h-4 text-[#5B6D6A]" />
                    </Link>
                    <Link
                        href="/pesan"
                        class="py-2.5 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                    >
                        <span class="flex items-center gap-2.5">
                            <MessageCircle class="w-4 h-4 text-[#17644E]" />
                            <span>Pesan &amp; undangan</span>
                        </span>
                        <ChevronRight class="w-4 h-4 text-[#5B6D6A]" />
                    </Link>
                    <Link
                        href="/profil"
                        class="py-2.5 flex items-center justify-between text-xs font-bold text-[#182B2A] hover:text-[#17644E] transition"
                    >
                        <span class="flex items-center gap-2.5">
                            <Gift class="w-4 h-4 text-[#17644E]" />
                            <span>Koleksi reward</span>
                        </span>
                        <ChevronRight class="w-4 h-4 text-[#5B6D6A]" />
                    </Link>
                </div>
            </div>
        </template>
    </HubLayout>
</template>
