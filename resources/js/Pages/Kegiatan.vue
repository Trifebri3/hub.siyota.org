<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { CalendarDays, CheckCircle2, MapPin, QrCode } from 'lucide-vue-next';

const props = defineProps({
    events: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const filter = ref('all');

const eventPhotos = [
    'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=900&q=75',
    'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=900&q=75',
    'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=900&q=75',
];

const filteredEvents = computed(() => {
    if (filter.value === 'mine') {
        return props.events.filter((e) => ['registered', 'confirmed', 'attended'].includes(e.my_status));
    }
    if (filter.value === 'all') return props.events;
    return props.events.filter((e) => e.visibility === filter.value);
});

const featuredEvent = computed(() => filteredEvents.value[0] ?? null);
const otherEvents = computed(() => filteredEvents.value.slice(1));

const registerEvent = (id) => router.post(`/kegiatan/${id}/daftar`, {}, { preserveScroll: true });
const cancelEvent = (id) => router.delete(`/kegiatan/${id}/daftar`, { preserveScroll: true });
const checkInEvent = (id) => router.post(`/kegiatan/${id}/checkin`, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Kegiatan" />
    <HubLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Kegiatan</h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Temukan dan ikuti event, pelatihan, dan rekrutmen volunteer YOTA.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="opt in [
                            { key: 'all', label: 'Semua' },
                            { key: 'public', label: 'Terbuka' },
                            { key: 'member_only', label: 'Anggota' },
                            { key: 'mine', label: 'Kegiatan Saya' },
                        ]"
                        :key="opt.key"
                        @click="filter = opt.key"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition"
                        :class="filter === opt.key ? 'bg-[#17644E] text-white' : 'bg-white border border-slate-200 text-slate-700'"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>

            <!-- Featured Activity Hero Card (Matching Mockup) -->
            <article v-if="featuredEvent" class="rounded-3xl bg-white border border-slate-200/80 overflow-hidden shadow-xs grid md:grid-cols-12">
                <div class="md:col-span-5 relative h-52 md:h-auto">
                    <img :src="featuredEvent.banner_url || eventPhotos[0]" :alt="featuredEvent.title" class="w-full h-full object-cover" />
                    <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-white/95 text-[#17644E] text-xs font-bold shadow">
                        {{ featuredEvent.visibility === 'public' ? 'Terbuka · Rekomendasi' : 'Khusus Anggota' }}
                    </span>
                </div>
                <div class="md:col-span-7 p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ featuredEvent.title }}</h2>
                        <p class="text-sm text-slate-600">{{ featuredEvent.description }}</p>
                        <div class="flex flex-wrap gap-4 text-xs text-slate-500 pt-1">
                            <span class="inline-flex items-center gap-1.5">
                                <CalendarDays class="w-4 h-4 text-[#17644E]" />
                                {{ new Date(featuredEvent.starts_at).toLocaleDateString('id-ID', { dateStyle: 'long' }) }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <MapPin class="w-4 h-4 text-[#17644E]" />
                                {{ featuredEvent.location_name }}
                            </span>
                        </div>
                    </div>

                    <div v-if="user" class="flex flex-wrap items-center gap-2">
                        <span v-if="featuredEvent.my_status === 'attended'" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-50 text-[#17644E] text-xs font-bold">
                            <CheckCircle2 class="w-4 h-4" /> Presensi Tercatat di Perjalanan Saya
                        </span>
                        <template v-else-if="featuredEvent.my_status === 'registered' || featuredEvent.my_status === 'confirmed'">
                            <button @click="checkInEvent(featuredEvent.id)" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#17644E] text-white text-xs font-bold">
                                <QrCode class="w-4 h-4" /> Presensi QR Check-in
                            </button>
                            <button @click="cancelEvent(featuredEvent.id)" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">
                                Batalkan
                            </button>
                        </template>
                        <button v-else @click="registerEvent(featuredEvent.id)" class="px-6 py-2.5 rounded-xl bg-[#17644E] text-white text-sm font-bold hover:bg-[#163A35] transition">
                            Daftar Sekarang →
                        </button>
                    </div>
                    <a v-else href="/auth/login" class="self-start px-6 py-2.5 rounded-xl bg-[#17644E] text-white text-sm font-bold">
                        Masuk Google untuk Daftar
                    </a>
                </div>
            </article>

            <!-- Other Activities Compact Photo List -->
            <div v-if="otherEvents.length" class="space-y-3">
                <h3 class="font-bold text-base text-slate-900">Kegiatan Lainnya</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <article
                        v-for="(event, idx) in otherEvents"
                        :key="event.id"
                        class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col justify-between gap-4"
                    >
                        <div class="flex gap-3.5">
                            <img
                                :src="event.banner_url || eventPhotos[(idx + 1) % eventPhotos.length]"
                                :alt="event.title"
                                class="w-20 h-20 rounded-xl object-cover shrink-0"
                            />
                            <div class="min-w-0 space-y-1">
                                <span
                                    class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="event.visibility === 'public' ? 'bg-emerald-50 text-[#17644E]' : 'bg-amber-50 text-amber-800'"
                                >
                                    {{ event.visibility === 'public' ? 'Umum' : 'Anggota' }}
                                </span>
                                <h4 class="font-bold text-sm text-slate-900 leading-snug">{{ event.title }}</h4>
                                <p class="text-xs text-slate-500">{{ event.location_name }}</p>
                            </div>
                        </div>

                        <div v-if="user" class="flex items-center gap-2 pt-2 border-t border-slate-100">
                            <span v-if="event.my_status === 'attended'" class="text-xs font-bold text-[#17644E]">Hadir</span>
                            <template v-else-if="event.my_status === 'registered' || event.my_status === 'confirmed'">
                                <button @click="checkInEvent(event.id)" class="flex-1 py-2 rounded-xl bg-[#17644E] text-white text-xs font-semibold">
                                    Presensi QR
                                </button>
                                <button @click="cancelEvent(event.id)" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600">
                                    Batal
                                </button>
                            </template>
                            <button v-else @click="registerEvent(event.id)" class="w-full py-2 rounded-xl bg-[#17644E] text-white text-xs font-semibold hover:bg-[#163A35] transition">
                                Daftar Kegiatan
                            </button>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </HubLayout>
</template>
