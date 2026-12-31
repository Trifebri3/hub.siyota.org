<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import {
    AlertTriangle,
    Download,
    LayoutGrid,
    List,
    Plus,
    Search,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    moduleKey: { type: String, required: true },
    programs: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
    banners: { type: Array, default: () => [] },
    missions: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
});

const page = usePage();
const isSuper = computed(() => Boolean(page.props.auth?.user?.is_super_admin));

const moduleMeta = {
    events: { title: 'Kegiatan & Event', desc: 'Kelola daftar kegiatan, kuota peserta, jadwal, dan builder program.', group: 'Operasi HUB', btn: 'Buat Kegiatan' },
    applications: { title: 'Seleksi & Pendaftaran', desc: 'Tinjau pendaftar masuk, ubah status seleksi, dan ekspor data.', group: 'Operasi HUB', btn: 'Simpan' },
    certificates: { title: 'Piagam & Sertifikat', desc: 'Pratinjau template sertifikat, nomor unik, dan syarat penerbitan.', group: 'Operasi HUB', btn: 'Simpan Template Piagam' },
    challenges: { title: 'Challenge Builder', desc: 'Kelola quest, quiz, kompetisi karya, dan rubrik penilaian.', group: 'Komunitas', btn: 'Simpan Challenge' },
    rewards: { title: 'Reward Manager', desc: 'Konfigurasi XP, poin, voucher, dan batas inventori hadiah.', group: 'Komunitas', sensitive: true, btn: 'Simpan Reward' },
    ideas: { title: 'Ruang Ide', desc: 'Kurasi ide komunitas dan proyek sosial yang diajukan anggota.', group: 'Komunitas', btn: 'Simpan Topik Ide' },
    collaborations: { title: 'Kolaborasi', desc: 'Tinjau permohonan kolaborasi, mentor, dan status mitra.', group: 'Komunitas', btn: 'Simpan Kolaborasi' },
    moderation: { title: 'Moderasi Ruang', desc: 'Pantau laporan konten, pengguna, dan kanal privat komunitas.', group: 'Komunitas', btn: 'Simpan Catatan' },
    portfolio: { title: 'Portofolio Karya', desc: 'Validasi karya peserta agar tampil di portofolio publik HUB.', group: 'Komunitas', btn: 'Simpan Kurasi Karya' },
    onboarding: { title: 'Onboarding Peserta', desc: 'Atur ice breaking, kuis pengenalan, dan panduan awal.', group: 'Komunitas', btn: 'Simpan Materi Onboarding' },
    banners: { title: 'Banner Promosi', desc: 'Atur banner kampanye pada beranda dan halaman jelajah.', group: 'Publikasi', sensitive: true, btn: 'Simpan Banner' },
    landing: { title: 'Landing Page HUB', desc: 'Kelola blok informasi dan sorotan utama halaman publik.', group: 'Publikasi', sensitive: true, btn: 'Simpan Konten Landing' },
    partners: { title: 'Mitra & Sponsor', desc: 'Daftar organisasi mitra dan penempatan sponsor resmi.', group: 'Publikasi', sensitive: true, btn: 'Simpan Mitra' },
    missions: { title: 'Siaga Mission Studio', desc: 'Jadwalkan misi harian Siaga untuk seluruh Sobat YOTA.', group: 'Siaga', btn: 'Simpan Misi Siaga' },
    resources: { title: 'Pusat Materi Siaga', desc: 'Daftar panduan keselamatan, tas siaga, dan materi edukasi.', group: 'Siaga', btn: 'Simpan Materi Siaga' },
};

const meta = computed(() => moduleMeta[props.moduleKey] || { title: props.moduleKey, desc: 'Modul operasional YOTA HUB.', group: 'Operasi HUB', btn: 'Simpan Data' });

const searchQuery = ref('');
const statusFilter = ref('all');
const viewMode = ref('table');
const modalOpen = ref(false);
const builderStep = ref(1);

const eventForm = reactive({
    title: '',
    category: 'Volunteer',
    division: 'Youth Development',
    location_name: '',
    capacity: 100,
    description: '',
    is_online: false,
    selection_mode: 'manual',
    xp_reward: 100,
    badge_name: 'Kontributor Aktif',
    banner: null,
});

const eventBannerPreview = ref('');
const eventBannerDimensions = ref('');

const handleProgramBanner = (event, target = 'event') => {
    const file = event.target.files?.[0];
    if (!file) return;
    if (target === 'event') {
        eventForm.banner = file;
    } else {
        contextForm.banner = file;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
        const src = String(e.target?.result || '');
        if (target === 'event') eventBannerPreview.value = src;
        else contextBannerPreview.value = src;
        const img = new Image();
        img.onload = () => {
            const dim = `${img.naturalWidth} x ${img.naturalHeight} px`;
            if (target === 'event') eventBannerDimensions.value = dim;
            else contextBannerDimensions.value = dim;
        };
        img.src = src;
    };
    reader.readAsDataURL(file);
};

const bannerForm = reactive({
    title: '',
    subtitle: '',
    cta_label: 'Lihat Detail',
    cta_url: '/kegiatan',
    image: null,
});

const bannerPreview = ref('');
const bannerDimensions = ref('');

const handleBannerImage = (event) => {
    const file = event.target.files?.[0];
    if (!file) {
        bannerForm.image = null;
        bannerPreview.value = '';
        bannerDimensions.value = '';
        return;
    }
    bannerForm.image = file;
    const reader = new FileReader();
    reader.onload = (e) => {
        const src = String(e.target?.result || '');
        bannerPreview.value = src;
        const img = new Image();
        img.onload = () => {
            bannerDimensions.value = `${img.naturalWidth} x ${img.naturalHeight} px`;
        };
        img.src = src;
    };
    reader.readAsDataURL(file);
};

const missionForm = reactive({
    title: '',
    description: '',
    xp_reward: 50,
    category: 'Siaga Harian',
});

const contextForm = reactive({
    title: '',
    subType: '',
    reference: '',
    quotaOrStock: 50,
    description: '',
    banner: null,
});

const contextBannerPreview = ref('');
const contextBannerDimensions = ref('');

watch(() => props.moduleKey, () => {
    builderStep.value = 1;
    modalOpen.value = false;
});

onMounted(() => {
    if (typeof window !== 'undefined') {
        const params = new URLSearchParams(window.location.search);
        if (params.get('create') === '1' && props.moduleKey !== 'applications' && props.moduleKey !== 'moderation') {
            modalOpen.value = true;
        }
    }
});

const items = computed(() => {
    if (props.moduleKey === 'events' || props.moduleKey === 'challenges' || props.moduleKey === 'certificates') {
        return props.programs.map((p) => ({
            id: p.id,
            title: p.title,
            subtitle: `${p.category} · ${p.division}`,
            meta: `${p.applicants || 0} / ${p.capacity || 100} peserta`,
            status: p.status || 'draft',
            raw: p,
        }));
    }
    if (props.moduleKey === 'applications') {
        return props.applications.map((a) => ({
            id: a.id,
            title: a.full_name,
            subtitle: `${a.program} · ${a.region}`,
            meta: a.email,
            status: a.status || 'submitted',
            raw: a,
        }));
    }
    if (props.moduleKey === 'banners') {
        return props.banners.map((b) => ({
            id: b.id,
            title: b.title,
            subtitle: b.subtitle || 'Banner Beranda',
            meta: b.cta_url || b.target_url || '/',
            status: b.is_active ? 'active' : 'inactive',
            raw: b,
        }));
    }
    if (props.moduleKey === 'missions') {
        return props.missions.map((m) => ({
            id: m.id,
            title: m.title,
            subtitle: m.category || 'Siaga',
            meta: `${m.xp_reward || 0} XP`,
            status: m.is_active ? 'active' : 'inactive',
            raw: m,
        }));
    }
    if (props.moduleKey === 'moderation') {
        return props.reports.map((r) => ({
            id: r.id,
            title: r.reason || 'Laporan',
            subtitle: r.target_type || 'Umum',
            meta: r.created_at || '-',
            status: r.status || 'open',
            raw: r,
        }));
    }
    return props.programs.map((p) => ({
        id: p.id,
        title: p.title,
        subtitle: `${p.category || meta.value.title} · ${p.division || 'YOTA HUB'}`,
        meta: p.location_name || p.phase || 'Aktif',
        status: p.status || 'published',
        raw: p,
    }));
});

const filteredItems = computed(() => {
    return items.value.filter((it) => {
        const q = searchQuery.value.trim().toLowerCase();
        const matchQ = !q
            || String(it.title || '').toLowerCase().includes(q)
            || String(it.subtitle || '').toLowerCase().includes(q);
        const matchStatus = statusFilter.value === 'all' || it.status === statusFilter.value;
        return matchQ && matchStatus;
    });
});

const exportCsv = () => {
    const rows = [['ID', 'Judul', 'Keterangan', 'Info', 'Status']];
    filteredItems.value.forEach((it) => {
        rows.push([it.id, it.title, it.subtitle, it.meta, it.status]);
    });
    const csv = rows.map((r) => r.map((v) => `"${String(v || '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `siyota-${props.moduleKey}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};

const submitCreate = () => {
    if (props.moduleKey === 'banners') {
        if (!bannerForm.image) return;
        router.post('/admin/studio/banners', {
            title: bannerForm.title,
            subtitle: bannerForm.subtitle,
            cta_label: bannerForm.cta_label,
            cta_url: bannerForm.cta_url,
            image: bannerForm.image,
        }, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                bannerForm.title = '';
                bannerForm.subtitle = '';
                bannerForm.image = null;
                bannerPreview.value = '';
                bannerDimensions.value = '';
            },
        });
        return;
    }
    if (props.moduleKey === 'missions') {
        router.post('/admin/studio/missions', missionForm, {
            preserveScroll: true,
            onSuccess: () => { modalOpen.value = false; },
        });
        return;
    }
    if (props.moduleKey === 'events') {
        router.post('/admin/programs', {
            title: eventForm.title,
            category: eventForm.category,
            division: eventForm.division,
            location_name: eventForm.location_name,
            capacity: eventForm.capacity,
            description: eventForm.description,
            is_online: eventForm.is_online ? 1 : 0,
            ...(eventForm.banner ? { banner: eventForm.banner } : {}),
        }, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                builderStep.value = 1;
                eventForm.banner = null;
                eventBannerPreview.value = '';
                eventBannerDimensions.value = '';
            },
        });
        return;
    }

    router.post('/admin/programs', {
        title: contextForm.title,
        category: contextForm.subType || meta.value.title,
        division: meta.value.group,
        location_name: contextForm.reference || '-',
        capacity: Number(contextForm.quotaOrStock) || 100,
        description: contextForm.description,
        is_online: 1,
        ...(contextForm.banner ? { banner: contextForm.banner } : {}),
    }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            contextForm.title = '';
            contextForm.subType = '';
            contextForm.reference = '';
            contextForm.description = '';
            contextForm.banner = null;
            contextBannerPreview.value = '';
            contextBannerDimensions.value = '';
        },
    });
};

const toggleItemStatus = (item) => {
    if (props.moduleKey === 'banners') {
        router.patch(`/admin/studio/banners/${item.id}/toggle`, {}, { preserveScroll: true });
    } else if (props.moduleKey === 'missions') {
        router.patch(`/admin/studio/missions/${item.id}/toggle`, {}, { preserveScroll: true });
    } else {
        router.patch(`/admin/programs/${item.id}/status`, {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${meta.title} · SIYOTA Admin`" />

    <AdminLayout :active-page="moduleKey" :breadcrumb="`${meta.group} / ${meta.title}`">
        <div class="space-y-6">
            <AdminGuideCard
                :title="`Catatan Modul ${meta.title}`"
                :summary="meta.desc"
                :steps="[
                    { action: 'Menambah data baru', detail: 'Klik tombol + Tambah Baru di kanan atas, lalu isi formulir sesuai label yang tersedia.' },
                    { action: 'Mengubah status (Publish / Draft / Aktif)', detail: 'Klik tombol Ubah Status pada kolom Aksi di baris tabel yang ingin diubah.' },
                    { action: 'Mengunduh data ke Excel/CSV', detail: 'Gunakan kotak pencarian atau filter status terlebih dahulu, lalu klik Ekspor CSV.' }
                ]"
            />

            <div v-if="meta.sensitive && !isSuper" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                <span>Modul ini bersifat sensitif dan hanya dapat diubah oleh Super Admin.</span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">{{ meta.title }}</h1>
                    <p class="text-xs text-slate-500">{{ meta.desc }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="exportCsv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                    >
                        <Download class="h-3.5 w-3.5" />
                        <span>Ekspor CSV</span>
                    </button>
                    <button
                        v-if="moduleKey !== 'applications' && moduleKey !== 'moderation'"
                        type="button"
                        @click="modalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#0f4734] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#0b3828]"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Tambah Baru</span>
                    </button>
                </div>
            </div>

            <!-- Pratinjau Piagam jika moduleKey === 'certificates' -->
            <section v-if="moduleKey === 'certificates'" class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="mb-2 text-sm font-bold text-slate-900">Pratinjau Template Sertifikat Resmi</h2>
                <div class="rounded-xl border-2 border-dashed border-emerald-300 bg-gradient-to-br from-emerald-50 to-white p-6 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-[#0f4734]">Yayasan Yota Wujudkan Asa</p>
                    <p class="mt-2 text-lg font-bold text-slate-900">SERTIFIKAT PENGHARGAAN RELAWAN</p>
                    <p class="mt-1 text-xs text-slate-600">Variabel dinamis: [Nama Peserta] · [Nama Kegiatan] · [Tanggal] · [Nomor Unik & QR]</p>
                </div>
            </section>

            <!-- Filter & Tabel/Kartu -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative">
                            <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari data..."
                                class="rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-xs focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <select v-model="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                            <option value="all">Semua Status</option>
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="submitted">Submitted</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1 rounded-xl border border-slate-200 p-1">
                        <button
                            type="button"
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-[#0f4734] text-white' : 'text-slate-600'"
                            class="rounded-lg p-1.5"
                        >
                            <List class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'grid'"
                            :class="viewMode === 'grid' ? 'bg-[#0f4734] text-white' : 'text-slate-600'"
                            class="rounded-lg p-1.5"
                        >
                            <LayoutGrid class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div v-if="filteredItems.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada data pada modul {{ meta.title }}. Klik tombol <strong>+ Tambah Baru</strong> di atas untuk menambahkan.
                </div>

                <div v-else-if="viewMode === 'table'" class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="pb-2.5 font-semibold">Judul</th>
                                <th class="pb-2.5 font-semibold">Kategori / Divisi</th>
                                <th class="pb-2.5 font-semibold">Informasi</th>
                                <th class="pb-2.5 font-semibold">Status</th>
                                <th class="pb-2.5 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in filteredItems" :key="item.id">
                                <td class="py-3 font-semibold text-slate-900">{{ item.title }}</td>
                                <td class="py-3 text-slate-600">{{ item.subtitle }}</td>
                                <td class="py-3 text-slate-500">{{ item.meta }}</td>
                                <td class="py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ item.status }}</span>
                                </td>
                                <td class="py-3 text-right">
                                    <button
                                        type="button"
                                        @click="toggleItemStatus(item)"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                                    >
                                        Ubah Status
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="item in filteredItems" :key="item.id" class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">{{ item.status }}</span>
                            <span class="text-[11px] text-slate-500">{{ item.meta }}</span>
                        </div>
                        <p class="mt-2 text-sm font-bold text-slate-900">{{ item.title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ item.subtitle }}</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Formulir Kontekstual per Modul -->
        <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah {{ meta.title }}</h3>
                        <p class="text-[11px] text-slate-500">{{ meta.desc }}</p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- 1. Banner Promosi -->
                <form v-if="moduleKey === 'banners'" @submit.prevent="submitCreate" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Judul Banner *</label>
                        <input v-model="bannerForm.title" type="text" required placeholder="Contoh: Rekrutmen Relawan Siaga 2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Deskripsi Singkat</label>
                        <input v-model="bannerForm.subtitle" type="text" placeholder="Kalimat ajakan singkat untuk peserta" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Teks Tombol *</label>
                            <input v-model="bannerForm.cta_label" type="text" required placeholder="Lihat Detail" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tautan Tujuan *</label>
                            <input v-model="bannerForm.cta_url" type="text" required placeholder="/kegiatan" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Gambar Banner * (Wajib)</label>
                        <div class="rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 p-3 space-y-2">
                            <p class="text-[11px] font-semibold text-[#0f4734]">
                                Ukuran Rekomendasi: <span class="font-mono">1200 x 400 px</span> (Rasio <span class="font-mono">3:1</span> Landscape) · HD: <span class="font-mono">1440 x 480 px</span>
                            </p>
                            <p class="text-[11px] text-slate-600">Format: JPG, PNG, atau WEBP · Maksimal 5 MB.</p>
                            <input
                                type="file"
                                required
                                accept="image/jpeg,image/png,image/webp"
                                @change="handleBannerImage"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0f4734] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#0b3828]"
                            />
                            <div v-if="bannerPreview" class="pt-1 space-y-1">
                                <img :src="bannerPreview" alt="Preview Banner" class="h-24 w-full rounded-lg object-cover border border-slate-200" />
                                <p v-if="bannerDimensions" class="text-[11px] font-semibold text-slate-700">
                                    Dimensi terdeteksi: <span class="font-mono text-[#0f4734]">{{ bannerDimensions }}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <button
                        type="submit"
                        :disabled="!bannerForm.image"
                        class="w-full rounded-xl bg-[#0f4734] py-2.5 text-xs font-semibold text-white hover:bg-[#0b3828] disabled:opacity-50"
                    >
                        {{ meta.btn }}
                    </button>
                </form>

                <!-- 2. Siaga Mission Studio -->
                <form v-else-if="moduleKey === 'missions'" @submit.prevent="submitCreate" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Judul Misi Harian *</label>
                        <input v-model="missionForm.title" type="text" required placeholder="Contoh: Cek Kelengkapan Tas Siaga Keluarga" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori Misi</label>
                            <select v-model="missionForm.category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                <option value="Siaga Harian">Siaga Harian</option>
                                <option value="Tas Siaga">Tas Siaga</option>
                                <option value="P3K & Evakuasi">P3K & Evakuasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Bonus XP</label>
                            <input v-model.number="missionForm.xp_reward" type="number" min="5" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Instruksi Pengerjaan</label>
                        <textarea v-model="missionForm.description" rows="3" placeholder="Jelaskan langkah yang harus dilakukan peserta..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-[#0f4734] py-2.5 text-xs font-semibold text-white hover:bg-[#0b3828]">{{ meta.btn }}</button>
                </form>

                <!-- 3. Kegiatan & Event (Builder 4 Langkah Jelas) -->
                <form v-else-if="moduleKey === 'events'" @submit.prevent="submitCreate" class="space-y-4">
                    <div class="grid grid-cols-4 gap-1.5">
                        <button
                            v-for="(label, idx) in ['1. Identitas', '2. Lokasi', '3. Seleksi', '4. Selesai']"
                            :key="idx"
                            type="button"
                            @click="builderStep = idx + 1"
                            :class="builderStep === idx + 1 ? 'bg-[#0f4734] text-white' : 'bg-slate-100 text-slate-600'"
                            class="rounded-lg py-1.5 text-[11px] font-semibold transition"
                        >
                            {{ label }}
                        </button>
                    </div>

                    <div v-if="builderStep === 1" class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Kegiatan / Program *</label>
                            <input v-model="eventForm.title" type="text" required placeholder="Contoh: YOTA Disaster Resilience 2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori</label>
                                <select v-model="eventForm.category" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                    <option value="Volunteer">Volunteer</option>
                                    <option value="Event">Event & Seminar</option>
                                    <option value="Pelatihan">Pelatihan / Shortcourse</option>
                                    <option value="Aksi Lapangan">Aksi Lapangan</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Divisi / Folder</label>
                                <select v-model="eventForm.division" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                    <option value="Youth Development">Youth Development</option>
                                    <option value="Environmental Conservation">Environmental Conservation</option>
                                    <option value="Disaster Resilience">Disaster Resilience</option>
                                    <option value="Community Empowerment">Community Empowerment</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Banner / Gambar Sampul Kegiatan</label>
                            <div class="rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 p-3 space-y-1.5">
                                <p class="text-[11px] font-semibold text-[#0f4734]">
                                    Rekomendasi: <span class="font-mono">1200 x 630 px</span> (Rasio <span class="font-mono">16:9</span>) · Maks 5 MB
                                </p>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="handleProgramBanner($event, 'event')"
                                    class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0f4734] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                                />
                                <div v-if="eventBannerPreview" class="pt-1 space-y-1">
                                    <img :src="eventBannerPreview" alt="Preview" class="h-20 w-full rounded-lg object-cover border border-slate-200" />
                                    <p v-if="eventBannerDimensions" class="text-[11px] font-semibold text-slate-700">
                                        Dimensi: <span class="font-mono text-[#0f4734]">{{ eventBannerDimensions }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else-if="builderStep === 2" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Lokasi Kegiatan</label>
                                <input v-model="eventForm.location_name" type="text" placeholder="Contoh: Baleendah, Bandung" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Kuota Peserta</label>
                                <input v-model.number="eventForm.capacity" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input v-model="eventForm.is_online" type="checkbox" class="rounded border-slate-300 text-[#0f4734]" />
                            <span>Kegiatan dilaksanakan secara Online / Hybrid</span>
                        </label>
                    </div>

                    <div v-else-if="builderStep === 3" class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Mode Seleksi Peserta</label>
                            <select v-model="eventForm.selection_mode" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                <option value="manual">Seleksi Manual oleh Admin</option>
                                <option value="auto">Langsung Diterima (Otomatis)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Deskripsi Singkat Kegiatan</label>
                            <textarea v-model="eventForm.description" rows="3" placeholder="Tuliskan tujuan dan informasi penting kegiatan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <div v-else class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-slate-700 space-y-1">
                        <p class="font-bold text-[#0f4734]">Ringkasan Kegiatan Baru:</p>
                        <p>Nama: <strong>{{ eventForm.title || '(Belum diisi)' }}</strong></p>
                        <p>Kategori & Divisi: {{ eventForm.category }} · {{ eventForm.division }}</p>
                        <p>Lokasi & Kuota: {{ eventForm.location_name || 'Online' }} · {{ eventForm.capacity }} peserta</p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2">
                        <button
                            v-if="builderStep > 1"
                            type="button"
                            @click="builderStep--"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700"
                        >
                            Sebelumnya
                        </button>
                        <span v-else />
                        <button
                            v-if="builderStep < 4"
                            type="button"
                            @click="builderStep++"
                            class="rounded-xl bg-[#0f4734] px-4 py-2 text-xs font-semibold text-white"
                        >
                            Lanjut
                        </button>
                        <button
                            v-else
                            type="submit"
                            class="rounded-xl bg-[#0f4734] px-5 py-2 text-xs font-semibold text-white"
                        >
                            {{ meta.btn }}
                        </button>
                    </div>
                </form>

                <!-- 4. Formulir Kontekstual untuk Modul Lain (Materi Siaga, Challenge, Reward, Mitra, Ide, dll.) -->
                <form v-else @submit.prevent="submitCreate" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">
                            {{ moduleKey === 'resources' ? 'Judul Materi / Panduan Siaga *' : (moduleKey === 'rewards' ? 'Nama Hadiah / Voucher *' : (moduleKey === 'partners' ? 'Nama Organisasi Mitra / Sponsor *' : `Judul ${meta.title} *`)) }}
                        </label>
                        <input
                            v-model="contextForm.title"
                            type="text"
                            required
                            :placeholder="moduleKey === 'resources' ? 'Contoh: Panduan Isi Tas Siaga Bencana' : (moduleKey === 'rewards' ? 'Contoh: Voucher Kelas YOTA EDU' : 'Tuliskan judul di sini...')"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">
                                {{ moduleKey === 'resources' ? 'Topik Materi' : (moduleKey === 'rewards' ? 'Jenis Hadiah' : 'Kategori / Tipe') }}
                            </label>
                            <input
                                v-model="contextForm.subType"
                                type="text"
                                :placeholder="moduleKey === 'resources' ? 'Gempa / Banjir / P3K' : (moduleKey === 'rewards' ? 'Voucher / Merchandise' : 'Umum')"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">
                                {{ moduleKey === 'rewards' ? 'Stok / Kuota' : 'Target / Kuota' }}
                            </label>
                            <input v-model.number="contextForm.quotaOrStock" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">
                            {{ moduleKey === 'resources' ? 'Tautan Dokumen / Video (Opsional)' : 'Tautan / Referensi (Opsional)' }}
                        </label>
                        <input v-model="contextForm.reference" type="text" placeholder="https://..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan / Isi Ringkas</label>
                        <textarea v-model="contextForm.description" rows="3" placeholder="Tuliskan penjelasan lengkap di sini..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Banner / Gambar Sampul</label>
                        <div class="rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 p-3 space-y-1.5">
                            <p class="text-[11px] font-semibold text-[#0f4734]">
                                Rekomendasi: <span class="font-mono">1200 x 630 px</span> (Rasio <span class="font-mono">16:9</span>) · Maks 5 MB
                            </p>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="handleProgramBanner($event, 'context')"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0f4734] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                            />
                            <div v-if="contextBannerPreview" class="pt-1 space-y-1">
                                <img :src="contextBannerPreview" alt="Preview" class="h-20 w-full rounded-lg object-cover border border-slate-200" />
                                <p v-if="contextBannerDimensions" class="text-[11px] font-semibold text-slate-700">
                                    Dimensi: <span class="font-mono text-[#0f4734]">{{ contextBannerDimensions }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#0f4734] py-2.5 text-xs font-semibold text-white hover:bg-[#0b3828]">
                        {{ meta.btn }}
                    </button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
