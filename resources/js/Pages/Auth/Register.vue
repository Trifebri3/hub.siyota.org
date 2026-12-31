<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Circle,
    Eye,
    EyeOff,
    Lock,
    Mail,
    MapPin,
    Phone,
    ShieldCheck,
    User,
    UserPlus,
} from 'lucide-vue-next';

const form = useForm({
    full_name: '',
    email: '',
    phone: '',
    region: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirm = ref(false);

const rules = computed(() => {
    const p = form.password || '';
    const lower = p.toLowerCase();
    const notWeak = p.length > 0 && !['password', '123456', 'qwerty', 'admin123', 'siyota'].some((w) => lower.includes(w));

    return [
        { label: 'Minimal 8 karakter', ok: p.length >= 8 },
        { label: 'Huruf kapital (A-Z) & huruf kecil (a-z)', ok: /[A-Z]/.test(p) && /[a-z]/.test(p) },
        { label: 'Minimal 1 angka (0-9)', ok: /[0-9]/.test(p) },
        { label: 'Minimal 1 simbol (! @ # $ % _ -)', ok: /[^A-Za-z0-9]/.test(p) },
        { label: 'Bukan kata sandi umum & cocok dengan konfirmasi', ok: notWeak && p === form.password_confirmation && form.password_confirmation.length > 0 },
    ];
});

const passedCount = computed(() => rules.value.filter((r) => r.ok).length);
const allPasswordValid = computed(() => passedCount.value === rules.value.length);

const strengthLabel = computed(() => {
    if (!form.password) return { text: 'Belum diisi', color: 'text-slate-400', bar: 'bg-slate-200', width: '0%' };
    if (passedCount.value <= 2) return { text: 'Lemah', color: 'text-rose-600', bar: 'bg-rose-500', width: '35%' };
    if (passedCount.value <= 4) return { text: 'Sedang', color: 'text-amber-600', bar: 'bg-amber-500', width: '70%' };
    return { text: 'Kuat', color: 'text-emerald-700', bar: 'bg-emerald-600', width: '100%' };
});

const submit = () => {
    if (!allPasswordValid.value) return;
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Buat Akun SIYOTA · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-8 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-5xl grid grid-cols-1 lg:grid-cols-[0.95fr_1.25fr] overflow-hidden rounded-3xl border border-[#D8E0DD] bg-white shadow-sm">
            <!-- Panel Kiri -->
            <div class="bg-gradient-to-br from-[#0f4734] via-[#163A35] to-[#0b2b20] p-8 sm:p-10 text-white flex flex-col justify-between">
                <div>
                    <Link href="/login" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-100 hover:text-white transition">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span>Kembali ke halaman masuk</span>
                    </Link>

                    <div class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-100">
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>SIYOTA Core Single Sign-On</span>
                    </div>

                    <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        Buat Akun SIYOTA ID
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-100/90">
                        Satu identitas terintegrasi untuk mengakses YOTA HUB, YOTA EDU, dan program kerelawanan resmi Yayasan Yota Wujudkan Asa.
                    </p>

                    <div class="mt-7 space-y-3 rounded-2xl border border-white/15 bg-white/5 p-4 text-xs text-emerald-50">
                        <p class="font-bold text-white">Ketentuan Keamanan Akun:</p>
                        <ul class="space-y-2 text-emerald-100/90">
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-300" />
                                <span>Wajib verifikasi email melalui tautan resmi SIYOTA Core sebelum masuk.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-300" />
                                <span>Kata sandi wajib kombinasi huruf kapital, huruf kecil, angka, dan simbol.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <CheckCircle2 class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-300" />
                                <span>Otomatis mendapatkan YOTA ID unik setelah pendaftaran.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-8 border-t border-white/15 pt-5 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-100/80">
                    <span>Sudah punya akun? <Link href="/login" class="font-bold text-white underline underline-offset-2">Masuk di sini</Link></span>
                    <Link href="/forgot-password" class="font-semibold text-emerald-200 hover:text-white underline underline-offset-2">Lupa kata sandi?</Link>
                </div>
            </div>

            <!-- Panel Kanan: Form -->
            <div class="p-8 sm:p-10">
                <h2 class="text-xl font-bold text-slate-900">Lengkapi Data Pendaftaran</h2>
                <p class="mt-1 text-xs text-slate-500">Pastikan email aktif karena tautan verifikasi akan dikirim ke kotak masuk Anda.</p>

                <form @submit.prevent="submit" class="mt-6 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Lengkap *</label>
                        <div class="relative">
                            <User class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="form.full_name"
                                type="text"
                                required
                                minlength="3"
                                placeholder="Nama sesuai identitas"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <p v-if="form.errors.full_name" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.full_name }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email Aktif *</label>
                        <div class="relative">
                            <Mail class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="nama@email.com"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nomor WhatsApp (Opsional)</label>
                            <div class="relative">
                                <Phone class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                                <input
                                    v-model="form.phone"
                                    type="text"
                                    placeholder="08xxxxxxxxxx"
                                    class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Kota / Kabupaten (Opsional)</label>
                            <div class="relative">
                                <MapPin class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                                <input
                                    v-model="form.region"
                                    type="text"
                                    placeholder="Contoh: Bandung"
                                    class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Kata Sandi *</label>
                            <div class="relative">
                                <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    placeholder="Buat sandi kuat"
                                    class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-10 text-sm focus:border-[#0f4734] focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi *</label>
                            <div class="relative">
                                <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                                <input
                                    v-model="form.password_confirmation"
                                    :type="showConfirm ? 'text' : 'password'"
                                    required
                                    placeholder="Ulangi kata sandi"
                                    class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-10 text-sm focus:border-[#0f4734] focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="showConfirm = !showConfirm"
                                    class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600"
                                >
                                    <EyeOff v-if="showConfirm" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Indikator Kekuatan Kata Sandi -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-700">Kekuatan Kata Sandi</span>
                            <span :class="strengthLabel.color" class="font-bold">{{ strengthLabel.text }}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div :class="strengthLabel.bar" class="h-full transition-all duration-300" :style="{ width: strengthLabel.width }" />
                        </div>
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 pt-1">
                            <div
                                v-for="(rule, idx) in rules"
                                :key="idx"
                                :class="rule.ok ? 'text-emerald-700 font-semibold' : 'text-slate-500'"
                                class="flex items-center gap-1.5 text-[11px]"
                            >
                                <CheckCircle2 v-if="rule.ok" class="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                                <Circle v-else class="h-3.5 w-3.5 shrink-0 text-slate-300" />
                                <span>{{ rule.label }}</span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || !allPasswordValid"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3.5 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <UserPlus class="h-4 w-4" />
                        <span>{{ form.processing ? 'Mendaftarkan ke SIYOTA Core...' : 'Daftar & Kirim Verifikasi Email' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
