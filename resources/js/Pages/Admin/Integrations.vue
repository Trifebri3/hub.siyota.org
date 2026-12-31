<script setup>
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import { CheckCircle2, RefreshCw, Sliders, Waypoints } from 'lucide-vue-next';

const props = defineProps({
    ecosystemStats: { type: Object, default: () => ({}) },
    featureToggles: { type: Array, default: () => [] },
    programs: { type: Array, default: () => [] },
});

const reconcileAll = () => {
    router.post('/admin/integrations/reconcile', {}, { preserveScroll: true });
};

const toggleFeature = (key) => {
    router.patch(`/admin/features/${key}/toggle`, {}, { preserveScroll: true });
};

const toggleIntegration = (program, field) => {
    const payload = {
        ...program.integration,
        [field]: !program.integration?.[field],
    };
    router.patch(`/admin/programs/${program.id}/integration`, payload, { preserveScroll: true });
};
</script>

<template>
    <Head title="Integrasi Eksternal · SIYOTA Super Admin" />

    <AdminLayout active-page="integrations" breadcrumb="Kontrol / Integrasi Eksternal">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Halaman Integrasi Eksternal"
                summary="Kontrol koneksi data antara YOTA HUB dengan SIYOTA ID, YOTA OS, dan YOTA EDU, serta saklar fitur global."
                :steps="[
                    { action: 'Matikan / Nyalakan fitur publik HUB', detail: 'Klik tombol Aktif / Nonaktif pada Global Feature Control sesuai kebutuhan.' },
                    { action: 'Hubungkan program ke OS atau EDU', detail: 'Klik tombol OS atau EDU di baris program pada bagian bawah untuk menyalakan/memutuskan sinkronisasi.' },
                    { action: 'Sinkronisasi manual darurat', detail: 'Klik Rekonsiliasi Sync Sekarang di kanan atas jika ada antrean data yang tertunda.' }
                ]"
            />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">SIYOTA Integration Center</h1>
                    <p class="text-xs text-slate-500">Pantau koneksi SIYOTA ID, YOTA OS, YOTA EDU, dan kontrol fitur global platform.</p>
                </div>
                <button
                    type="button"
                    @click="reconcileAll"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#0f4734] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0b3828]"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Rekonsiliasi Sync Sekarang</span>
                </button>
            </div>

            <!-- Status Platform -->
            <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-900">SIYOTA ID</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                            <CheckCircle2 class="h-3 w-3" /> Connected
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ ecosystemStats.id_synced ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Identitas pengguna tersinkronisasi</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-900">YOTA OS (os.siyota.or.id)</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                            <CheckCircle2 class="h-3 w-3" /> Connected
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ ecosystemStats.os_synced ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Event operasional & proyek diterima</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-900">YOTA EDU (edu.siyota.or.id)</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                            <CheckCircle2 class="h-3 w-3" /> Connected
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ ecosystemStats.edu_synced ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Progres shortcourse & kompetensi</p>
                </div>
            </section>

            <!-- Global Feature Control -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-2">
                    <Sliders class="h-4 w-4 text-[#0f4734]" />
                    <h2 class="text-sm font-bold text-slate-900">Global Feature Control</h2>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="ft in featureToggles"
                        :key="ft.key"
                        class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3"
                    >
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ ft.name }}</p>
                            <p class="text-[11px] text-slate-500">{{ ft.key }}</p>
                        </div>
                        <button
                            type="button"
                            @click="toggleFeature(ft.key)"
                            :class="ft.is_enabled ? 'bg-[#0f4734] text-white' : 'bg-slate-200 text-slate-700'"
                            class="rounded-full px-3 py-1 text-[11px] font-semibold transition"
                        >
                            {{ ft.is_enabled ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- Program Integration Mapping -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-2">
                    <Waypoints class="h-4 w-4 text-[#0f4734]" />
                    <h2 class="text-sm font-bold text-slate-900">Koneksi Program ke YOTA OS & EDU</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="p in programs" :key="p.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ p.title }}</p>
                            <p class="text-[11px] text-slate-500">{{ p.division }} · {{ p.category }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="toggleIntegration(p, 'os_connected')"
                                :class="p.integration?.os_connected ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600'"
                                class="rounded-lg border px-3 py-1 text-[11px] font-semibold"
                            >
                                OS {{ p.integration?.os_connected ? 'Terhubung' : 'Putus' }}
                            </button>
                            <button
                                type="button"
                                @click="toggleIntegration(p, 'edu_connected')"
                                :class="p.integration?.edu_connected ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-slate-200 text-slate-600'"
                                class="rounded-lg border px-3 py-1 text-[11px] font-semibold"
                            >
                                EDU {{ p.integration?.edu_connected ? 'Terhubung' : 'Putus' }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
