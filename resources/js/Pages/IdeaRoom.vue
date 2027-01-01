<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StatusBadge from '@/Components/V7/StatusBadge.vue';
import { CheckCircle2, ShieldCheck, UserPlus } from 'lucide-vue-next';

const props = defineProps({
    idea: { type: Object, required: true },
    members: { type: Array, default: () => [] },
    updates: { type: Array, default: () => [] },
    isOwner: { type: Boolean, default: false },
});

const progressForm = useForm({
    title: '',
    notes: '',
    milestone_pct: 25,
});

const submitProgress = () => {
    progressForm.post(`/ide/${props.idea.id}/progress`, {
        onSuccess: () => progressForm.reset('title', 'notes'),
    });
};
</script>

<template>
    <Head :title="`${idea.title} · Ruang Ide`" />
    <HubLayout>
        <div class="space-y-5">
            <UiCard>
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge variant="terbit">{{ idea.category }}</StatusBadge>
                            <StatusBadge variant="info">{{ idea.stage }}</StatusBadge>
                            <StatusBadge v-if="idea.official_collaborator_status === 'approved'" variant="forest">
                                Official Collaborator
                            </StatusBadge>
                            <StatusBadge v-else-if="idea.official_collaborator_status === 'pending'" variant="menunggu">
                                Menunggu Approval Collaborator
                            </StatusBadge>
                        </div>
                        <h1 class="text-[22px] font-bold text-[#18312B]">{{ idea.title }}</h1>
                        <p class="text-[13px] text-[#5A6D65]">{{ idea.summary }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <UiButton v-if="!isOwner" variant="secondary" @click="router.post(`/ide/${idea.id}/join`)">
                            <UserPlus class="h-4 w-4" /> Minta Gabung
                        </UiButton>
                        <UiButton
                            v-if="isOwner && idea.official_collaborator_status === 'none'"
                            @click="router.post(`/ide/${idea.id}/official-collaborator`)"
                        >
                            <ShieldCheck class="h-4 w-4" /> Ajukan Official Collaborator
                        </UiButton>
                    </div>
                </div>
            </UiCard>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <UiCard class="lg:col-span-2 space-y-4">
                    <h2 class="text-[16px] font-bold text-[#18312B]">Pembaruan Progres</h2>
                    <form @submit.prevent="submitProgress" class="space-y-3 border-b border-[#D7E1DA] pb-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <input v-model="progressForm.title" type="text" required placeholder="Judul milestone..."
                                   class="sm:col-span-2 rounded-[10px] border border-[#D7E1DA] px-3 py-2 text-[13px]" />
                            <input v-model.number="progressForm.milestone_pct" type="number" min="0" max="100"
                                   class="rounded-[10px] border border-[#D7E1DA] px-3 py-2 text-[13px]" />
                        </div>
                        <textarea v-model="progressForm.notes" rows="2" required placeholder="Catatan progres atau kebutuhan kolaborasi..."
                                  class="w-full rounded-[10px] border border-[#D7E1DA] px-3 py-2 text-[13px]" />
                        <div class="flex justify-end">
                            <UiButton size="sm" type="submit" :disabled="progressForm.processing">Posting Progres</UiButton>
                        </div>
                    </form>

                    <div class="space-y-3">
                        <div v-for="up in updates" :key="up.id" class="rounded-[10px] border border-[#D7E1DA] p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[13px] font-bold text-[#18312B]">{{ up.title }}</p>
                                <StatusBadge variant="terbit">{{ up.milestone_pct }}%</StatusBadge>
                            </div>
                            <p class="text-[12px] text-[#5A6D65] mt-1">{{ up.notes }}</p>
                            <p class="text-[11px] text-[#5A6D65] mt-2">Oleh {{ up.full_name }}</p>
                        </div>
                    </div>
                </UiCard>

                <UiCard class="space-y-3">
                    <h2 class="text-[16px] font-bold text-[#18312B]">Tim &amp; Mentor ({{ members.length }})</h2>
                    <div class="divide-y divide-[#D7E1DA]">
                        <div v-for="m in members" :key="m.id" class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[13px] font-semibold text-[#18312B] truncate">{{ m.full_name }}</p>
                                <p class="text-[11px] text-[#5A6D65]">{{ m.role }} · {{ m.yota_id }}</p>
                            </div>
                            <CheckCircle2 v-if="m.membership_status === 'active'" class="h-4 w-4 text-[#176C52] shrink-0" />
                        </div>
                    </div>
                </UiCard>
            </div>
        </div>
    </HubLayout>
</template>
