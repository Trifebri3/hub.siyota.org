<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import {
    Activity,
    ArrowRight,
    CheckCircle2,
    Clock,
    Compass,
    FolderKanban,
    Layers,
    Mail,
    QrCode,
    ShieldCheck,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    workspaceMode: { type: String, default: 'admin' },
    stats: { type: Object, default: () => ({}) },
    programs: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
    ecosystemStats: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isSuper = computed(() => user.value?.is_super_admin || props.workspaceMode === 'super_admin');

const activeScope = ref('all');

const folderSummaries = [
    { key: 'green-action', name: 'Green Action', division: 'Environmental Conservation', desc: 'Aksi lingkungan, tanam pohon, bank sampah, dan pelestarian alam.', color: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    { key: 'youth-innovation', name: 'Youth Innovation', division: 'Youth Development', desc: 'Inovasi sosial, karya muda, teknologi terapan, dan kompetisi ide.', color: 'bg-sky-50 text-sky-700 border-sky-200' },
    { key: 'yota-siaga', name: 'YOTA Siaga', division: 'Disaster Resilience', desc: 'Kesiapsiagaan bencana, misi harian relawan, dan respons cepat.', color: 'bg-amber-50 text-amber-700 border-amber-200' },
    { key: 'hub-public', name: 'HUB Public', division: 'Community Empowerment', desc: 'Kampanye publik, banner beranda, mitra, dan katalog ekosistem.', color: 'bg-slate-50 text-slate-700 border-slate-200' },
];

const filteredPrograms = computed(() => {
    if (activeScope.value === 'all') return props.programs;
    const match = folderSummaries.find((f) => f.key === activeScope.value);
    if (!match) return props.programs;
    return props.programs.filter((p) => (p.division || '').toLowerCase().includes(match.division.split(' ')[0].toLowerCase()));
});

const pendingApps = computed(() => props.applications.filter((a) => a.status === 'submitted').slice(0, 5));
const openReports = computed(() => props.reports.filter((r) => (r.status || 'open') === 'open').slice(0, 5));
</script>

<template>
    <Head title="Ringkasan · SIYOTA Admin" />

    <AdminLayout active-page="dashboard" breadcrumb="Ringkasan Ekosistem">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Penggunaan Ringkasan Admin"
                summary="Halaman ini menampilkan kondisi terbaru seluruh program, pendaftar, dan sinkronisasi lintas sistem."
                :steps="[
                    { action: 'Mau buat event/volunteer baru?', detail: 'Buka menu Operasi HUB -> Kegiatan & event di sidebar kiri, lalu klik + Tambah Baru.' },
                    { action: 'Mau cek pendaftar menunggu review?', detail: 'Lihat blok Antrean Tindakan di bawah atau buka Kontrol -> Pusat persetujuan.' },
                    { action: 'Mau baca panduan lengkap semua menu?', detail: 'Klik menu Panduan Admin di sidebar kiri untuk daftar skenario lengkap.' }
                ]"
            />
            <!-- Hero -->
            <section class="rounded-2xl border border-emerald-900/15 bg-gradient-to-br from-[#0f4734] via-[#13563f] to-[#0b3325] p-6 text-white shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-100">
                            <ShieldCheck class="h-3.5 w-3.5" />
                            <span>{{ isSuper ? 'Super Admin Workspace' : 'Admin Program Workspace' }}</span>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight">Ringkasan Operasional YOTA HUB</h1>
                        <p class="max-w-2xl text-sm text-emerald-100/90">
                            Pusat kendali program, seleksi peserta, presensi lapangan, dan sinkronisasi lintas platform SIYOTA (ID, EDU, OS).
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <Link
                            href="/admin/m/attendance"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-semibold text-[#0f4734] shadow-sm transition hover:bg-emerald-50"
                        >
                            <QrCode class="h-4 w-4" />
                            <span>Buka Scanner Presensi</span>
                        </Link>
                        <Link
                            href="/admin/folders"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-white/20"
                        >
                            <FolderKanban class="h-4 w-4" />
                            <span>Folder Program</span>
                        </Link>
                        <Link
                            href="/admin/email-center"
                            class="inline-flex items-center gap-2 rounded-xl border border-lime-300/40 bg-lime-300/15 px-4 py-2.5 text-xs font-semibold text-lime-200 transition hover:bg-lime-300/25"
                        >
                            <Mail class="h-4 w-4" />
                            <span>Email Center</span>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- ScopeBar -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <Layers class="h-4 w-4 text-[#0f4734]" />
                    <span>Cakupan Folder:</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        @click="activeScope = 'all'"
                        :class="activeScope === 'all' ? 'bg-[#0f4734] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    >
                        Semua Folder
                    </button>
                    <button
                        v-for="f in folderSummaries"
                        :key="f.key"
                        type="button"
                        @click="activeScope = f.key"
                        :class="activeScope === f.key ? 'bg-[#0f4734] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    >
                        {{ f.name }}
                    </button>
                </div>
            </div>

            <!-- 4 KPI Metrics -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Program Aktif</span>
                        <Compass class="h-4 w-4 text-[#0f4734]" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.active_programs ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Dari {{ stats.total_programs ?? 0 }} total program terdaftar</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Peserta HUB</span>
                        <Users class="h-4 w-4 text-[#0f4734]" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.participants ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ stats.registrations ?? 0 }} pendaftaran kegiatan tercatat</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Antrean Persetujuan</span>
                        <Clock class="h-4 w-4 text-amber-600" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.pending_review ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Pengajuan menunggu verifikasi admin</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Komunitas Aktif</span>
                        <Activity class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.communities ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Ruang kolaborasi lintas wilayah</p>
                </div>
            </section>

            <!-- Antrean Tindakan & Akses Cepat -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Antrean Tindakan</h2>
                            <p class="text-xs text-slate-500">Pendaftaran baru dan laporan moderasi yang perlu ditindaklanjuti.</p>
                        </div>
                        <Link href="/admin/approvals" class="inline-flex items-center gap-1 text-xs font-semibold text-[#0f4734] hover:underline">
                            <span>Lihat semua</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="pendingApps.length === 0 && openReports.length === 0" class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                        Tidak ada antrean persetujuan atau laporan terbuka saat ini.
                    </div>

                    <div v-else class="space-y-2.5">
                        <div
                            v-for="app in pendingApps"
                            :key="app.id"
                            class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ app.full_name }}</p>
                                <p class="text-xs text-slate-500">{{ app.program }} · {{ app.region }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">Menunggu Review</span>
                        </div>
                        <div
                            v-for="rep in openReports"
                            :key="rep.id"
                            class="flex items-center justify-between rounded-xl border border-rose-100 bg-rose-50/60 px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Laporan: {{ rep.reason || 'Konten/Akun' }}</p>
                                <p class="text-xs text-slate-500">{{ rep.target_type || 'Umum' }}</p>
                            </div>
                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-800">Perlu Moderasi</span>
                        </div>
                    </div>
                </div>

                <!-- Akses Cepat -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-base font-bold text-slate-900">Akses Cepat</h2>
                    <p class="mb-4 text-xs text-slate-500">Pintasan menuju modul operasional utama.</p>
                    <div class="space-y-2">
                        <Link href="/admin/m/events" class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-[#0f4734] hover:text-[#0f4734]">
                            <span>Kelola Kegiatan & Event</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                        <Link href="/admin/m/applications" class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-[#0f4734] hover:text-[#0f4734]">
                            <span>Seleksi & Pendaftaran</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                        <Link href="/admin/m/attendance" class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-[#0f4734] hover:text-[#0f4734]">
                            <span>Scanner Presensi QR</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                        <Link href="/admin/m/missions" class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-[#0f4734] hover:text-[#0f4734]">
                            <span>Siaga Mission Studio</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                        <Link v-if="isSuper" href="/admin/integrations" class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-semibold text-[#0f4734] transition hover:bg-emerald-100">
                            <span>Integrasi Ekosistem (OS & EDU)</span>
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Folder Tersedia & Sinkronisasi Ekosistem -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Folder Program Tersedia</h2>
                            <p class="text-xs text-slate-500">Program dikelompokkan berdasarkan divisi dan ruang kerja.</p>
                        </div>
                        <Link href="/admin/folders" class="text-xs font-semibold text-[#0f4734] hover:underline">Buka semua folder</Link>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Link
                            v-for="folder in folderSummaries"
                            :key="folder.key"
                            :href="`/admin/folders/${folder.key}`"
                            class="group rounded-xl border border-slate-200 p-4 transition hover:border-[#0f4734] hover:shadow-sm"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-slate-900 group-hover:text-[#0f4734]">{{ folder.name }}</span>
                                <span :class="folder.color" class="rounded-full border px-2 py-0.5 text-[10px] font-semibold">{{ folder.division }}</span>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">{{ folder.desc }}</p>
                        </Link>
                    </div>
                </div>

                <!-- Sinkronisasi Ekosistem -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-base font-bold text-slate-900">Sinkronisasi Ekosistem</h2>
                    <p class="mb-4 text-xs text-slate-500">Status koneksi data lintas platform SIYOTA.</p>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                            <div>
                                <p class="text-xs font-bold text-slate-800">SIYOTA ID</p>
                                <p class="text-[11px] text-slate-500">Identitas & SSO</p>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                <CheckCircle2 class="h-3.5 w-3.5" /> {{ ecosystemStats.id_synced ?? stats.participants ?? 0 }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                            <div>
                                <p class="text-xs font-bold text-slate-800">YOTA OS</p>
                                <p class="text-[11px] text-slate-500">os.siyota.or.id</p>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                <CheckCircle2 class="h-3.5 w-3.5" /> {{ ecosystemStats.os_synced ?? 0 }} event
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                            <div>
                                <p class="text-xs font-bold text-slate-800">YOTA EDU</p>
                                <p class="text-[11px] text-slate-500">edu.siyota.or.id</p>
                            </div>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                <CheckCircle2 class="h-3.5 w-3.5" /> {{ ecosystemStats.edu_synced ?? 0 }} event
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 text-xs text-slate-500">
                        Menampilkan {{ filteredPrograms.length }} program pada cakupan aktif.
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
