<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { Check, QrCode, ShieldCheck, UserPlus, Wifi } from 'lucide-vue-next';

const props = defineProps({
    nearbyVisible: { type: Boolean, default: false },
    nearbyPeers: { type: Array, default: () => [] },
    connections: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const qrInput = ref('');

const toggleVisibility = () => {
    router.post('/temukan/visibilitas', { visible: !props.nearbyVisible }, { preserveScroll: true });
};

const submitQrToken = () => {
    if (!qrInput.value.trim()) return;
    router.post('/temukan/qr', { qr_token: qrInput.value.trim() }, {
        preserveScroll: true,
        onSuccess: () => { qrInput.value = ''; },
    });
};

const connectPeer = (coreUserId) => {
    router.post('/temukan/koneksi', { target_core_user_id: coreUserId, source: 'nearby' }, { preserveScroll: true });
};

const acceptConnection = (id) => router.post(`/temukan/koneksi/${id}/terima`, {}, { preserveScroll: true });
const blockConnection = (id) => router.post(`/temukan/koneksi/${id}/blokir`, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Temukan Kawan" />
    <HubLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Temukan Kawan YOTA</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Terhubung secara aman lewat Pindai QR YOTA ID atau aktifkan visibilitas Kawan di Sekitar (opsional).
                </p>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <!-- QR Scan Card -->
                <div class="rounded-2xl bg-white p-6 border border-slate-200/70 space-y-4">
                    <div class="h-11 w-11 rounded-xl bg-[#144D29]/10 text-[#144D29] flex items-center justify-center">
                        <QrCode class="w-6 h-6" />
                    </div>
                    <div>
                        <h2 class="font-semibold text-lg text-slate-900">Pindai QR YOTA ID</h2>
                        <p class="text-sm text-slate-600 mt-1">
                            Masukkan atau pindai token QR kawan YOTA (contoh: <code class="text-xs bg-slate-100 px-1 rounded">yota_qr_demo_000125_secure_token</code>).
                        </p>
                    </div>
                    <form v-if="user" @submit.prevent="submitQrToken" class="flex gap-2">
                        <input
                            v-model="qrInput"
                            type="text"
                            placeholder="Tempel token QR YOTA ID..."
                            class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-[#144D29] focus:outline-none"
                        />
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition shrink-0"
                        >
                            Hubungkan
                        </button>
                    </form>
                    <p v-else class="text-xs text-slate-500">Masuk dengan YOTA ID untuk memindai QR kawan.</p>
                </div>

                <!-- Opt-In Nearby Discovery -->
                <div class="rounded-2xl bg-white p-6 border border-slate-200/70 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="h-11 w-11 rounded-xl bg-[#144D29]/10 text-[#144D29] flex items-center justify-center">
                            <Wifi class="w-6 h-6" />
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-medium"
                            :class="nearbyVisible ? 'bg-emerald-100 text-[#144D29]' : 'bg-slate-100 text-slate-600'"
                        >
                            {{ nearbyVisible ? 'Terlihat di sekitar' : 'Nonaktif (Privat)' }}
                        </span>
                    </div>

                    <div>
                        <h2 class="font-semibold text-lg text-slate-900">Kawan di Sekitar</h2>
                        <p class="text-sm text-slate-600 mt-1">
                            Hanya menampilkan jarak perkiraan bagi kawan yang sama-sama menyetujui visibilitas. Dapat dimatikan kapan saja.
                        </p>
                    </div>

                    <button
                        v-if="user"
                        type="button"
                        @click="toggleVisibility"
                        class="w-full py-2.5 rounded-xl text-sm font-medium transition"
                        :class="nearbyVisible
                            ? 'border border-slate-300 text-slate-700 hover:bg-slate-50'
                            : 'bg-[#144D29] text-white hover:bg-[#0F3B1F]'"
                    >
                        {{ nearbyVisible ? 'Matikan Visibilitas Saya' : 'Tampilkan Saya di Sekitar' }}
                    </button>
                    <p v-else class="text-xs text-slate-500">Masuk dengan YOTA ID untuk menggunakan fitur Kawan di Sekitar.</p>
                </div>
            </div>

            <!-- Privacy Notice -->
            <div class="rounded-2xl bg-emerald-50/70 border border-emerald-200/70 p-4 flex items-start gap-3 text-xs text-emerald-950">
                <ShieldCheck class="w-5 h-5 text-[#144D29] shrink-0 mt-0.5" />
                <p>
                    <strong>Privasi terjaga:</strong> Fitur lokasi bersifat <em>opt-in</em>, tanpa pelacakan latar belakang, hanya menyimpan lokasi kasar sementara (kedaluwarsa otomatis 2 jam), dan tidak pernah menampilkan koordinat rumah.
                </p>
            </div>

            <!-- Nearby Results -->
            <section v-if="nearbyVisible" class="space-y-3">
                <h2 class="font-semibold text-slate-900">Kawan YOTA di Sekitarmu</h2>
                <div v-if="nearbyPeers.length" class="grid sm:grid-cols-2 gap-3">
                    <div
                        v-for="peer in nearbyPeers"
                        :key="peer.core_user_id"
                        class="rounded-2xl bg-white p-4 border border-slate-200/70 flex items-center justify-between gap-3"
                    >
                        <div>
                            <p class="font-semibold text-slate-900">{{ peer.full_name }}</p>
                            <p class="text-xs text-slate-500">{{ peer.badges.join(' · ') }} · {{ peer.approx_distance }}</p>
                        </div>
                        <button
                            type="button"
                            @click="connectPeer(peer.core_user_id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F2F5F0] text-[#144D29] text-xs font-semibold hover:bg-[#144D29] hover:text-white transition"
                        >
                            <UserPlus class="w-4 h-4" />
                            Terhubung
                        </button>
                    </div>
                </div>
                <p v-else class="text-sm text-slate-500">Belum ada kawan YOTA lain yang mengaktifkan visibilitas di sekitarmu saat ini.</p>
            </section>

            <!-- Connections List -->
            <section v-if="connections.length" class="space-y-3">
                <h2 class="font-semibold text-slate-900">Koneksi & Permintaan</h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div
                        v-for="conn in connections"
                        :key="conn.id"
                        class="rounded-2xl bg-white p-4 border border-slate-200/70 flex items-center justify-between gap-3"
                    >
                        <div>
                            <p class="font-semibold text-sm text-slate-900">{{ conn.peer_name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ conn.peer_yota_id }} ·
                                {{ conn.status === 'accepted' ? 'Terhubung' : (conn.is_incoming ? 'Mengajak terhubung' : 'Menunggu persetujuan') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                v-if="conn.status === 'pending' && conn.is_incoming"
                                @click="acceptConnection(conn.id)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-semibold"
                            >
                                <Check class="w-3.5 h-3.5" />
                                Terima
                            </button>
                            <button
                                @click="blockConnection(conn.id)"
                                class="text-xs text-slate-400 hover:text-rose-600"
                            >
                                Blokir
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </HubLayout>
</template>
