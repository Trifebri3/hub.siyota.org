<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, MailCheck, Send, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    email: { type: String, default: '' },
});

const page = usePage();
const form = useForm({
    email: props.email,
});

const resend = () => {
    form.post('/email/resend-verification');
};
</script>

<template>
    <Head title="Verifikasi Email · YOTA HUB" />

    <div class="min-h-screen bg-[#F3F5F4] text-[#182B2A] flex flex-col justify-center py-10 px-4 sm:px-6">
        <div class="mx-auto w-full max-w-md rounded-3xl border border-[#D8E0DD] bg-white p-8 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <Link href="/login" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0f4734] hover:underline">
                    <ArrowLeft class="h-3.5 w-3.5" />
                    <span>Kembali ke masuk</span>
                </Link>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#0f4734]">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    <span>Wajib Verifikasi</span>
                </span>
            </div>

            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-[#0f4734]">
                <MailCheck class="h-6 w-6" />
            </div>

            <h1 class="mt-4 text-xl font-extrabold text-slate-900">Verifikasi Email Anda</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-600">
                Untuk keamanan ekosistem SIYOTA, Anda wajib memverifikasi email terlebih dahulu sebelum dapat masuk ke YOTA HUB. Silakan buka kotak masuk (atau folder spam) email Anda dan klik tautan verifikasi dari SIYOTA Core.
            </p>

            <div v-if="page.props.flash?.success" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
                {{ page.props.flash.success }}
            </div>
            <div v-if="page.props.flash?.error" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-800">
                {{ page.props.flash.error }}
            </div>

            <form @submit.prevent="resend" class="mt-5 space-y-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Email Akun</label>
                    <input
                        v-model="form.email"
                        type="email"
                        required
                        placeholder="nama@email.com"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#0f4734] focus:outline-none"
                    />
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0f4734] px-4 py-3 text-xs font-bold text-white transition hover:bg-[#0b3828] disabled:opacity-60"
                >
                    <Send class="h-4 w-4" />
                    <span>{{ form.processing ? 'Mengirim Ulang...' : 'Kirim Ulang Email Verifikasi' }}</span>
                </button>
            </form>

            <div class="mt-5 border-t border-slate-100 pt-4 text-center">
                <Link href="/login" class="text-xs font-bold text-[#0f4734] hover:underline">
                    Sudah klik tautan verifikasi? Masuk sekarang
                </Link>
            </div>
        </div>
    </div>
</template>
