<script setup>
import { Head, router } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import StateBanner from '@/Components/V7/StateBanner.vue';
import { Gift } from 'lucide-vue-next';

defineProps({
    rewardItems: { type: Array, default: () => [] },
    redemptions: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Poin & Katalog Reward · YOTA HUB" />
    <HubLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Gamifikasi Positif</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Poin &amp; Katalog Reward</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">Tukarkan poin kontribusi Anda dengan merchandise, voucher pelatihan, atau akses khusus.</p>
                </div>
                <UiButton variant="secondary" href="/profil">Lihat Profil &amp; XP</UiButton>
            </div>

            <StateBanner
                v-if="rewardItems.length === 0"
                state="empty"
                title="Katalog reward belum tersedia"
                message="Admin Program sedang menyiapkan item reward terbaru untuk periode ini."
            />

            <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <UiCard v-for="item in rewardItems" :key="item.id" interactive>
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-[#E6EFE9] text-[#176C52]">
                            <Gift class="h-4 w-4" />
                        </span>
                        <StatusBadge variant="info">{{ item.points_cost }} Poin</StatusBadge>
                    </div>
                    <h2 class="text-[15px] font-bold text-[#18312B] mt-3">{{ item.title }}</h2>
                    <p class="text-[12px] text-[#5A6D65] mt-1">{{ item.description }}</p>
                    <div class="mt-4 pt-3 border-t border-[#D7E1DA] flex items-center justify-between">
                        <span class="text-[11px] text-[#5A6D65]">Stok: {{ item.stock }}</span>
                        <UiButton size="sm" :disabled="item.stock <= 0" @click="router.post(`/rewards/${item.id}/redeem`)">
                            Tukar Poin
                        </UiButton>
                    </div>
                </UiCard>
            </div>

            <UiCard v-if="redemptions.length > 0">
                <h2 class="text-[15px] font-bold text-[#18312B] mb-3">Riwayat Penukaran Reward</h2>
                <div class="divide-y divide-[#D7E1DA] text-[13px]">
                    <div v-for="rdm in redemptions" :key="rdm.id" class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-[#18312B]">{{ rdm.item_title }}</p>
                            <p class="text-[11px] font-mono text-[#5A6D65]">Kode: {{ rdm.redemption_code }} · {{ rdm.points_spent }} Poin</p>
                        </div>
                        <StatusBadge :variant="rdm.status === 'fulfilled' || rdm.status === 'approved' ? 'terbit' : 'menunggu'">
                            {{ rdm.status }}
                        </StatusBadge>
                    </div>
                </div>
            </UiCard>
        </div>
    </HubLayout>
</template>
