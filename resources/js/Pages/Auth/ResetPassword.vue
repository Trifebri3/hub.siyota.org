<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Circle, Eye, EyeOff, Lock, Mail, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email,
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
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Atur Ulang Kata Sandi · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-10 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-lg rounded-3xl border border-[#D8E0DD] bg-white p-8 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <Link href="/login" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0f4734] hover:underline">
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke masuk</span>
                </Link>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#0f4734]">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    <span>SIYOTA Core</span>
                </span>
            </div>

            <h1 class="text-xl font-extrabold text-slate-900">Atur Ulang Kata Sandi</h1>
            <p class="mt-1.5 text-xs text-slate-500">Buat kata sandi baru yang kuat untuk akun SIYOTA ID Anda.</p>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email</label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                        />
                    </div>
                    <p v-if="form.errors.email" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            placeholder="Buat sandi baru yang kuat"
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
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="form.password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            required
                            placeholder="Ulangi kata sandi baru"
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

                <!-- Indikator Kekuatan Kata Sandi -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-700">Kekuatan Kata Sandi</span>
                        <span :class="strengthLabel.color" class="font-bold">{{ strengthLabel.text }}</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                        <div :class="strengthLabel.bar" class="h-full transition-all duration-300" :style="{ width: strengthLabel.width }" />
                    </div>
                    <div class="grid grid-cols-1 gap-1.5 pt-1">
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
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <CheckCircle2 class="h-4 w-4" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Kata Sandi Baru' }}</span>
                </button>
            </form>
        </div>
    </div>
</template>
