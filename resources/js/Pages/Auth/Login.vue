<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, KeyRound, Lock, Mail, ShieldCheck, UserPlus } from 'lucide-vue-next';

defineProps({
    coreUrl: { type: String, default: '' },
});

const page = usePage();

const form = useForm({
    email: '',
    password: '',
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-10 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-4xl grid grid-cols-1 lg:grid-cols-[1.05fr_1fr] overflow-hidden rounded-3xl border border-[#D8E0DD] bg-white shadow-sm">
            <!-- Sisi Kiri: Identitas Ekosistem -->
            <div class="bg-gradient-to-br from-[#0f4734] via-[#163A35] to-[#0b2b20] p-8 sm:p-10 text-white flex flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-100">
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>SIYOTA Single Sign-On</span>
                    </div>
                    <h1 class="mt-5 text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        Masuk ke YOTA HUB
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-100/90">
                        Satu akun SIYOTA ID terhubung ke seluruh layanan ekosistem: YOTA HUB, YOTA EDU, dan YOTA OS.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <div class="inline-flex items-center gap-2 rounded-xl bg-white/95 px-3 py-1.5 shadow-sm">
                            <img src="/images/yota-hub-icon.png" alt="YOTA Hub" class="h-5 w-5 object-contain" />
                            <span class="text-xs font-bold text-[#163A35]">HUB</span>
                        </div>
                        <div class="inline-flex items-center gap-2 rounded-xl bg-white/95 px-3 py-1.5 shadow-sm">
                            <img src="/images/yota-edu-icon.png" alt="YOTA Edu" class="h-5 w-5 object-contain" />
                            <span class="text-xs font-bold text-[#0f4c81]">EDU</span>
                        </div>
                        <div class="inline-flex items-center gap-2 rounded-xl bg-white/95 px-3 py-1.5 shadow-sm">
                            <img src="/images/yota-os-icon.png" alt="YOTA OS" class="h-5 w-5 object-contain" />
                            <span class="text-xs font-bold text-[#5b21b6]">OS</span>
                        </div>
                    </div>
                </div>

                <div class="mt-8 space-y-3 border-t border-white/15 pt-6 text-xs text-emerald-100/90">
                    <div class="flex items-center justify-between">
                        <span>Portal Utama</span>
                        <span class="font-semibold text-white">hub.siyota.or.id</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Pusat Identitas</span>
                        <span class="font-semibold text-white">SIYOTA Core SSO</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Website Resmi</span>
                        <a href="https://siyota.or.id" class="font-semibold text-white underline-offset-2 hover:underline">siyota.or.id</a>
                    </div>
                </div>
            </div>

            <!-- Sisi Kanan: Pilihan Login Google atau Biasa -->
            <div class="p-8 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-slate-900">Pilih Metode Masuk</h2>
                    <p class="mt-1 text-xs text-slate-500">Gunakan akun Google atau email & kata sandi SIYOTA ID Anda.</p>
                </div>

                <div v-if="page.props.flash?.success" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
                    {{ page.props.flash.success }}
                </div>

                <!-- Login with Google -->
                <a
                    href="/auth/login?provider=google"
                    class="flex w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 py-3 text-xs font-bold text-slate-800 shadow-xs transition hover:bg-slate-50"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z" />
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z" />
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z" />
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z" />
                    </svg>
                    <span>Masuk dengan Google (SSO)</span>
                </a>

                <div class="my-5 flex items-center gap-3">
                    <div class="h-px flex-1 bg-slate-200" />
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">atau masuk biasa</span>
                    <div class="h-px flex-1 bg-slate-200" />
                </div>

                <!-- Login Biasa (Sinkron SIYOTA Core) -->
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email SIYOTA ID</label>
                        <div class="relative">
                            <Mail class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="nama@email.com"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Kata Sandi</label>
                        <div class="relative">
                            <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:opacity-60"
                    >
                        <span>{{ form.processing ? 'Memverifikasi...' : 'Masuk ke YOTA HUB' }}</span>
                        <ArrowRight class="h-4 w-4" />
                    </button>
                </form>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <a href="/auth/login?provider=standard" class="inline-flex items-center gap-1 font-semibold text-slate-600 hover:text-[#0f4734]">
                        <KeyRound class="h-3.5 w-3.5" />
                        <span>Portal SSO SIYOTA Core</span>
                    </a>
                    <Link href="/forgot-password" class="font-semibold text-[#0f4734] hover:underline">
                        Lupa kata sandi?
                    </Link>
                </div>

                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-900">Belum punya akun SIYOTA?</p>
                        <p class="text-[11px] text-slate-500">Buat akun baru yang langsung sinkron ke SIYOTA Core.</p>
                    </div>
                    <Link
                        href="/register"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-[#0f4734] bg-white px-3.5 py-2 text-xs font-bold text-[#0f4734] transition hover:bg-emerald-50"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>Buat Akun</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
