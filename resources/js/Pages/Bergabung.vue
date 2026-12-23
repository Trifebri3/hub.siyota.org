<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';

defineProps({
    applications: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const form = useForm({
    application_type: 'volunteer',
    motivation: '',
    skills: [],
});

const skillOptions = ['Teknologi', 'Lingkungan', 'Mitigasi Bencana', 'Pendidikan', 'Pertanian', 'Desain & Media'];

const toggleSkill = (skill) => {
    const idx = form.skills.indexOf(skill);
    if (idx === -1) form.skills.push(skill);
    else form.skills.splice(idx, 1);
};

const submit = () => {
    form.post('/bergabung', {
        preserveScroll: true,
        onSuccess: () => form.reset('motivation', 'skills'),
    });
};
</script>

<template>
    <Head title="Bergabung" />
    <HubLayout>
        <div class="max-w-2xl space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Bergabung Bersama YOTA</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Ajukan diri menjadi Volunteer atau Anggota YOTA. Registrasi akun, seleksi volunteer, dan keanggotaan diproses transparan.
                </p>
            </div>

            <form v-if="user" @submit.prevent="submit" class="rounded-2xl bg-white p-6 border border-slate-200/70 space-y-5">
                <div class="space-y-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pilihan Peran</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="form.application_type = 'volunteer'"
                            class="p-3.5 rounded-xl border text-left transition"
                            :class="form.application_type === 'volunteer' ? 'border-[#144D29] bg-emerald-50/50' : 'border-slate-200'"
                        >
                            <p class="font-semibold text-sm text-slate-900">Volunteer YOTA</p>
                            <p class="text-xs text-slate-500 mt-0.5">Terlibat langsung di kegiatan & proyek.</p>
                        </button>
                        <button
                            type="button"
                            @click="form.application_type = 'membership'"
                            class="p-3.5 rounded-xl border text-left transition"
                            :class="form.application_type === 'membership' ? 'border-[#144D29] bg-emerald-50/50' : 'border-slate-200'"
                        >
                            <p class="font-semibold text-sm text-slate-900">Anggota YOTA</p>
                            <p class="text-xs text-slate-500 mt-0.5">Keanggotaan resmi & akses komunitas penuh.</p>
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Minat & Keahlian</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="skill in skillOptions"
                            :key="skill"
                            type="button"
                            @click="toggleSkill(skill)"
                            class="px-3 py-1.5 rounded-full text-xs font-medium transition"
                            :class="form.skills.includes(skill) ? 'bg-[#144D29] text-white' : 'bg-[#F2F5F0] text-slate-700'"
                        >
                            {{ skill }}
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Motivasi Bergabung</label>
                    <textarea
                        v-model="form.motivation"
                        rows="4"
                        required
                        placeholder="Ceritakan singkat kenapa kamu ingin berkontribusi bersama YOTA..."
                        class="w-full rounded-xl border border-slate-200 p-3 text-sm focus:border-[#144D29] focus:outline-none"
                    />
                    <p v-if="form.errors.motivation" class="text-xs text-rose-600">{{ form.errors.motivation }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full py-2.5 rounded-xl bg-[#144D29] text-white text-sm font-medium hover:bg-[#0F3B1F] transition disabled:opacity-60"
                >
                    Kirim Pengajuan
                </button>
            </form>

            <section v-if="applications.length" class="space-y-3">
                <h2 class="font-semibold text-slate-900">Riwayat Pengajuanmu</h2>
                <div class="space-y-2">
                    <div
                        v-for="app in applications"
                        :key="app.id"
                        class="rounded-2xl bg-white p-4 border border-slate-200/70 flex items-center justify-between"
                    >
                        <div>
                            <p class="font-semibold text-sm text-slate-900 capitalize">{{ app.application_type }}</p>
                            <p class="text-xs text-slate-500 line-clamp-1">{{ app.motivation }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-[#144D29] text-xs font-semibold uppercase">
                            {{ app.status }}
                        </span>
                    </div>
                </div>
            </section>
        </div>
    </HubLayout>
</template>
