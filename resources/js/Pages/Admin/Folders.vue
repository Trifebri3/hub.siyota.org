<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    ArrowLeft,
    ArrowRight,
    Award,
    BookOpen,
    CalendarCheck2,
    Compass,
    FileCheck2,
    Flag,
    FolderKanban,
    Gift,
    Globe,
    Handshake,
    Image as ImageIcon,
    Lightbulb,
    QrCode,
    ShieldAlert,
    Sparkles,
    Trophy,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    selectedFolder: { type: String, default: null },
    programs: { type: Array, default: () => [] },
    workspaceMode: { type: String, default: 'admin' },
});

const page = usePage();
const isSuper = computed(() => Boolean(page.props.auth?.user?.is_super_admin) || props.workspaceMode === 'super_admin');

const folders = [
    {
        key: 'green-action',
        name: 'Green Action',
        division: 'Environmental Conservation',
        description: 'Program konservasi lingkungan, penanaman pohon, dan aksi bersih komunitas.',
        modules: ['events', 'applications', 'attendance', 'certificates', 'missions'],
    },
    {
        key: 'youth-innovation',
        name: 'Youth Innovation',
        division: 'Youth Development',
        description: 'Inkubasi ide muda, kompetisi karya, portofolio, dan kolaborasi teknologi.',
        modules: ['events', 'applications', 'challenges', 'ideas', 'portfolio', 'collaborations'],
    },
    {
        key: 'yota-siaga',
        name: 'YOTA Siaga',
        division: 'Disaster Resilience',
        description: 'Rekrutmen relawan tanggap bencana, misi harian Siaga, dan presensi lapangan.',
        modules: ['events', 'applications', 'attendance', 'missions', 'resources', 'onboarding'],
    },
    {
        key: 'hub-public',
        name: 'HUB Public',
        division: 'Community Empowerment',
        description: 'Manajemen halaman publik, banner promosi, mitra strategis, dan moderasi ruang.',
        modules: ['banners', 'landing', 'partners', 'moderation', 'rewards'],
    },
];

const moduleGroups = [
    {
        group: 'Operasi HUB',
        items: [
            { key: 'events', label: 'Kegiatan & Event', icon: CalendarCheck2, superOnly: false },
            { key: 'applications', label: 'Seleksi & Pendaftaran', icon: FileCheck2, superOnly: false },
            { key: 'attendance', label: 'Scanner Presensi', icon: QrCode, superOnly: false },
            { key: 'certificates', label: 'Piagam & Sertifikat', icon: Award, superOnly: false },
        ],
    },
    {
        group: 'Komunitas',
        items: [
            { key: 'challenges', label: 'Challenge Builder', icon: Trophy, superOnly: false },
            { key: 'rewards', label: 'Reward Manager', icon: Gift, superOnly: true },
            { key: 'ideas', label: 'Ruang Ide', icon: Lightbulb, superOnly: false },
            { key: 'collaborations', label: 'Kolaborasi', icon: Handshake, superOnly: false },
            { key: 'moderation', label: 'Moderasi Ruang', icon: ShieldAlert, superOnly: false },
            { key: 'portfolio', label: 'Portofolio Karya', icon: Sparkles, superOnly: false },
            { key: 'onboarding', label: 'Onboarding Peserta', icon: Users, superOnly: false },
        ],
    },
    {
        group: 'Publikasi',
        items: [
            { key: 'banners', label: 'Banner Promosi', icon: ImageIcon, superOnly: true },
            { key: 'landing', label: 'Landing Page HUB', icon: Globe, superOnly: true },
            { key: 'partners', label: 'Mitra & Sponsor', icon: Compass, superOnly: true },
        ],
    },
    {
        group: 'Siaga',
        items: [
            { key: 'missions', label: 'Siaga Mission Studio', icon: Flag, superOnly: false },
            { key: 'resources', label: 'Pusat Materi Siaga', icon: BookOpen, superOnly: false },
        ],
    },
];

const activeFolder = computed(() => folders.find((f) => f.key === props.selectedFolder) || null);

const folderProgramCount = (folder) => {
    const keyword = folder.division.split(' ')[0].toLowerCase();
    return props.programs.filter((p) => (p.division || '').toLowerCase().includes(keyword)).length;
};
</script>

<template>
    <Head :title="activeFolder ? `${activeFolder.name} · Folder Program` : 'Folder Program · SIYOTA Admin'" />

    <AdminLayout active-page="folders" :breadcrumb="activeFolder ? `Folder / ${activeFolder.name}` : 'Folder Program'">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div v-if="activeFolder" class="mb-2">
                        <Link href="/admin/folders" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0f4734] hover:underline">
                            <ArrowLeft class="h-3.5 w-3.5" />
                            <span>Kembali ke semua folder</span>
                        </Link>
                    </div>
                    <h1 class="text-xl font-bold text-slate-900">
                        {{ activeFolder ? activeFolder.name : 'Folder Program Ekosistem' }}
                    </h1>
                    <p class="text-xs text-slate-500">
                        {{ activeFolder ? activeFolder.description : 'Pilih folder program untuk mengakses modul operasional yang terhubung.' }}
                    </p>
                </div>
                <Link
                    href="/admin/m/events"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#0f4734] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#0b3828]"
                >
                    <FolderKanban class="h-4 w-4" />
                    <span>Kelola Semua Event</span>
                </Link>
            </div>

            <!-- Grid Semua Folder -->
            <section v-if="!activeFolder" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <Link
                    v-for="folder in folders"
                    :key="folder.key"
                    :href="`/admin/folders/${folder.key}`"
                    class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-[#0f4734] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#0f4734]">
                                {{ folder.division }}
                            </span>
                            <span class="text-xs font-semibold text-slate-500">{{ folderProgramCount(folder) }} program</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-slate-900 group-hover:text-[#0f4734]">{{ folder.name }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ folder.description }}</p>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold text-[#0f4734]">
                        <span>{{ folder.modules.length }} modul tersedia</span>
                        <ArrowRight class="h-4 w-4 transition group-hover:translate-x-0.5" />
                    </div>
                </Link>
            </section>

            <!-- Detail Folder: Modul dikelompokkan berdasarkan 4 grup operasional -->
            <section v-else class="space-y-5">
                <div
                    v-for="grp in moduleGroups"
                    :key="grp.group"
                    class="rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-slate-600">{{ grp.group }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <template v-for="mod in grp.items" :key="mod.key">
                            <Link
                                v-if="!mod.superOnly || isSuper"
                                :href="`/admin/m/${mod.key}`"
                                class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 transition hover:border-[#0f4734] hover:bg-emerald-50/40"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-[#0f4734]">
                                        <component :is="mod.icon" class="h-4 w-4" />
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">{{ mod.label }}</p>
                                        <p class="text-[11px] text-slate-500">/admin/m/{{ mod.key }}</p>
                                    </div>
                                </div>
                                <ArrowRight class="h-4 w-4 text-slate-400" />
                            </Link>
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
