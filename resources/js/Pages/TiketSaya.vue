<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import { Calendar, CheckCircle2, Compass, MapPin, QrCode, Ticket, XCircle } from 'lucide-vue-next';

const props = defineProps({
    registrations: { type: Array, default: () => [] },
});

const activeTab = ref('semua');

const filteredRegistrations = computed(() => {
    if (activeTab.value === 'semua') return props.registrations;
    if (activeTab.value === 'aktif') return props.registrations.filter((r) => r.status === 'registered');
    if (activeTab.value === 'hadir') return props.registrations.filter((r) => r.status === 'checked_in');
    return props.registrations.filter((r) => r.status === 'cancelled');
});

const formatDateTime = (iso) => {
    if (!iso) return 'Jadwal menyusul';
    return new Date(iso).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }) + ' WIB';
};

const statusLabel = (status) => {
    if (status === 'checked_in') return 'Sudah Check-in';
    if (status === 'cancelled') return 'Dibatalkan';
    return 'Tiket Aktif';
};

const statusClass = (status) => {
    if (status === 'checked_in') return 'bg-[#E8EFEC] text-[#17644E]';
    if (status === 'cancelled') return 'bg-rose-50 text-rose-700';
    return 'bg-[#F7F3EA] text-[#A17B3D]';
};

const checkIn = (eventId) => {
    router.post(`/kegiatan/${eventId}/checkin`, {}, { preserveScroll: true });
};

const cancelRegistration = (eventId) => {
    router.delete(`/kegiatan/${eventId}/daftar`, { preserveScroll: true });
};
</script>

<template>
    <HubLayout :show-rail="true">
        <Head title="Tiket Saya — YOTA HUB" />

        <div class="space-y-6">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B6D6A] mb-1">
                    Akses Cepat / Tiket Saya
                </div>
                <div class="rounded-[14px] bg-[#163A35] text-white p-6 sm:p-7 space-y-2">
                    <span class="px-2.5 py-0.5 rounded-[7px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                        E-TICKET &amp; PRESENSI KEGIATAN
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight">Tiket Kegiatan &amp; QR Check-in</h1>
                    <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-2xl">
                        Kelola tiket pendaftaran kegiatanmu, lakukan check-in kehadiran, dan pantau riwayat partisipasimu di YOTA HUB.
                    </p>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="tab in [
                        { key: 'semua', label: `Semua (${registrations.length})` },
                        { key: 'aktif', label: 'Tiket Aktif' },
                        { key: 'hadir', label: 'Sudah Hadir' },
                        { key: 'batal', label: 'Dibatalkan' },
                    ]"
                    :key="tab.key"
                    type="button"
                    @click="activeTab = tab.key"
                    class="px-3.5 py-2 rounded-[8px] text-xs font-semibold border transition"
                    :class="activeTab === tab.key
                        ? 'bg-[#163A35] text-white border-[#163A35]'
                        : 'bg-white text-[#42584E] border-[#D8E0DD] hover:border-[#17644E]'"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Daftar Tiket -->
            <div v-if="filteredRegistrations.length" class="grid gap-3.5">
                <div
                    v-for="reg in filteredRegistrations"
                    :key="reg.id"
                    class="rounded-[13px] bg-white border border-[#D8E0DD] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                    <div class="space-y-2 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-[6px] text-[10px] font-bold uppercase tracking-wider" :class="statusClass(reg.status)">
                                {{ statusLabel(reg.status) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-[6px] bg-[#EEF3F0] text-[#163A35] text-[10px] font-mono font-bold">
                                {{ reg.ticket_code }}
                            </span>
                            <span v-if="reg.event.category" class="text-[11px] font-semibold text-[#5B6D6A]">
                                · {{ reg.event.category }}
                            </span>
                        </div>

                        <h2 class="text-base font-extrabold text-[#182B2A] truncate">{{ reg.event.title }}</h2>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#5B6D6A]">
                            <span class="inline-flex items-center gap-1.5">
                                <Calendar class="w-3.5 h-3.5 text-[#17644E]" />
                                {{ formatDateTime(reg.event.starts_at) }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <MapPin class="w-3.5 h-3.5 text-[#17644E]" />
                                {{ reg.event.is_online ? 'Online · Daring' : (reg.event.location_name || 'Lokasi menyusul') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            v-if="reg.status === 'registered'"
                            type="button"
                            @click="checkIn(reg.event.id)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition"
                        >
                            <QrCode class="w-3.5 h-3.5" /> Check-in Hadir
                        </button>
                        <button
                            v-if="reg.status === 'registered'"
                            type="button"
                            @click="cancelRegistration(reg.event.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-[8px] border border-[#D8E0DD] hover:border-rose-300 text-rose-700 text-xs font-semibold transition"
                        >
                            <XCircle class="w-3.5 h-3.5" /> Batalkan
                        </button>
                        <span
                            v-if="reg.status === 'checked_in'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-[8px] bg-[#E8EFEC] text-[#17644E] text-xs font-bold"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" /> Terverifikasi
                        </span>
                    </div>
                </div>
            </div>

            <div v-else class="rounded-[14px] bg-white border border-dashed border-[#CBD7D0] p-8 text-center space-y-3">
                <div class="w-12 h-12 rounded-[10px] bg-[#E8EFEC] text-[#17644E] grid place-items-center mx-auto">
                    <Ticket class="w-6 h-6" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-sm font-extrabold text-[#182B2A]">Belum ada tiket di kategori ini</h2>
                    <p class="text-xs text-[#5B6D6A] max-w-md mx-auto">
                        Daftar ke kegiatan volunteer, seminar, atau lomba di menu Jelajah untuk mendapatkan tiket elektronikmu.
                    </p>
                </div>
                <Link
                    href="/kegiatan"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition"
                >
                    <Compass class="w-4 h-4" /> Jelajahi Kegiatan
                </Link>
            </div>
        </div>
    </HubLayout>
</template>
