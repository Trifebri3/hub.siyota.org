<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import { Award, CheckCircle2, Compass, Lock, ShieldCheck, Sparkles, Trophy } from 'lucide-vue-next';

const props = defineProps({
    xpSummary: {
        type: Object,
        default: () => ({
            xp: 0,
            level: 1,
            next_level_xp: 150,
            current_tier: { level: 1, name: 'Explorer', subtitle: 'Green Explorer' },
        }),
    },
    tiers: { type: Array, default: () => [] },
    stats: {
        type: Object,
        default: () => ({
            missions_completed: 0,
            siaga_checkins: 0,
            events_attended: 0,
            works_count: 0,
        }),
    },
    skillsPassport: { type: Array, default: () => [] },
    journeyItems: { type: Array, default: () => [] },
});

const xpPercent = computed(() => {
    const xp = props.xpSummary?.xp ?? 0;
    const next = props.xpSummary?.next_level_xp ?? 150;
    const base = Math.max(0, next - 150);
    return Math.min(100, Math.max(6, Math.round(((xp - base) / 150) * 100)));
});

const formatDate = (iso) => {
    if (!iso) return '-';
    return new Date(iso).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <HubLayout :show-rail="true">
        <Head title="Peta Petualangan — YOTA HUB" />

        <div class="space-y-6">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B6D6A] mb-1">
                    Akses Cepat / Peta Petualangan
                </div>
                <div class="rounded-[14px] bg-[#163A35] text-white p-6 sm:p-7 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="px-2.5 py-0.5 rounded-[7px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                            LEVEL {{ String(xpSummary.level).padStart(2, '0') }} · {{ xpSummary.current_tier?.name || 'Explorer' }}
                        </span>
                        <span class="text-xs font-bold text-[#E7D3A8]">
                            {{ new Intl.NumberFormat('id-ID').format(xpSummary.xp) }} / {{ new Intl.NumberFormat('id-ID').format(xpSummary.next_level_xp) }} XP
                        </span>
                    </div>
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight">Peta Petualangan Sobat YOTA</h1>
                        <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-2xl mt-1">
                            Pantau perkembangan level kontributor, pencapaian lencana, dan riwayat aksi nyatamu di seluruh ekosistem YOTA.
                        </p>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-white/15 overflow-hidden">
                        <div class="h-full bg-[#C6A36A] rounded-full transition-all duration-300" :style="{ width: `${xpPercent}%` }" />
                    </div>
                </div>
            </div>

            <!-- Stat Ringkasan -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-[#5B6D6A]">Misi Selesai</span>
                    <div class="text-xl font-extrabold text-[#163A35]">{{ stats.missions_completed }}</div>
                </div>
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-[#5B6D6A]">Cek Siaga</span>
                    <div class="text-xl font-extrabold text-[#163A35]">{{ stats.siaga_checkins }}</div>
                </div>
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-[#5B6D6A]">Kegiatan Hadir</span>
                    <div class="text-xl font-extrabold text-[#163A35]">{{ stats.events_attended }}</div>
                </div>
                <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-1">
                    <span class="text-[11px] font-semibold text-[#5B6D6A]">Karya &amp; Aksi</span>
                    <div class="text-xl font-extrabold text-[#163A35]">{{ stats.works_count }}</div>
                </div>
            </div>

            <!-- Unified Skills Passport -->
            <div class="rounded-[14px] bg-white border border-[#D8E0DD] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#182B2A]">My Skills Passport</h2>
                        <p class="text-xs text-[#5B6D6A]">Kompetensi terintegrasi berdasarkan pembelajaran EDU, kontribusi OS, dan aksi HUB.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[11px] font-bold">Unified Sync</span>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div v-for="s in skillsPassport" :key="s.skill_name" class="rounded-[10px] border border-[#E4EAE7] p-3.5 space-y-2">
                        <div class="flex items-center justify-between text-xs font-bold text-[#182B2A]">
                            <span>{{ s.skill_name }}</span>
                            <span class="text-[#17644E]">{{ s.score }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#E6ECE9] overflow-hidden">
                            <div class="h-full bg-[#17644E] rounded-full" :style="{ width: `${s.score}%` }" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jenjang Level & Lencana -->
            <div class="rounded-[14px] bg-white border border-[#D8E0DD] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#182B2A]">Jenjang Kontributor &amp; Lencana</h2>
                        <p class="text-xs text-[#5B6D6A]">Kumpulkan XP dari misi harian, kegiatan, dan karya untuk membuka jenjang berikutnya.</p>
                    </div>
                    <Link href="/misi" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition">
                        <Trophy class="w-3.5 h-3.5" /> Buka Challenge Arena
                    </Link>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="t in tiers"
                        :key="t.level"
                        class="rounded-[11px] border p-4 flex items-start justify-between gap-3 transition"
                        :class="t.unlocked ? 'bg-[#F4F8F6] border-[#BBD2C8]' : 'bg-white border-[#E4EAE7] opacity-80'"
                    >
                        <div class="flex items-start gap-3">
                            <span
                                class="w-10 h-10 rounded-[9px] grid place-items-center shrink-0"
                                :class="t.unlocked ? 'bg-[#17644E] text-white' : 'bg-[#EEF2F0] text-[#6B7C77]'"
                            >
                                <Award v-if="t.unlocked" class="w-5 h-5" />
                                <Lock v-else class="w-4 h-4" />
                            </span>
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-[#182B2A]">Level {{ t.level }} · {{ t.name }}</span>
                                    <span class="text-[11px] font-semibold text-[#5B6D6A]">({{ t.subtitle }})</span>
                                </div>
                                <p class="text-xs text-[#5B6D6A]">{{ t.desc }}</p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <span
                                v-if="t.unlocked"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[11px] font-bold"
                            >
                                <CheckCircle2 class="w-3.5 h-3.5" /> Terbuka
                            </span>
                            <span
                                v-else
                                class="inline-block px-2.5 py-1 rounded-[6px] bg-[#F4F6F5] text-[#5B6D6A] text-[11px] font-semibold"
                            >
                                Min. {{ new Intl.NumberFormat('id-ID').format(t.min_xp) }} XP
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Jejak -->
            <div class="rounded-[14px] bg-white border border-[#D8E0DD] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-[#182B2A]">Jejak Perjalanan Terbaru</h2>
                    <Link href="/ruang-karya" class="text-xs font-semibold text-[#17644E] hover:underline">
                        Tambah Karya di Ruang Karya →
                    </Link>
                </div>

                <div v-if="journeyItems.length" class="divide-y divide-[#E7ECEA]">
                    <div v-for="item in journeyItems" :key="item.id" class="py-3 flex items-start justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-[5px] bg-[#EEF3F0] text-[#17644E] text-[10px] font-bold uppercase">{{ item.category || 'Aksi' }}</span>
                                <span class="text-sm font-bold text-[#182B2A]">{{ item.title }}</span>
                            </div>
                            <p v-if="item.description" class="text-xs text-[#5B6D6A]">{{ item.description }}</p>
                        </div>
                        <span class="text-[11px] text-[#5B6D6A] shrink-0">{{ formatDate(item.occurred_at) }}</span>
                    </div>
                </div>
                <div v-else class="rounded-[10px] bg-[#F6F8F7] border border-dashed border-[#CBD7D0] p-6 text-center space-y-2">
                    <p class="text-xs text-[#5B6D6A]">Belum ada catatan perjalanan. Mulai ikuti kegiatan, selesaikan misi, atau bagikan karya pertamamu.</p>
                    <div class="flex flex-wrap justify-center gap-2 pt-1">
                        <Link href="/kegiatan" class="px-3.5 py-2 rounded-[8px] bg-[#17644E] text-white text-xs font-semibold">Jelajahi Kegiatan</Link>
                        <Link href="/siaga" class="px-3.5 py-2 rounded-[8px] border border-[#CCD7D2] text-[#163A35] text-xs font-semibold">Cek Siaga Hari Ini</Link>
                    </div>
                </div>
            </div>
        </div>
    </HubLayout>
</template>
