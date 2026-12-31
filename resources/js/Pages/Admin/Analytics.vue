<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { BarChart3, CheckCircle2, Users } from 'lucide-vue-next';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    programs: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
    registrationsList: { type: Array, default: () => [] },
});

const checkedInCount = computed(() => props.registrationsList.filter((r) => Boolean(r.checked_in_at)).length);
const approvedApps = computed(() => props.applications.filter((a) => a.status === 'approved').length);
const divisionBreakdown = computed(() => {
    const map = {};
    props.programs.forEach((p) => {
        const div = p.division || 'Umum';
        map[div] = (map[div] || 0) + 1;
    });
    return Object.entries(map).map(([name, count]) => ({ name, count }));
});
</script>

<template>
    <Head title="Insight & Laporan · SIYOTA Admin" />

    <AdminLayout active-page="analytics" breadcrumb="Kontrol / Insight & Laporan">
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Insight & Laporan Agregat</h1>
                <p class="text-xs text-slate-500">Ringkasan partisipasi, tingkat kehadiran presensi, dan sebaran program per divisi.</p>
            </div>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Total Peserta Terdaftar</span>
                        <Users class="h-4 w-4 text-[#0f4734]" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.participants ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ approvedApps }} pengajuan disetujui</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Presensi Terverifikasi</span>
                        <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ checkedInCount }}</p>
                    <p class="mt-1 text-xs text-slate-500">Dari {{ registrationsList.length }} tiket terbaru</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Program Berjalan</span>
                        <BarChart3 class="h-4 w-4 text-[#0f4734]" />
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ stats.active_programs ?? 0 }}</p>
                    <p class="mt-1 text-xs text-slate-500">Total {{ stats.total_programs ?? 0 }} program</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="mb-4 text-sm font-bold text-slate-900">Sebaran Program per Divisi</h2>
                <div v-if="divisionBreakdown.length === 0" class="text-xs text-slate-500">Belum ada data program.</div>
                <div v-else class="space-y-3">
                    <div v-for="d in divisionBreakdown" :key="d.name" class="space-y-1">
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-700">
                            <span>{{ d.name }}</span>
                            <span>{{ d.count }} program</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-[#0f4734]"
                                :style="{ width: `${Math.min(100, Math.max(12, (d.count / Math.max(1, programs.length)) * 100))}%` }"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
