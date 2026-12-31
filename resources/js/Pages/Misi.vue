<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import { Award, CheckCircle2, ChevronRight, ShieldCheck, Sprout, Target, Zap } from 'lucide-vue-next';

const props = defineProps({
    missions: { type: Array, default: () => [] },
    xpSummary: { type: Object, default: () => ({ xp: 0, level: 1, next_level_xp: 150 }) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);

const xpPercent = computed(() => {
    const xp = props.xpSummary?.xp ?? 0;
    const next = props.xpSummary?.next_level_xp ?? 150;
    const base = Math.max(0, next - 150);
    return Math.min(100, Math.max(6, Math.round(((xp - base) / 150) * 100)));
});

const completeMission = (mission) => {
    if (!user.value || mission.completed_today) return;
    router.post(`/misi/${mission.id}/selesai`, {}, { preserveScroll: true });
};
</script>

<template>
    <HubLayout :show-rail="true">
        <Head title="Misi &amp; Challenge Arena" />

        <div class="space-y-6">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B6D6A] mb-1">
                    Jelajah / Misi &amp; Challenge
                </div>
                <div class="rounded-[14px] bg-[#163A35] text-white p-6 sm:p-7 space-y-2">
                    <span class="px-2.5 py-0.5 rounded-[7px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                        CHALLENGE ARENA · XP &amp; LEVEL
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight">Misi Harian &amp; Kontribusi Mingguan</h1>
                    <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-2xl">
                        Selesaikan misi untuk mengumpulkan XP, menaikkan level kontributor, dan membuka pengakuan resmi di Paspor Digital YOTA.
                    </p>
                </div>
            </div>

            <div v-if="$page.props.flash?.status" class="rounded-[10px] bg-[#E8EFEC] border border-[#C5DDD4] px-4 py-3 text-xs font-semibold text-[#163A35]">
                {{ $page.props.flash.status }}
            </div>

            <div v-if="missions.length" class="grid sm:grid-cols-2 gap-3.5">
                <div
                    v-for="m in missions"
                    :key="m.id"
                    class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-[6px] bg-[#F7F3EA] text-[#A17B3D] text-[10px] font-bold uppercase tracking-wider">
                                +{{ m.xp_reward }} XP
                            </span>
                            <span
                                v-if="m.completed_today"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[10px] font-bold"
                            >
                                <CheckCircle2 class="w-3 h-3" /> Selesai hari ini
                            </span>
                        </div>
                        <h2 class="text-sm font-extrabold text-[#182B2A]">{{ m.title }}</h2>
                        <p class="text-xs text-[#5B6D6A] leading-relaxed">
                            {{ m.description || 'Selesaikan aktivitas terkait untuk mengklaim XP harian Anda.' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="completeMission(m)"
                        :disabled="m.completed_today || !user"
                        :class="[
                            'w-full py-2.5 px-4 rounded-[9px] text-xs font-bold transition flex items-center justify-center gap-1.5',
                            m.completed_today
                                ? 'bg-[#E8EFEC] text-[#17644E] cursor-default'
                                : 'bg-[#17644E] hover:bg-[#135240] text-white cursor-pointer',
                        ]"
                    >
                        <CheckCircle2 v-if="m.completed_today" class="w-4 h-4" />
                        <Target v-else class="w-4 h-4" />
                        <span>{{ m.completed_today ? 'Sudah Tercatat Hari Ini' : 'Tandai Selesai & Klaim XP' }}</span>
                    </button>
                </div>
            </div>

            <div v-else class="rounded-[12px] bg-white border border-[#D8E0DD] p-8 text-center space-y-2">
                <Sprout class="w-8 h-8 text-[#17644E] mx-auto" />
                <p class="text-sm font-bold text-[#182B2A]">Belum ada misi aktif saat ini</p>
                <p class="text-xs text-[#5B6D6A]">Admin dapat menambahkan misi harian atau mingguan melalui Admin Studio.</p>
            </div>
        </div>

        <template #rail>
            <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-[13px] font-extrabold text-[#182B2A]">Progres XP Anda</h3>
                    <span class="px-2 py-0.5 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[10px] font-bold uppercase">
                        LEVEL {{ String(xpSummary.level).padStart(2, '0') }}
                    </span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-[10px] bg-[#E8EFEC] text-[#17644E] flex items-center justify-center shrink-0">
                        <Award class="w-5 h-5" />
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-[#182B2A]">{{ xpSummary.xp }} XP</p>
                        <p class="text-[11px] text-[#5B6D6A]">Target level berikutnya: {{ xpSummary.next_level_xp }} XP</p>
                    </div>
                </div>
                <div class="h-1.5 rounded-full bg-[#E8EFEC] overflow-hidden">
                    <div class="h-full rounded-full bg-[#17644E]" :style="{ width: `${xpPercent}%` }"></div>
                </div>
                <Link
                    href="/siaga"
                    class="block w-full text-center py-2 rounded-[8px] border border-[#D8E0DD] hover:border-[#17644E] text-xs font-bold text-[#182B2A] transition"
                >
                    Cek Siaga Hari Ini
                </Link>
            </div>
        </template>
    </HubLayout>
</template>
