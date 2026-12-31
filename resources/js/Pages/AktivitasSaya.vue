<script setup>
import { Head } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import StateBanner from '@/Components/V7/StateBanner.vue';
import { Award, CalendarDays, CheckCircle2, Ticket, Trophy } from 'lucide-vue-next';

defineProps({
    registrations: { type: Array, default: () => [] },
    checkpointCheckins: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Aktivitas Saya · YOTA HUB" />
    <HubLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Ruang Anggota</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Aktivitas saya</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">Pantau status pendaftaran, tiket aktif, riwayat check-in, dan piagam Anda.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <UiButton variant="secondary" href="/tiket-saya"><Ticket class="h-4 w-4" /> E-Ticket</UiButton>
                    <UiButton variant="secondary" href="/kredensial"><Award class="h-4 w-4" /> Piagam</UiButton>
                    <UiButton href="/challenge"><Trophy class="h-4 w-4" /> Challenge</UiButton>
                </div>
            </div>

            <StateBanner
                v-if="registrations.length === 0"
                state="empty"
                title="Belum ada aktivitas terdaftar"
                message="Jelajahi kegiatan volunteer, seminar, atau lomba di YOTA HUB untuk memulai perjalanan kontribusimu."
            >
                <template #action>
                    <UiButton href="/kegiatan">Jelajah Peluang</UiButton>
                </template>
            </StateBanner>

            <div v-else class="grid grid-cols-1 gap-3">
                <UiCard v-for="reg in registrations" :key="reg.id" interactive>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :variant="reg.status === 'checked_in' || reg.status === 'approved' ? 'terbit' : 'menunggu'">
                                    {{ reg.status }}
                                </StatusBadge>
                                <span class="text-[11px] font-mono text-[#5A6D65]">{{ reg.ticket_code }}</span>
                            </div>
                            <h2 class="text-[15px] font-bold text-[#18312B] truncate">{{ reg.event?.title ?? 'Kegiatan YOTA HUB' }}</h2>
                            <p class="text-[12px] text-[#5A6D65] flex items-center gap-1.5">
                                <CalendarDays class="h-3.5 w-3.5" /> {{ reg.event?.location_name ?? 'Online / Fleksibel' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <UiButton size="sm" variant="secondary" href="/tiket-saya">Lihat E-Ticket</UiButton>
                        </div>
                    </div>
                </UiCard>
            </div>

            <UiCard v-if="checkpointCheckins.length > 0">
                <h2 class="text-[15px] font-bold text-[#18312B] mb-3 flex items-center gap-2">
                    <CheckCircle2 class="h-4 w-4 text-[#176C52]" /> Riwayat Check-in Checkpoint ({{ checkpointCheckins.length }})
                </h2>
                <div class="divide-y divide-[#D7E1DA] text-[13px]">
                    <div v-for="c in checkpointCheckins" :key="c.id" class="py-2.5 flex items-center justify-between gap-3">
                        <span class="font-medium text-[#18312B]">Metode: {{ c.method.toUpperCase() }}</span>
                        <span class="text-[12px] text-[#5A6D65]">{{ c.checked_in_at }}</span>
                    </div>
                </div>
            </UiCard>
        </div>
    </HubLayout>
</template>
