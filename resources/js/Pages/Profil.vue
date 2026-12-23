<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import YotaIdCard from '../Components/YotaIdCard.vue';

defineProps({
    journey: { type: Array, default: () => [] },
    preference: { type: Object, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const demoAuthEnabled = computed(() => Boolean(page.props.demoAuthEnabled));

const demoSignIn = () => router.post('/auth/demo-login');
</script>

<template>
    <Head title="Profil" />
    <HubLayout>
        <div v-if="user" class="space-y-6">
            <YotaIdCard :user="user" />

            <!-- Bio & Interests -->
            <section class="rounded-2xl bg-white p-6 border border-slate-200/70 space-y-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Tentang Saya</h2>
                    <p class="text-sm text-slate-600 mt-1">{{ user.bio || 'Belum ada bio singkat.' }}</p>
                    <p v-if="user.region" class="text-xs text-slate-500 mt-2">Wilayah: {{ user.region }}</p>
                </div>

                <div v-if="user.interests?.length">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Minat & Bidang</h3>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="interest in user.interests"
                            :key="interest"
                            class="px-3 py-1 rounded-full bg-[#F2F5F0] text-[#144D29] text-xs font-medium"
                        >
                            {{ interest }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- My Journey -->
            <section class="rounded-2xl bg-white p-6 border border-slate-200/70 space-y-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Perjalanan Saya (My Journey)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Rekam jejak kontribusi dan pembelajaran lintas platform YOTA.</p>
                </div>

                <ol class="relative border-s border-emerald-200 ms-3 space-y-5">
                    <li v-for="item in journey" :key="item.id" class="ms-5">
                        <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full bg-[#144D29] ring-4 ring-white" />
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-[#F2F5F0] text-[#144D29] text-[10px] font-bold uppercase">
                                {{ item.source_app }}
                            </span>
                            <time class="text-xs text-slate-400">
                                {{ new Date(item.occurred_at).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) }}
                            </time>
                        </div>
                        <h3 class="font-semibold text-sm text-slate-900 mt-1">{{ item.title }}</h3>
                        <p class="text-xs text-slate-600 mt-0.5">{{ item.description }}</p>
                    </li>
                </ol>
            </section>
        </div>

        <div v-else class="rounded-2xl bg-white p-8 border border-slate-200/70 text-center space-y-4">
            <h1 class="text-xl font-bold text-slate-900">Masuk untuk melihat Profil & YOTA ID</h1>
            <p class="text-sm text-slate-600 max-w-md mx-auto">
                Kartu digital YOTA ID, QR koneksi, dan Perjalanan Saya tersedia setelah kamu masuk menggunakan satu akun YOTA.
            </p>
            <div class="flex justify-center gap-3">
                <a href="/auth/login" class="px-5 py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium">
                    Masuk dengan YOTA ID
                </a>
                <button
                    v-if="demoAuthEnabled"
                    @click="demoSignIn"
                    class="px-5 py-2.5 rounded-xl border border-[#144D29]/30 text-[#144D29] text-sm font-medium"
                >
                    Masuk Akun Demo
                </button>
            </div>
        </div>
    </HubLayout>
</template>
