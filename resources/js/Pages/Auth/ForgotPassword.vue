<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Mail, Send, ShieldCheck } from 'lucide-vue-next';

const page = usePage();
const form = useForm({
    email: '',
});

const submit = () => {
    form.post('/forgot-password');
};
</script>

<template>
    <Head title="Lupa Kata Sandi · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-10 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-md rounded-3xl border border-[#D8E0DD] bg-white p-8 shadow-sm">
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

            <h1 class="text-xl font-extrabold text-slate-900">Lupa Kata Sandi</h1>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                Masukkan email akun SIYOTA ID Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi melalui SIYOTA Core.
            </p>

            <div v-if="page.props.flash?.success" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-semibold text-emerald-800">
                {{ page.props.flash.success }}
            </div>

            <form @submit.prevent="submit" class="mt-5 space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Email Terdaftar</label>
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

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:opacity-60"
                >
                    <Send class="h-4 w-4" />
                    <span>{{ form.processing ? 'Mengirim Tautan...' : 'Kirim Tautan Reset' }}</span>
                </button>
            </form>
        </div>
    </div>
</template>
