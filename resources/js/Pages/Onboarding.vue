<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import { Check, Compass } from 'lucide-vue-next';

const props = defineProps({
    availableInterests: { type: Array, default: () => [] },
});

const user = usePage().props.auth?.user ?? {};
const form = useForm({
    region: user.region || '',
    bio: user.bio || '',
    interests: Array.isArray(user.interests) ? [...user.interests] : [],
});

const toggleInterest = (item) => {
    const idx = form.interests.indexOf(item);
    if (idx >= 0) form.interests.splice(idx, 1);
    else if (form.interests.length < 6) form.interests.push(item);
};

const submit = () => form.post('/onboarding');
</script>

<template>
    <Head title="Kenali Perjalananmu · YOTA HUB" />
    <HubLayout :show-rail="false">
        <div class="max-w-3xl mx-auto space-y-5">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Onboarding</p>
                <h1 class="text-[24px] font-bold text-[#18312B] mt-1">Kenali perjalananmu di YOTA HUB</h1>
                <p class="text-[13px] text-[#5A6D65] mt-1">Pilih minat dan domisili agar rekomendasi kegiatan, challenge, dan komunitas lebih relevan.</p>
            </div>

            <UiCard>
                <form @submit.prevent="submit" class="space-y-5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#18312B] mb-1.5">Domisili (Kota / Kabupaten)</label>
                        <input v-model="form.region" type="text" required placeholder="Contoh: Bandung, Jawa Barat"
                               class="w-full rounded-[10px] border border-[#D7E1DA] bg-white px-3.5 py-2.5 text-[13px] text-[#18312B] focus:border-[#176C52] focus:outline-none" />
                        <p v-if="form.errors.region" class="text-[12px] text-[#903B37] mt-1">{{ form.errors.region }}</p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#18312B] mb-2">Pilih minat kontribusi (minimal 1)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                v-for="item in availableInterests"
                                :key="item"
                                type="button"
                                @click="toggleInterest(item)"
                                class="v7-touch flex items-center justify-between rounded-[10px] border px-3.5 py-2.5 text-[13px] font-semibold transition text-left"
                                :class="form.interests.includes(item)
                                    ? 'bg-[#E6EFE9] border-[#176C52] text-[#153C34]'
                                    : 'bg-white border-[#D7E1DA] text-[#5A6D65] hover:bg-[#F4F6F4]'"
                            >
                                <span>{{ item }}</span>
                                <Check v-if="form.interests.includes(item)" class="h-4 w-4 text-[#176C52]" />
                            </button>
                        </div>
                        <p v-if="form.errors.interests" class="text-[12px] text-[#903B37] mt-1">{{ form.errors.interests }}</p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-semibold text-[#18312B] mb-1.5">Bio Singkat (Opsional)</label>
                        <textarea v-model="form.bio" rows="3" placeholder="Ceritakan minat atau peran yang ingin Anda jalankan..."
                                  class="w-full rounded-[10px] border border-[#D7E1DA] bg-white px-3.5 py-2.5 text-[13px] text-[#18312B] focus:border-[#176C52] focus:outline-none" />
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <UiButton variant="secondary" href="/">Lewati dulu</UiButton>
                        <UiButton type="submit" :disabled="form.processing">
                            <Compass class="h-4 w-4" /> Simpan &amp; Lanjutkan
                        </UiButton>
                    </div>
                </form>
            </UiCard>
        </div>
    </HubLayout>
</template>
