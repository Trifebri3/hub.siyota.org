<script setup>
import { Head } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import StateBanner from '@/Components/V7/StateBanner.vue';
import { Award, ShieldCheck } from 'lucide-vue-next';

defineProps({
    credentials: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Piagam & Bukti Kontribusi · YOTA HUB" />
    <HubLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Kredensial &amp; Portofolio</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Piagam &amp; bukti kontribusi</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">Seluruh piagam kegiatan HUB serta kredensial terverifikasi dari YOTA EDU &amp; YOTA OS.</p>
                </div>
                <UiButton variant="secondary" href="/profil">Kembali ke Profil</UiButton>
            </div>

            <StateBanner
                v-if="credentials.length === 0"
                state="empty"
                title="Belum ada piagam diterbitkan"
                message="Ikuti kegiatan hingga check-in selesai atau selesaikan kursus di YOTA EDU untuk memperoleh kredensial resmi."
            >
                <template #action>
                    <UiButton href="/kegiatan">Cari Kegiatan</UiButton>
                </template>
            </StateBanner>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <UiCard v-for="cred in credentials" :key="cred.id" interactive>
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1.5">
                            <StatusBadge :variant="cred.source_system === 'os' ? 'os' : cred.source_system === 'edu' ? 'edu' : 'terbit'">
                                {{ cred.source_system.toUpperCase() }}
                            </StatusBadge>
                            <h2 class="text-[16px] font-bold text-[#18312B]">{{ cred.title }}</h2>
                            <p class="text-[12px] text-[#5A6D65]">Penerbit: {{ cred.issuer_name }}</p>
                            <p class="text-[11px] font-mono text-[#5A6D65]">No: {{ cred.credential_number }}</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-[#E6EFE9] text-[#176C52]">
                            <Award class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-4 pt-3 border-t border-[#D7E1DA] flex items-center justify-between text-[12px]">
                        <span class="inline-flex items-center gap-1 text-[#176C52] font-semibold">
                            <ShieldCheck class="h-4 w-4" /> Terverifikasi
                        </span>
                        <span class="text-[#5A6D65]">{{ cred.issued_at }}</span>
                    </div>
                </UiCard>
            </div>
        </div>
    </HubLayout>
</template>
