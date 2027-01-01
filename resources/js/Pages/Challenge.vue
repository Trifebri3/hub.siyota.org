<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import StateBanner from '@/Components/V7/StateBanner.vue';
import { Send, Trophy } from 'lucide-vue-next';

defineProps({
    challenges: { type: Array, default: () => [] },
    mySubmissions: { type: Array, default: () => [] },
});

const selectedChallenge = ref(null);
const form = useForm({
    title: '',
    summary: '',
    submission_url: '',
});

const submit = () => {
    if (!selectedChallenge.value) return;
    form.post(`/challenge/${selectedChallenge.value.id}/submit`, {
        onSuccess: () => {
            form.reset();
            selectedChallenge.value = null;
        },
    });
};
</script>

<template>
    <Head title="Challenge, Quest & Lomba · YOTA HUB" />
    <HubLayout>
        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Kompetisi &amp; Misi</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Challenge, Quest &amp; Lomba</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">Kirim karya terbaikmu, kumpulkan XP, dan tukarkan poin di Katalog Reward.</p>
                </div>
                <UiButton variant="secondary" href="/rewards"><Trophy class="h-4 w-4" /> Katalog Reward</UiButton>
            </div>

            <StateBanner
                v-if="challenges.length === 0"
                state="empty"
                title="Belum ada challenge aktif"
                message="Admin Program sedang menyiapkan challenge, quest, dan lomba terbaru."
            />

            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <UiCard v-for="ch in challenges" :key="ch.id" interactive>
                    <div class="flex items-start justify-between gap-2">
                        <StatusBadge variant="terbit">{{ ch.challenge_type.toUpperCase() }}</StatusBadge>
                        <span class="text-[12px] font-bold text-[#176C52]">+{{ ch.reward_xp }} XP · +{{ ch.reward_points }} Poin</span>
                    </div>
                    <h2 class="text-[16px] font-bold text-[#18312B] mt-3">{{ ch.title }}</h2>
                    <p class="text-[13px] text-[#5A6D65] mt-1 line-clamp-3">{{ ch.description }}</p>
                    <div class="mt-4 pt-3 border-t border-[#D7E1DA] flex justify-end">
                        <UiButton size="sm" @click="selectedChallenge = ch">
                            <Send class="h-3.5 w-3.5" /> Kirim Submission
                        </UiButton>
                    </div>
                </UiCard>
            </div>

            <UiCard v-if="selectedChallenge">
                <h2 class="text-[16px] font-bold text-[#18312B] mb-3">Kirim Submission: {{ selectedChallenge.title }}</h2>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#18312B] mb-1">Judul Karya / Jawaban</label>
                        <input v-model="form.title" type="text" required class="w-full rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#18312B] mb-1">Ringkasan Karya</label>
                        <textarea v-model="form.summary" rows="4" required class="w-full rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#18312B] mb-1">Link Lampiran / Demo (Opsional)</label>
                        <input v-model="form.submission_url" type="url" placeholder="https://..." class="w-full rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <UiButton variant="secondary" @click="selectedChallenge = null">Batal</UiButton>
                        <UiButton type="submit" :disabled="form.processing">Kirim Karya</UiButton>
                    </div>
                </form>
            </UiCard>

            <UiCard v-if="mySubmissions.length > 0">
                <h2 class="text-[15px] font-bold text-[#18312B] mb-3">Riwayat Submission Saya</h2>
                <div class="divide-y divide-[#D7E1DA] text-[13px]">
                    <div v-for="sub in mySubmissions" :key="sub.id" class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-[#18312B]">{{ sub.title }}</p>
                            <p v-if="sub.judge_notes" class="text-[12px] text-[#5A6D65] mt-0.5">Catatan Juri: {{ sub.judge_notes }}</p>
                        </div>
                        <StatusBadge :variant="sub.status === 'winner' || sub.status === 'approved' ? 'terbit' : sub.status === 'rejected' ? 'ditolak' : 'menunggu'">
                            {{ sub.status }}
                        </StatusBadge>
                    </div>
                </div>
            </UiCard>
        </div>
    </HubLayout>
</template>
