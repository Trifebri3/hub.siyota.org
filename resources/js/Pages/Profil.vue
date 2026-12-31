<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import YotaIdCard from '../Components/YotaIdCard.vue';
import { Camera, CheckCircle2 } from 'lucide-vue-next';

defineProps({
    journey: { type: Array, default: () => [] },
    preference: { type: Object, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));
const activeTab = ref('journey');
const avatarInput = ref(null);

const demoSignIn = () => router.post('/auth/demo-login');

const uploadAvatar = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    router.post('/profil/avatar', { avatar: file }, { forceFormData: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Profil Saya" />
    <HubLayout>
        <div v-if="user" class="space-y-6">
            <!-- Scenic Profile Header Card (Matching Mockup) -->
            <section class="rounded-3xl bg-white border border-slate-200/80 overflow-hidden shadow-2xs">
                <div class="h-32 sm:h-40 relative bg-[#17644E]">
                    <img
                        src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=75"
                        alt="Cover"
                        class="w-full h-full object-cover opacity-80"
                    />
                </div>
                <div class="px-6 pb-6 -mt-12 text-center relative z-10">
                    <div class="relative inline-block">
                        <div class="h-24 w-24 rounded-full bg-[#17644E] text-white text-2xl font-bold flex items-center justify-center mx-auto border-4 border-white shadow-md overflow-hidden">
                            <img
                                v-if="user.avatar_url"
                                :src="user.avatar_url"
                                :alt="user.full_name"
                                class="h-full w-full object-cover"
                            />
                            <span v-else>{{ user.full_name?.slice(0, 2).toUpperCase() }}</span>
                        </div>
                        <button
                            type="button"
                            @click="avatarInput?.click()"
                            title="Ganti Foto Profil"
                            class="absolute bottom-0 right-0 h-8 w-8 rounded-full bg-white border border-slate-200 text-[#17644E] shadow-sm flex items-center justify-center hover:bg-emerald-50 transition"
                        >
                            <Camera class="w-4 h-4" />
                        </button>
                        <input
                            ref="avatarInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="uploadAvatar"
                        />
                    </div>
                    <h1 class="text-xl font-bold text-slate-900 mt-3">{{ user.full_name }}</h1>
                    <p class="text-xs font-mono font-semibold text-slate-500 mt-0.5">YOTA ID: {{ user.yota_id }}</p>
                    <span class="inline-flex items-center gap-1 mt-2 px-3 py-1 rounded-full bg-[#E8F3EB] text-[#17644E] text-xs font-bold">
                        <CheckCircle2 class="w-3.5 h-3.5" /> Anggota Aktif
                    </span>
                    <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto mt-2.5">
                        {{ user.bio || 'Penggerak komunitas, relawan, dan pembelajar aktif di ekosistem YOTA.' }}
                    </p>

                    <!-- 4-Column Stats Row -->
                    <div class="grid grid-cols-4 gap-2 max-w-md mx-auto mt-5 pt-4 border-t border-slate-100">
                        <div>
                            <p class="text-lg font-bold text-slate-900">12</p>
                            <p class="text-[11px] text-slate-500">Kegiatan</p>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-900">4</p>
                            <p class="text-[11px] text-slate-500">Kelas</p>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-900">2</p>
                            <p class="text-[11px] text-slate-500">Proyek</p>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-900">{{ journey.length }}</p>
                            <p class="text-[11px] text-slate-500">Kontribusi</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tabs: My Journey | QR YOTA ID | Minat -->
            <div class="flex gap-2">
                <button
                    v-for="t in [
                        { key: 'journey', label: 'Perjalanan Saya (My Journey)' },
                        { key: 'qr', label: 'Kartu & QR YOTA ID' },
                    ]"
                    :key="t.key"
                    @click="activeTab = t.key"
                    class="px-4 py-2 rounded-full text-xs font-semibold transition"
                    :class="activeTab === t.key ? 'bg-[#17644E] text-white' : 'bg-white border border-slate-200 text-slate-700'"
                >
                    {{ t.label }}
                </button>
            </div>

            <YotaIdCard v-if="activeTab === 'qr'" :user="user" />

            <section v-else class="rounded-2xl bg-white p-6 border border-slate-200/80 space-y-4">
                <h2 class="font-bold text-base text-slate-900">Perjalanan Saya (My Journey)</h2>
                <ol class="relative border-s-2 border-emerald-200 ms-3 space-y-5">
                    <li v-for="item in journey" :key="item.id" class="ms-5">
                        <span class="absolute -start-[9px] mt-1 h-4 w-4 rounded-full bg-[#17644E] ring-4 ring-white" />
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-[#E8F3EB] text-[#17644E] text-[10px] font-bold uppercase">
                                {{ item.source_app }}
                            </span>
                            <time class="text-xs text-slate-400">
                                {{ new Date(item.occurred_at).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) }}
                            </time>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900 mt-1">{{ item.title }}</h3>
                        <p class="text-xs text-slate-600 mt-0.5">{{ item.description }}</p>
                    </li>
                </ol>
            </section>
        </div>

        <div v-else class="rounded-3xl bg-white p-8 border border-slate-200/80 text-center space-y-4">
            <h1 class="text-xl font-bold text-slate-900">Masuk untuk melihat Profil &amp; QR YOTA ID</h1>
            <p class="text-sm text-slate-600 max-w-md mx-auto">
                Satu akun Google untuk Kartu Digital YOTA ID, Perjalanan Saya, dan akses ke seluruh ekosistem YOTA.
            </p>
            <div class="flex justify-center gap-3">
                <a href="/auth/login" class="px-5 py-2.5 rounded-xl bg-[#17644E] text-white text-sm font-semibold">
                    Masuk / Daftar dengan Google
                </a>
                <button v-if="demoAuthEnabled" @click="demoSignIn" class="px-5 py-2.5 rounded-xl border border-slate-200 text-[#17644E] text-sm font-semibold">
                    Masuk Akun Demo
                </button>
            </div>
        </div>
    </HubLayout>
</template>
