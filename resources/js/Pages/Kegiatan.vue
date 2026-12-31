<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { BookOpen, CalendarDays, CheckCircle2, ExternalLink, MapPin, QrCode } from 'lucide-vue-next';

const props = defineProps({
    events: { type: Array, default: () => [] },
    eduSeminars: { type: Array, default: () => [] },
    eduBaseUrl: { type: String, default: 'https://edu.siyota.or.id' },
});

const enrollEdu = (item) => {
    router.post(`/kegiatan/edu/${item.id}/daftar`, { title: item.title });
};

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

            <!-- Gerbang Seminar & Kelas Live Gratis dari YOTA EDU -->
            <section class="space-y-3 pt-4 border-t border-slate-200/80">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#163A35]">Seminar & Kelas Live Gratis (YOTA EDU)</h2>
                        <p class="text-xs text-slate-500">
                            Diambil langsung dari <span class="font-semibold">edu.siyota.or.id</span>. YOTA HUB menjadi gerbang pendaftaran menuju kelas belajar di YOTA EDU.
                        </p>
                    </div>
                    <a
                        :href="eduBaseUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#17644E] hover:border-[#17644E]"
                    >
                        <span>Jelajahi Semua di YOTA EDU</span>
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div v-if="eduSeminars.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-white p-6 text-center text-xs text-slate-500">
                    Belum ada seminar atau kelas live gratis yang dipublikasikan di YOTA EDU saat ini.
                </div>

                <div v-else class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <article
                        v-for="item in eduSeminars"
                        :key="item.id"
                        class="rounded-2xl bg-white border border-slate-200/80 p-4 flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-[#17644E]">
                                    <BookOpen class="h-3 w-3" />
                                    <span>Gratis · {{ item.learning_type }}</span>
                                </span>
                                <span class="text-[11px] font-semibold text-slate-500">{{ item.duration_minutes }} menit</span>
                            </div>
                            <h3 class="text-sm font-bold text-[#163A35] leading-snug">{{ item.title }}</h3>
                            <p class="text-xs text-slate-500 line-clamp-2">{{ item.description }}</p>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                <span>Pilar: {{ item.pillar }}</span>
                                <span v-if="item.has_certificate">· Bersertifikat</span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100">
                            <button
                                v-if="user"
                                type="button"
                                @click="enrollEdu(item)"
                                class="w-full py-2.5 rounded-xl bg-[#163A35] text-white text-xs font-semibold hover:bg-[#17644E] transition inline-flex items-center justify-center gap-1.5"
                            >
                                <span>Daftar & Masuk ke EDU</span>
                                <ExternalLink class="h-3.5 w-3.5" />
                            </button>
                            <Link
                                v-else
                                href="/login"
                                class="w-full py-2.5 rounded-xl bg-[#163A35] text-white text-xs font-semibold hover:bg-[#17644E] transition inline-flex items-center justify-center gap-1.5"
                            >
                                <span>Masuk untuk Daftar</span>
                            </Link>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </HubLayout>
</template>
