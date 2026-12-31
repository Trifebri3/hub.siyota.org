<script setup>
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { CheckSquare, HelpCircle, Lock, PhoneCall, ShieldAlert } from 'lucide-vue-next';

const props = defineProps({
    todayCheckin: Object,
    history: Array,
    siagaMissions: Array,
    defaultBagItems: Array,
    defaultP3kItems: Array,
});

const checkinForm = useForm({
    status: props.todayCheckin?.status ?? 'sudah',
    notes: props.todayCheckin?.notes ?? '',
});

const bagChecked = ref([...(props.todayCheckin?.bag_checklist ?? [])]);
const p3kChecked = ref([...(props.todayCheckin?.p3k_checklist ?? [])]);
const homePlan = reactive({
    meeting_point: props.todayCheckin?.home_plan_private?.meeting_point ?? '',
    evacuation_route: props.todayCheckin?.home_plan_private?.evacuation_route ?? '',
    family_contact: props.todayCheckin?.home_plan_private?.family_contact ?? '',
});

const toggleItem = (listRef, item) => {
    const idx = listRef.value.indexOf(item);
    if (idx >= 0) {
        listRef.value.splice(idx, 1);
    } else {
        listRef.value.push(item);
    }
};

const submitCheckin = (status) => {
    checkinForm.status = status;
    checkinForm.post('/siaga/checkin', { preserveScroll: true });
};

const saveChecklists = () => {
    router.post('/siaga/checklist', {
        bag_checklist: bagChecked.value,
        p3k_checklist: p3kChecked.value,
        home_plan_private: { ...homePlan },
    }, { preserveScroll: true });
};

// Quiz Siaga Sederhana
const quizAnswers = reactive({ q1: '', q2: '' });
const submitQuiz = () => {
    let score = 0;
    if (quizAnswers.q1 === 'b') score += 50;
    if (quizAnswers.q2 === 'a') score += 50;
    router.post('/siaga/quiz', { score }, { preserveScroll: true });
};
</script>

<template>
    <HubLayout>
        <Head title="Siaga — Kesiapsiagaan Pribadi" />

        <div class="space-y-6">
            <div class="rounded-[12px] bg-[#163A35] text-white p-6 sm:p-7 space-y-2">
                <span class="px-2.5 py-0.5 rounded-[7px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                    SIAGA · KESIAPSIAGAAN WAJIB ANGGOTA
                </span>
                <h1 class="text-2xl font-bold tracking-tight">Cek Kesiapsiagaan Harian &amp; Rencana Siaga</h1>
                <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-2xl">
                    Tersedia untuk seluruh akun. Periksa perlengkapan sesuai kebutuhan, tidak harus membongkar tas setiap hari. Data rencana rumah bersifat privat dan tidak digunakan dalam ranking serta tidak ada penalti.
                </p>
            </div>

            <div class="grid lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 space-y-6">
                    <!-- Cek Harian Wajib -->
                    <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                        <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                            <ShieldAlert class="w-4 h-4 text-[#17644E]" /> 1. Cek Harian Wajib Hari Ini
                        </h2>
                        <textarea
                            v-model="checkinForm.notes"
                            rows="2"
                            placeholder="Catatan kondisi atau kebutuhan dukungan hari ini (opsional)..."
                            class="w-full rounded-[9px] border border-[#D8E0DD] px-3 py-2 text-xs"
                        />
                        <div class="grid sm:grid-cols-3 gap-2.5">
                            <button
                                type="button"
                                @click="submitCheckin('sudah')"
                                class="py-2.5 px-4 rounded-[9px] text-xs font-bold border transition"
                                :class="checkinForm.status === 'sudah' ? 'bg-[#17644E] text-white border-[#17644E]' : 'bg-white text-[#182B2A] border-[#D8E0DD] hover:border-[#17644E]'"
                            >
                                Sudah Siap
                            </button>
                            <button
                                type="button"
                                @click="submitCheckin('belum')"
                                class="py-2.5 px-4 rounded-[9px] text-xs font-bold border transition"
                                :class="checkinForm.status === 'belum' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-[#182B2A] border-[#D8E0DD] hover:border-amber-500'"
                            >
                                Belum Lengkap
                            </button>
                            <button
                                type="button"
                                @click="submitCheckin('perlu_bantuan')"
                                class="py-2.5 px-4 rounded-[9px] text-xs font-bold border transition"
                                :class="checkinForm.status === 'perlu_bantuan' ? 'bg-rose-700 text-white border-rose-700' : 'bg-white text-rose-700 border-rose-200 hover:bg-rose-50'"
                            >
                                Perlu Bantuan
                            </button>
                        </div>
                    </section>

                    <!-- Checklist Tas Siaga & P3K -->
                    <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-5">
                        <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                            <CheckSquare class="w-4 h-4 text-[#17644E]" /> 2. Checklist Tas Siaga &amp; Kotak P3K
                        </h2>

                        <div class="grid md:grid-cols-2 gap-5">
                            <div class="space-y-2">
                                <p class="text-xs font-bold text-[#163A35] uppercase tracking-wider">Tas Siaga Bencana</p>
                                <label
                                    v-for="item in defaultBagItems"
                                    :key="item"
                                    class="flex items-start gap-2.5 p-2.5 rounded-[8px] bg-[#F3F5F4] border border-[#D8E0DD] text-xs cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="bagChecked.includes(item)"
                                        @change="toggleItem(bagChecked, item)"
                                        class="mt-0.5 accent-[#17644E]"
                                    />
                                    <span>{{ item }}</span>
                                </label>
                            </div>

                            <div class="space-y-2">
                                <p class="text-xs font-bold text-[#163A35] uppercase tracking-wider">Perlengkapan P3K</p>
                                <label
                                    v-for="item in defaultP3kItems"
                                    :key="item"
                                    class="flex items-start gap-2.5 p-2.5 rounded-[8px] bg-[#F3F5F4] border border-[#D8E0DD] text-xs cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="p3kChecked.includes(item)"
                                        @change="toggleItem(p3kChecked, item)"
                                        class="mt-0.5 accent-[#17644E]"
                                    />
                                    <span>{{ item }}</span>
                                </label>
                            </div>
                        </div>

                        <!-- Rencana Rumah Privat -->
                        <div class="rounded-[10px] bg-[#F3F5F4] border border-[#D8E0DD] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-[#182B2A] flex items-center gap-1.5">
                                    <Lock class="w-3.5 h-3.5 text-[#17644E]" /> Rencana Darurat Rumah (Privat)
                                </p>
                                <span class="text-[10px] font-semibold text-slate-500">Tidak masuk ranking · Tanpa penalti</span>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-2.5">
                                <input v-model="homePlan.meeting_point" placeholder="Titik kumpul keluarga..." class="rounded-[8px] border border-[#D8E0DD] bg-white px-3 py-2 text-xs" />
                                <input v-model="homePlan.evacuation_route" placeholder="Jalur evakuasi utama..." class="rounded-[8px] border border-[#D8E0DD] bg-white px-3 py-2 text-xs" />
                                <input v-model="homePlan.family_contact" placeholder="Kontak keluarga inti..." class="rounded-[8px] border border-[#D8E0DD] bg-white px-3 py-2 text-xs" />
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="saveChecklists"
                            class="px-5 py-2.5 rounded-[9px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-bold transition"
                        >
                            Simpan Checklist &amp; Rencana Privat
                        </button>
                    </section>

                    <!-- Quiz Siaga -->
                    <section class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                        <h2 class="text-sm font-bold text-[#182B2A] flex items-center gap-2">
                            <HelpCircle class="w-4 h-4 text-[#17644E]" /> 3. Quiz Singkat Kesiapsiagaan
                        </h2>
                        <div class="space-y-3 text-xs">
                            <div>
                                <p class="font-bold text-[#182B2A] mb-1">1. Saat terjadi gempa di dalam ruangan, langkah pertama yang paling aman adalah:</p>
                                <label class="block py-1"><input type="radio" v-model="quizAnswers.q1" value="a" class="mr-2 accent-[#17644E]"> Segera menggunakan lift menuju lantai dasar</label>
                                <label class="block py-1"><input type="radio" v-model="quizAnswers.q1" value="b" class="mr-2 accent-[#17644E]"> Drop, Cover, Hold On (berlindung di bawah meja kokoh &amp; lindungi kepala)</label>
                            </div>
                            <div>
                                <p class="font-bold text-[#182B2A] mb-1">2. Berapa kebutuhan minimal cadangan air minum dalam Tas Siaga untuk 1 orang selama 3 hari?</p>
                                <label class="block py-1"><input type="radio" v-model="quizAnswers.q2" value="a" class="mr-2 accent-[#17644E]"> Minimal 2–3 liter per hari (sekitar 6 liter) dalam wadah tertutup rapat</label>
                                <label class="block py-1"><input type="radio" v-model="quizAnswers.q2" value="b" class="mr-2 accent-[#17644E]"> Tidak perlu menyiapkan air minum cadangan</label>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="submitQuiz"
                            class="px-4 py-2 rounded-[9px] bg-[#163A35] text-white text-xs font-bold"
                        >
                            Kirim Jawaban Quiz
                        </button>
                    </section>
                </div>

                <!-- Right Panel: 7-Day History & Support -->
                <aside class="lg:col-span-4 space-y-5">
                    <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat 7 Hari Terakhir</h3>
                        <div v-if="history?.length" class="divide-y divide-[#D8E0DD]">
                            <div v-for="(h, idx) in history" :key="idx" class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#182B2A]">{{ h.date }}</span>
                                <span class="px-2 py-0.5 rounded-[6px] bg-[#F3F5F4] text-[#17644E] font-bold uppercase text-[10px]">
                                    {{ h.status }}
                                </span>
                            </div>
                        </div>
                        <p v-else class="text-xs text-slate-500">Belum ada riwayat cek harian dalam 7 hari terakhir.</p>
                    </div>

                    <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                            <PhoneCall class="w-3.5 h-3.5 text-[#17644E]" /> Dukungan &amp; Koordinasi Darurat
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Jika Anda memilih status Perlu Bantuan, tim koordinasi YOTA dapat dihubungi langsung melalui saluran resmi:
                        </p>
                        <div class="rounded-[9px] bg-[#F3F5F4] border border-[#D8E0DD] p-3 text-xs space-y-1">
                            <p class="font-bold text-[#163A35]">Posko YOTA Disaster Resilience</p>
                            <p class="font-mono text-[#17644E]">WhatsApp: 0853-2206-8702</p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </HubLayout>
</template>
