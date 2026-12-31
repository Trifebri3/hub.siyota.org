<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { Megaphone, Plus, Target, Trash2 } from 'lucide-vue-next';

defineProps({
    banners: Array,
    missions: Array,
});

const bannerForm = useForm({
    badge: 'PROGRAM PRIORITAS',
    title: '',
    subtitle: '',
    cta_label: 'Lihat Detail',
    cta_url: '/kegiatan',
    is_active: true,
});

const missionForm = useForm({
    title: '',
    category: 'siaga',
    xp_reward: 25,
    target_url: '/siaga',
});
</script>

<template>
    <HubLayout>
        <Head title="Admin Studio — Banner & Siaga Mission" />

        <div class="space-y-6">
            <div>
                <span class="px-2.5 py-0.5 rounded-[7px] bg-[#163A35] text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                    ADMIN WORKSPACE · V6 PROFESSIONAL
                </span>
                <h1 class="text-2xl font-bold text-[#182B2A] mt-2">Banner Manager &amp; Siaga Mission Studio</h1>
            </div>

            <div class="grid lg:grid-cols-2 gap-6 items-start">
                <!-- Banner Manager -->
                <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                        <Megaphone class="w-4 h-4 text-[#17644E]" /> Banner Manager Beranda
                    </h2>
                    <div class="space-y-2">
                        <div v-for="b in banners" :key="b.id" class="rounded-[9px] bg-[#F3F5F4] border border-[#D8E0DD] p-3 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#182B2A] truncate">{{ b.title }}</p>
                                <p class="text-[11px] text-slate-500">{{ b.is_active ? 'Aktif' : 'Nonaktif' }} · {{ b.cta_url }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="router.patch(`/admin/studio/banners/${b.id}/toggle`)" class="px-2.5 py-1 rounded-[7px] border border-[#D8E0DD] bg-white font-semibold">
                                    {{ b.is_active ? 'Matikan' : 'Aktifkan' }}
                                </button>
                                <button type="button" @click="router.delete(`/admin/studio/banners/${b.id}`)" class="p-1.5 rounded-[7px] text-rose-600 hover:bg-rose-50">
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="bannerForm.post('/admin/studio/banners', { onSuccess: () => bannerForm.reset('title', 'subtitle') })" class="space-y-2.5 pt-3 border-t border-[#D8E0DD]">
                        <input v-model="bannerForm.badge" placeholder="Label badge..." class="w-full rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                        <input v-model="bannerForm.title" placeholder="Judul banner..." required class="w-full rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                        <textarea v-model="bannerForm.subtitle" rows="2" placeholder="Keterangan singkat..." class="w-full rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="bannerForm.cta_label" placeholder="Teks tombol" required class="rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                            <input v-model="bannerForm.cta_url" placeholder="/kegiatan" required class="rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-[9px] bg-[#17644E] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5">
                            <Plus class="w-4 h-4" /> Tambah Banner
                        </button>
                    </form>
                </section>

                <!-- Siaga Mission Studio -->
                <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                        <Target class="w-4 h-4 text-[#17644E]" /> Siaga Mission Studio
                    </h2>
                    <div class="space-y-2">
                        <div v-for="m in missions" :key="m.id" class="rounded-[9px] bg-[#F3F5F4] border border-[#D8E0DD] p-3 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#182B2A] truncate">{{ m.title }}</p>
                                <p class="text-[11px] text-slate-500 uppercase">{{ m.category }} · +{{ m.xp_reward }} XP · {{ m.is_active ? 'Aktif' : 'Nonaktif' }}</p>
                            </div>
                            <button type="button" @click="router.patch(`/admin/studio/missions/${m.id}/toggle`)" class="px-2.5 py-1 rounded-[7px] border border-[#D8E0DD] bg-white font-semibold shrink-0">
                                {{ m.is_active ? 'Matikan' : 'Aktifkan' }}
                            </button>
                        </div>
                    </div>

                    <form @submit.prevent="missionForm.post('/admin/studio/missions', { onSuccess: () => missionForm.reset('title') })" class="space-y-2.5 pt-3 border-t border-[#D8E0DD]">
                        <input v-model="missionForm.title" placeholder="Judul misi harian..." required class="w-full rounded-[8px] border border-[#D8E0DD] px-3 py-2 text-xs" />
                        <div class="grid grid-cols-3 gap-2">
                            <select v-model="missionForm.category" class="rounded-[8px] border border-[#D8E0DD] bg-white px-2.5 py-2 text-xs">
                                <option value="siaga">Siaga</option>
                                <option value="beranda">Beranda</option>
                                <option value="jelajah">Jelajah</option>
                                <option value="komunitas">Komunitas</option>
                            </select>
                            <input v-model.number="missionForm.xp_reward" type="number" min="5" max="500" class="rounded-[8px] border border-[#D8E0DD] px-2.5 py-2 text-xs" />
                            <input v-model="missionForm.target_url" placeholder="/siaga" class="rounded-[8px] border border-[#D8E0DD] px-2.5 py-2 text-xs" />
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-[9px] bg-[#163A35] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5">
                            <Plus class="w-4 h-4" /> Publikasikan Misi
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </HubLayout>
</template>
