<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lock, Mail, MapPin, Phone, ShieldCheck, User, UserPlus } from 'lucide-vue-next';

const form = useForm({
    full_name: '',
    email: '',
    phone: '',
    region: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Buat Akun SIYOTA · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-10 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-xl rounded-3xl border border-[#D8E0DD] bg-white p-8 sm:p-10 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <Link href="/login" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0f4734] hover:underline">
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke halaman masuk</span>
                </Link>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-[#0f4734]">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    <span>Sinkron SIYOTA Core SSO</span>
                </span>
            </div>

            <h1 class="text-2xl font-extrabold text-slate-900">Buat Akun SIYOTA ID</h1>
            <p class="mt-1 text-xs text-slate-500">
                Akun yang Anda buat di sini otomatis terdaftar di SIYOTA Core dan dapat digunakan untuk SSO ke HUB, EDU, dan OS.
            </p>

            <form @submit.prevent="submit" class="mt-6 space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Lengkap *</label>
                    <div class="relative">
                        <User class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="form.full_name"
                            type="text"
                            required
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
                                type="password"
                                required
                                minlength="8"
                                placeholder="Minimal 8 karakter"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-rose-600">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi *</label>
                        <div class="relative">
                            <Lock class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="form.password_confirmation"
                                type="password"
                                required
                                minlength="8"
                                placeholder="Ulangi kata sandi"
                                class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-3.5 text-sm focus:border-[#0f4734] focus:outline-none"
                            />
                        </div>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:opacity-60"
                >
                    <UserPlus class="h-4 w-4" />
                    <span>{{ form.processing ? 'Mendaftarkan ke SIYOTA Core...' : 'Buat Akun & Masuk Sekarang' }}</span>
                </button>
            </form>
        </div>
    </div>
</template>
