<script setup>
import { Head } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import StateBanner from '@/Components/V7/StateBanner.vue';
import { Award, ExternalLink, ShieldCheck, Sprout } from 'lucide-vue-next';

defineProps({
    credentials: { type: Array, default: () => [] },
    bioTagCertificate: { type: Object, default: () => ({ total_trees: 0, items: [] }) },
    bioTagUrl: { type: String, default: 'https://biotag.siyota.or.id' },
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
                <div class="flex items-center gap-2">
                    <UiButton href="/adopsi-pohon">Adopsi Pohon BioTag</UiButton>
                    <UiButton variant="secondary" href="/profil">Kembali ke Profil</UiButton>
                </div>
            </div>

            <!-- Piagam Penghargaan Adopsi Pohon BioTag -->
            <UiCard class="border-[#176C52]/30 bg-gradient-to-br from-[#F4FAF6] to-white">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#163A35] text-[#B8DB76] text-[11px] font-bold uppercase tracking-wider">
                            <Sprout class="w-3.5 h-3.5" /> Piagam BioTag Terhubung
                        </span>
                        <h2 class="text-[18px] font-bold text-[#18312B] pt-1">
                            {{ bioTagCertificate?.certificate_number || 'Piagam Konservasi BioTag' }}
                        </h2>
                        <p class="text-[12px] text-[#5A6D65]">
                            Total Pohon Teradopsi: <strong class="text-[#163A35]">{{ bioTagCertificate?.total_trees ?? 0 }}</strong> •
                            Estimasi Serapan: <strong class="text-[#163A35]">{{ bioTagCertificate?.total_co2e_kg ?? 0 }} kg CO₂e</strong>
                            <span v-if="bioTagCertificate?.last_updated_at"> • Pembaruan Terakhir: <strong>{{ bioTagCertificate.last_updated_at }}</strong></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <UiButton href="/adopsi-pohon">Kelola &amp; Adopsi Pohon</UiButton>
                        <a
                            v-if="bioTagCertificate?.verify_url"
                            :href="bioTagCertificate.verify_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[10px] border border-[#C6D5CE] bg-white text-[12px] font-semibold text-[#18312B] hover:bg-[#F3F5F4]"
                        >
                            Verifikasi Piagam <ExternalLink class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>

                <div v-if="(bioTagCertificate?.items || []).length > 0" class="mt-4 pt-3 border-t border-[#D7E1DA] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div v-for="item in bioTagCertificate.items" :key="item.id || item.reference_code" class="rounded-lg bg-white border border-[#DCE5E2] p-3 text-[12px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-[#176C52]">{{ item.tree_code }}</span>
                            <span class="text-[11px] text-[#5A6D65]">{{ item.adopted_date }}</span>
                        </div>
                        <div class="font-semibold text-[#18312B] mt-1">{{ item.tree_name || 'Pohon Konservasi' }}</div>
                        <div class="text-[11px] text-[#5A6D65]">{{ item.zone || 'Zona Konservasi' }} • {{ item.co2e_kg ?? 0 }} kg CO₂e</div>
                    </div>
                </div>
            </UiCard>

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
