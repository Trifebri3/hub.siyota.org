<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { Check, MapPin, QrCode, ShieldCheck, UserPlus } from 'lucide-vue-next';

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
                <h1 class="text-2xl font-bold text-slate-900">Temukan Kawan</h1>
                <p class="text-sm text-slate-600 mt-0.5">
                    Pindai QR YOTA ID atau temukan anggota YOTA di sekitarmu secara opsional.
                </p>
            </div>

            <!-- 2 Top Feature Cards (Matching Mockup) -->
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-[#E8F3EB] border border-emerald-900/10 p-5 space-y-3">
                    <div class="h-11 w-11 rounded-xl bg-white text-[#144D29] flex items-center justify-center shadow-2xs">
                        <QrCode class="w-6 h-6" />
                    </div>
                    <div>
                        <h2 class="font-bold text-base text-slate-900">Pindai YOTA ID</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Hubungkan langsung melalui QR token aman.</p>
                    </div>
                    <form v-if="user" @submit.prevent="submitQrToken" class="flex gap-2">
                        <input
                            v-model="qrInput"
                            type="text"
                            placeholder="Token QR kawan..."
                            class="flex-1 rounded-xl bg-white border border-slate-200 px-3 py-2 text-xs focus:border-[#144D29] focus:outline-none"
                        />
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#144D29] text-white text-xs font-semibold shrink-0">
                            Hubungkan
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl bg-[#E8F3EB] border border-emerald-900/10 p-5 flex flex-col justify-between gap-3">
                    <div class="flex items-start justify-between">
                        <div class="h-11 w-11 rounded-xl bg-white text-[#144D29] flex items-center justify-center shadow-2xs">
                            <MapPin class="w-6 h-6" />
                        </div>
                        <button
                            v-if="user"
                            type="button"
                            @click="toggleVisibility"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition"
                            :class="nearbyVisible ? 'bg-[#144D29]' : 'bg-slate-300'"
                        >
                            <span
                                class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                                :class="nearbyVisible ? 'translate-x-6' : 'translate-x-1'"
                            />
                        </button>
                    </div>
                    <div>
                        <h2 class="font-bold text-base text-slate-900">Tampilkan saya di sekitar</h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Hanya anggota YOTA yang juga mengaktifkan fitur ini yang dapat melihat jarak perkiraanmu (± 5 km).
                        </p>
                    </div>
                </div>
            </div>

            <!-- Nearby Peers List -->
            <section v-if="nearbyVisible" class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-sm text-slate-900">Anggota di Sekitarmu (± 5 km)</h2>
                    <span class="text-xs text-[#144D29] font-semibold">{{ nearbyPeers.length }} terlihat</span>
                </div>

                <div v-if="nearbyPeers.length" class="divide-y divide-slate-100">
                    <div
                        v-for="peer in nearbyPeers"
                        :key="peer.core_user_id"
                        class="py-3 flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full bg-[#144D29] text-white text-xs font-bold flex items-center justify-center">
                                {{ peer.full_name?.slice(0, 2).toUpperCase() }}
                            </div>
                            <div>
                                <p class="font-bold text-sm text-slate-900">{{ peer.full_name }}</p>
                                <p class="text-xs text-slate-500">{{ peer.badges.join(' · ') }} · {{ peer.approx_distance }}</p>
                            </div>
                        </div>
                        <button
                            @click="connectPeer(peer.core_user_id)"
                            class="h-9 w-9 rounded-xl bg-[#E8F3EB] text-[#144D29] hover:bg-[#144D29] hover:text-white flex items-center justify-center transition"
                        >
                            <UserPlus class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <p v-else class="text-xs text-slate-500">Belum ada kawan YOTA lain yang aktif di sekitarmu saat ini.</p>
            </section>

            <!-- Connections -->
            <section v-if="connections.length" class="rounded-2xl bg-white border border-slate-200/80 p-5 space-y-3">
                <h2 class="font-bold text-sm text-slate-900">Koneksi &amp; Permintaan</h2>
                <div class="divide-y divide-slate-100">
                    <div v-for="conn in connections" :key="conn.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-sm text-slate-900">{{ conn.peer_name }}</p>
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
                                <Check class="w-3.5 h-3.5" /> Terima
                            </button>
                            <button @click="blockConnection(conn.id)" class="text-xs text-slate-400 hover:text-rose-600">Blokir</button>
                        </div>
                    </div>
                </div>
            </section>

            <div class="rounded-2xl bg-white border border-emerald-200/80 p-4 flex items-start gap-3 text-xs text-slate-600">
                <ShieldCheck class="w-5 h-5 text-[#144D29] shrink-0" />
                <p>Lokasi hanya dibagikan dengan izinmu, dibulatkan ke koordinat kasar (kedaluwarsa otomatis 2 jam), dan tidak pernah menampilkan lokasi rumah.</p>
            </div>
        </div>
    </HubLayout>
</template>
