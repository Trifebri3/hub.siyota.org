<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import {
    Camera,
    CameraOff,
    CheckCircle2,
    LayoutGrid,
    List,
    QrCode,
    Search,
    UserCheck,
} from 'lucide-vue-next';

const props = defineProps({
    programs: { type: Array, default: () => [] },
    registrationsList: { type: Array, default: () => [] },
});

const selectedEventId = ref(props.programs[0]?.id || '');
const checkpoint = ref('01 Check-in');
const manualCode = ref('');
const searchQuery = ref('');
const viewMode = ref('table');
const scanStatus = ref('');
const scanError = ref('');

// Camera QR scanner state
const videoEl = ref(null);
const cameraActive = ref(false);
const cameraSupported = ref(typeof window !== 'undefined' && 'mediaDevices' in navigator);
let mediaStream = null;
let scanTimer = null;

const stopCamera = () => {
    if (scanTimer) {
        clearInterval(scanTimer);
        scanTimer = null;
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
    }
    cameraActive.value = false;
};

const submitQrToken = (token) => {
    const cleaned = String(token || '').trim();
    if (!cleaned) return;
    scanError.value = '';
    scanStatus.value = `Memproses kode ${cleaned}...`;

    router.post(
        '/admin/registrations/scan-qr',
        { qr_token: cleaned, checkpoint: checkpoint.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                scanStatus.value = `Check-in berhasil untuk ${cleaned} (${checkpoint.value}).`;
                manualCode.value = '';
            },
            onError: (errors) => {
                scanStatus.value = '';
                scanError.value = errors.qr_token || 'Kode QR atau tiket tidak ditemukan.';
            },
        }
    );
};

const startCamera = async () => {
    scanError.value = '';
    scanStatus.value = '';
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });
        cameraActive.value = true;
        setTimeout(() => {
            if (videoEl.value) {
                videoEl.value.srcObject = mediaStream;
                videoEl.value.play().catch(() => {});
            }
        }, 50);

        if ('BarcodeDetector' in window) {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            scanTimer = setInterval(async () => {
                if (!videoEl.value || videoEl.value.readyState < 2) return;
                try {
                    const codes = await detector.detect(videoEl.value);
                    if (codes.length > 0 && codes[0].rawValue) {
                        const detected = codes[0].rawValue;
                        stopCamera();
                        submitQrToken(detected);
                    }
                } catch {
                    // Abaikan frame yang gagal didekode
                }
            }, 600);
        } else {
            scanStatus.value = 'Kamera aktif. Gunakan input kode tiket jika browser belum mendukung BarcodeDetector.';
        }
    } catch {
        scanError.value = 'Izin kamera ditolak atau perangkat kamera tidak tersedia.';
        stopCamera();
    }
};

onBeforeUnmount(() => {
    stopCamera();
});

const toggleCheckin = (reg) => {
    router.patch(`/admin/registrations/${reg.id}/checkin`, {}, { preserveScroll: true });
};

const filteredRegistrations = computed(() => {
    return props.registrationsList.filter((r) => {
        const matchEvent = !selectedEventId.value || String(r.event_id) === String(selectedEventId.value);
        const q = searchQuery.value.trim().toLowerCase();
        const matchQuery = !q
            || String(r.ticket_code || '').toLowerCase().includes(q)
            || String(r.core_user_id || '').toLowerCase().includes(q)
            || String(r.event_title || '').toLowerCase().includes(q);
        return matchEvent && matchQuery;
    });
});
</script>

<template>
    <Head title="Scanner Presensi · SIYOTA Admin" />

    <AdminLayout active-page="attendance" breadcrumb="Operasi HUB / Scanner Presensi">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Halaman Scanner Presensi"
                summary="Gunakan kamera perangkat untuk scan QR tiket peserta atau ketik kode tiket secara manual saat acara berlangsung."
                :steps="[
                    { action: 'Pilih jenis checkpoint dulu', detail: 'Di pojok kanan atas, pilih 01 Check-in untuk datang atau 02 Check-out untuk pulang.' },
                    { action: 'Scan dengan kamera', detail: 'Klik Buka Kamera, arahkan ke QR tiket peserta. Sistem otomatis mencatat kehadiran.' },
                    { action: 'Jika kamera bermasalah', detail: 'Ketik kode tiket (contoh: YT-XXXXXXXX) pada kolom Verifikasi Kode Manual, lalu klik Validasi & Check-in Peserta.' }
                ]"
            />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Scanner Presensi Live</h1>
                    <p class="text-xs text-slate-500">Pindai QR peserta dengan kamera perangkat atau masukkan kode tiket secara manual.</p>
                </div>
                <div class="flex items-center gap-2">
                    <select v-model="checkpoint" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                        <option value="01 Check-in">01 Check-in · Aktif</option>
                        <option value="02 Check-out">02 Check-out</option>
                    </select>
                </div>
            </div>

            <!-- Grid Scanner + Input Manual -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Live Camera -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <QrCode class="h-4 w-4 text-[#0f4734]" />
                            <h2 class="text-sm font-bold text-slate-900">Kamera Scanner QR</h2>
                        </div>
                        <button
                            v-if="!cameraActive"
                            type="button"
                            :disabled="!cameraSupported"
                            @click="startCamera"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#0f4734] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#0b3828] disabled:opacity-50"
                        >
                            <Camera class="h-3.5 w-3.5" />
                            <span>Buka Kamera</span>
                        </button>
                        <button
                            v-else
                            type="button"
                            @click="stopCamera"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-rose-700"
                        >
                            <CameraOff class="h-3.5 w-3.5" />
                            <span>Matikan Kamera</span>
                        </button>
                    </div>

                    <div class="relative flex aspect-video items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-900">
                        <video v-show="cameraActive" ref="videoEl" class="h-full w-full object-cover" playsinline muted />
                        <div v-if="!cameraActive" class="px-6 text-center text-xs text-slate-300">
                            Klik tombol <strong>Buka Kamera</strong> untuk memindai QR tiket peserta secara langsung.
                        </div>
                    </div>

                    <p v-if="scanStatus" class="mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">{{ scanStatus }}</p>
                    <p v-if="scanError" class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ scanError }}</p>
                </div>

                <!-- Manual Input -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold text-slate-900">Verifikasi Kode Manual</h2>
                    <p class="mt-1 text-xs text-slate-500">Gunakan kode tiket (contoh: YT-XXXXXXXX) atau token QR jika kamera tidak tersedia.</p>

                    <form @submit.prevent="submitQrToken(manualCode)" class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Tiket / QR Token</label>
                            <input
                                v-model="manualCode"
                                type="text"
                                placeholder="YT-XXXXXXXX"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-[#0f4734] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#0b3828]"
                        >
                            Validasi & Check-in Peserta
                        </button>
                    </form>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Filter Kegiatan</label>
                        <select v-model="selectedEventId" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                            <option value="">Semua Kegiatan</option>
                            <option v-for="p in programs" :key="p.id" :value="p.id">{{ p.title }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Daftar Checkpoint Peserta -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="relative w-full max-w-xs">
                        <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari kode tiket atau ID peserta..."
                            class="w-full rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-xs focus:border-[#0f4734] focus:outline-none"
                        />
                    </div>
                    <div class="flex items-center gap-1 rounded-xl border border-slate-200 p-1">
                        <button
                            type="button"
                            @click="viewMode = 'table'"
                            :class="viewMode === 'table' ? 'bg-[#0f4734] text-white' : 'text-slate-600'"
                            class="rounded-lg p-1.5 transition"
                        >
                            <List class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'grid'"
                            :class="viewMode === 'grid' ? 'bg-[#0f4734] text-white' : 'text-slate-600'"
                            class="rounded-lg p-1.5 transition"
                        >
                            <LayoutGrid class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div v-if="filteredRegistrations.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada data peserta untuk filter yang dipilih.
                </div>

                <!-- Table -->
                <div v-else-if="viewMode === 'table'" class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="pb-2.5 font-semibold">Kode Tiket</th>
                                <th class="pb-2.5 font-semibold">Kegiatan</th>
                                <th class="pb-2.5 font-semibold">ID Peserta</th>
                                <th class="pb-2.5 font-semibold">Status</th>
                                <th class="pb-2.5 font-semibold">Waktu Check-in</th>
                                <th class="pb-2.5 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="reg in filteredRegistrations" :key="reg.id">
                                <td class="py-3 font-mono font-semibold text-slate-900">{{ reg.ticket_code }}</td>
                                <td class="py-3 text-slate-700">{{ reg.event_title }}</td>
                                <td class="py-3 text-slate-500">{{ reg.core_user_id }}</td>
                                <td class="py-3">
                                    <span
                                        :class="reg.checked_in_at ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    >
                                        {{ reg.checked_in_at ? 'Hadir' : reg.status || 'Terdaftar' }}
                                    </span>
                                </td>
                                <td class="py-3 text-slate-600">{{ reg.checked_in_at || '-' }}</td>
                                <td class="py-3 text-right">
                                    <button
                                        type="button"
                                        @click="toggleCheckin(reg)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                                    >
                                        <UserCheck class="h-3.5 w-3.5" />
                                        <span>{{ reg.checked_in_at ? 'Batalkan' : 'Check-in' }}</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Grid -->
                <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="reg in filteredRegistrations"
                        :key="reg.id"
                        class="flex flex-col justify-between rounded-xl border border-slate-200 p-4"
                    >
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-bold text-slate-900">{{ reg.ticket_code }}</span>
                                <CheckCircle2 v-if="reg.checked_in_at" class="h-4 w-4 text-emerald-600" />
                            </div>
                            <p class="mt-1 text-xs font-semibold text-slate-700">{{ reg.event_title }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">ID: {{ reg.core_user_id }}</p>
                        </div>
                        <button
                            type="button"
                            @click="toggleCheckin(reg)"
                            class="mt-3 w-full rounded-lg border border-slate-200 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                        >
                            {{ reg.checked_in_at ? `Check-in (${reg.checked_in_at})` : 'Tandai Hadir' }}
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
