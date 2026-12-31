<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import { CheckCircle2, Clock, ShieldAlert, XCircle } from 'lucide-vue-next';

const props = defineProps({
    applications: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
});

const selectedIds = ref([]);
const statusFilter = ref('submitted');

const filteredApps = computed(() => {
    if (statusFilter.value === 'all') return props.applications;
    return props.applications.filter((a) => a.status === statusFilter.value);
});

const toggleSelect = (id) => {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    } else {
        selectedIds.value.push(id);
    }
};

const runBulkAction = (action, ids = selectedIds.value) => {
    if (!ids.length) return;
    router.post(
        '/admin/people/bulk',
        { ids, action },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
            },
        }
    );
};

const resolveReport = (reportId, resolution = 'resolved') => {
    router.patch(`/admin/reports/${reportId}/resolve`, { status: resolution }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Pusat Persetujuan · SIYOTA Admin" />

    <AdminLayout active-page="approvals" breadcrumb="Kontrol / Pusat Persetujuan">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Halaman Pusat Persetujuan"
                summary="Semua pendaftar baru yang menunggu verifikasi dan laporan moderasi terkumpul di sini."
                :steps="[
                    { action: 'Setujui / Tolak satu per satu', detail: 'Klik tombol Setujui atau Tolak langsung di sebelah kanan nama pendaftar.' },
                    { action: 'Proses banyak pendaftar sekaligus', detail: 'Centang kotak di kiri beberapa pendaftar, lalu klik Loloskan atau Tolak di pojok kanan atas.' },
                    { action: 'Tindak lanjuti laporan', detail: 'Pada bagian bawah, klik Tandai Selesai setelah laporan konten/pengguna ditangani.' }
                ]"
            />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Pusat Persetujuan</h1>
                    <p class="text-xs text-slate-500">Verifikasi pengajuan keanggotaan, seleksi relawan, dan tindak lanjut laporan moderasi.</p>
                </div>
                <div v-if="selectedIds.length > 0" class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="runBulkAction('approve')"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#0f4734] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#0b3828]"
                    >
                        <CheckCircle2 class="h-3.5 w-3.5" />
                        <span>Loloskan ({{ selectedIds.length }})</span>
                    </button>
                    <button
                        type="button"
                        @click="runBulkAction('reject')"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-700"
                    >
                        <XCircle class="h-3.5 w-3.5" />
                        <span>Tolak ({{ selectedIds.length }})</span>
                    </button>
                </div>
            </div>

            <!-- Pengajuan Pendaftaran -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 text-amber-600" />
                        <h2 class="text-sm font-bold text-slate-900">Antrean Pendaftaran & Seleksi</h2>
                    </div>
                    <select v-model="statusFilter" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <option value="submitted">Menunggu Review</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                        <option value="all">Semua Status</option>
                    </select>
                </div>

                <div v-if="filteredApps.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Tidak ada pengajuan pada filter status ini.
                </div>

                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="app in filteredApps"
                        :key="app.id"
                        class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-start gap-3">
                            <input
                                type="checkbox"
                                :checked="selectedIds.includes(app.id)"
                                @change="toggleSelect(app.id)"
                                class="mt-1 rounded border-slate-300 text-[#0f4734]"
                            />
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ app.full_name }}</p>
                                <p class="text-xs text-slate-500">{{ app.email }} · {{ app.program }} · {{ app.region }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="runBulkAction('approve', [app.id])"
                                class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                            >
                                Setujui
                            </button>
                            <button
                                type="button"
                                @click="runBulkAction('reject', [app.id])"
                                class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Laporan Moderasi -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-2">
                    <ShieldAlert class="h-4 w-4 text-rose-600" />
                    <h2 class="text-sm font-bold text-slate-900">Laporan Moderasi Ruang</h2>
                </div>
                <div v-if="reports.length === 0" class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                    Belum ada laporan masuk.
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="rep in reports" :key="rep.id" class="flex items-center justify-between py-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ rep.reason || 'Laporan Konten' }}</p>
                            <p class="text-xs text-slate-500">{{ rep.target_type || 'Umum' }} · Status: {{ rep.status || 'open' }}</p>
                        </div>
                        <button
                            v-if="(rep.status || 'open') === 'open'"
                            type="button"
                            @click="resolveReport(rep.id, 'resolved')"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                        >
                            Tandai Selesai
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
