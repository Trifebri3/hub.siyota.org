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

const filteredEvents = computed(() => {
    if (filter.value === 'mine') {
        return props.events.filter((e) => ['registered', 'confirmed', 'attended'].includes(e.my_status));
    }
    if (filter.value === 'all') return props.events;
    return props.events.filter((e) => e.visibility === filter.value);
});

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
                    <h1 class="text-2xl font-bold text-slate-900">Kegiatan YOTA</h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Temukan kegiatan, daftar, hadir dengan QR check-in, dan kumpulkan rekam jejak kontribusimu.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/bergabung"
                        class="px-3.5 py-2 rounded-xl border border-[#144D29] text-[#144D29] text-xs font-semibold hover:bg-[#144D29] hover:text-white transition"
                    >
                        Daftar Volunteer / Anggota
                    </Link>
                    <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200">
                        <button
                            v-for="opt in [
                                { key: 'all', label: 'Semua' },
                                { key: 'public', label: 'Umum' },
                                { key: 'member_only', label: 'Anggota' },
                                { key: 'mine', label: 'Kegiatan Saya' },
                            ]"
                            :key="opt.key"
                            @click="filter = opt.key"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition"
                            :class="filter === opt.key ? 'bg-[#144D29] text-white' : 'text-slate-600 hover:text-slate-900'"
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <article
                    v-for="event in filteredEvents"
                    :key="event.id"
                    class="rounded-2xl bg-white p-5 border border-slate-200/70 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-medium"
                                :class="event.visibility === 'public'
                                    ? 'bg-emerald-50 text-[#144D29]'
                                    : 'bg-amber-50 text-amber-800'"
                            >
                                {{ event.visibility === 'public' ? 'Terbuka untuk Umum' : 'Khusus Anggota' }}
                            </span>

                            <span
                                v-if="event.my_status === 'attended'"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-[#144D29]"
                            >
                                <CheckCircle2 class="w-4 h-4" />
                                Hadir
                            </span>
                            <span
                                v-else-if="event.my_status === 'registered' || event.my_status === 'confirmed'"
                                class="px-2 py-0.5 rounded-full bg-emerald-100 text-[#144D29] text-[11px] font-semibold"
                            >
                                Terdaftar
                            </span>
                        </div>

                        <h2 class="font-semibold text-lg text-slate-900">{{ event.title }}</h2>
                        <p class="text-sm text-slate-600">{{ event.description }}</p>

                        <div class="pt-2 space-y-1 text-xs text-slate-500">
                            <p class="flex items-center gap-1.5">
                                <MapPin class="w-4 h-4 text-[#144D29]" />
                                {{ event.location_name }}
                            </p>
                            <p class="flex items-center gap-1.5">
                                <CalendarDays class="w-4 h-4 text-[#144D29]" />
                                {{ new Date(event.starts_at).toLocaleDateString('id-ID', { dateStyle: 'long' }) }}
                            </p>
                        </div>
                    </div>

                    <div v-if="user" class="flex items-center gap-2">
                        <template v-if="event.my_status === 'attended'">
                            <span class="w-full text-center py-2 rounded-xl bg-[#F2F5F0] text-[#144D29] text-xs font-semibold">
                                Presensi Tercatat di Perjalanan Saya
                            </span>
                        </template>
                        <template v-else-if="event.my_status === 'registered' || event.my_status === 'confirmed'">
                            <button
                                type="button"
                                @click="checkInEvent(event.id)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-semibold hover:bg-[#0F3B1F] transition"
                            >
                                <QrCode class="w-4 h-4" />
                                Presensi QR Check-in
                            </button>
                            <button
                                type="button"
                                @click="cancelEvent(event.id)"
                                class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-xs font-medium hover:bg-slate-50 transition"
                            >
                                Batalkan
                            </button>
                        </template>
                        <button
                            v-else
                            type="button"
                            @click="registerEvent(event.id)"
                            class="w-full py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition"
                        >
                            Daftar Kegiatan
                        </button>
                    </div>
                    <p v-else class="text-xs text-slate-500">Masuk dengan YOTA ID untuk mendaftar kegiatan ini.</p>
                </article>
            </div>
        </div>
    </HubLayout>
</template>
