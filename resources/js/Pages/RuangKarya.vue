<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import HubLayout from '@/Layouts/HubLayout.vue';
import { Calendar, Layers, Lightbulb, Plus, Sparkles } from 'lucide-vue-next';

const props = defineProps({
    works: { type: Array, default: () => [] },
});

const form = useForm({
    title: '',
    category: 'Inisiatif Sosial',
    description: '',
});

const submit = () => {
    form.post('/ruang-karya', {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'description'),
    });
};

const formatDate = (val) => {
    if (!val) return '-';
    const d = new Date(val);
    return Number.isNaN(d.getTime()) ? val : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>

<template>
    <HubLayout :show-rail="true">
        <Head title="Ruang Karya &amp; Gagasan" />

        <div class="space-y-6">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B6D6A] mb-1">
                    Saya / Ruang Karya &amp; Portofolio
                </div>
                <div class="rounded-[14px] bg-[#163A35] text-white p-6 sm:p-7 space-y-2">
                    <span class="px-2.5 py-0.5 rounded-[7px] bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase tracking-wider">
                        RUANG KARYA · PORTOFOLIO DAMPAK
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight">Karya, Riset, &amp; Gagasan Komunitas</h1>
                    <p class="text-xs sm:text-sm text-[#D8E0DD] max-w-2xl">
                        Dokumentasikan inisiatif, proyek lapangan, atau gagasan inovasi Anda sebagai bagian dari rekam jejak resmi di ekosistem YOTA.
                    </p>
                </div>
            </div>

            <div v-if="$page.props.flash?.status" class="rounded-[10px] bg-[#E8EFEC] border border-[#C5DDD4] px-4 py-3 text-xs font-semibold text-[#163A35]">
                {{ $page.props.flash.status }}
            </div>

            <!-- Form Tambah Karya -->
            <form @submit.prevent="submit" class="rounded-[12px] bg-white border border-[#D8E0DD] p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-[#182B2A] flex items-center gap-2">
                    <Plus class="w-4 h-4 text-[#17644E]" /> Tambah Karya atau Gagasan Baru
                </h2>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#182B2A] mb-1">Judul Karya / Gagasan</label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="Contoh: Modul Edukasi Siaga Banjir Anak"
                            class="w-full rounded-[9px] border border-[#D8E0DD] px-3 py-2 text-xs focus:border-[#17644E] focus:outline-none"
                        />
                        <p v-if="form.errors.title" class="text-[11px] text-red-600 mt-1">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#182B2A] mb-1">Kategori</label>
                        <select
                            v-model="form.category"
                            class="w-full rounded-[9px] border border-[#D8E0DD] px-3 py-2 text-xs focus:border-[#17644E] focus:outline-none bg-white"
                        >
                            <option value="Inisiatif Sosial">Inisiatif Sosial</option>
                            <option value="Kesiapsiagaan Bencana">Kesiapsiagaan Bencana</option>
                            <option value="Lingkungan & Iklim">Lingkungan &amp; Iklim</option>
                            <option value="Teknologi & Inovasi">Teknologi &amp; Inovasi</option>
                            <option value="Riset & Publikasi">Riset &amp; Publikasi</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#182B2A] mb-1">Deskripsi &amp; Dampak</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        required
                        placeholder="Jelaskan secara singkat tujuan, proses pengerjaan, dan dampak karya atau gagasan Anda..."
                        class="w-full rounded-[9px] border border-[#D8E0DD] px-3 py-2 text-xs focus:border-[#17644E] focus:outline-none"
                    ></textarea>
                    <p v-if="form.errors.description" class="text-[11px] text-red-600 mt-1">{{ form.errors.description }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[9px] bg-[#17644E] hover:bg-[#135240] text-white text-xs font-bold transition"
                >
                    <Layers class="w-4 h-4" />
                    <span>Simpan ke Portofolio</span>
                </button>
            </form>

            <!-- Daftar Karya -->
            <div class="space-y-3">
                <h2 class="text-[15px] font-extrabold text-[#182B2A]">Rekam Jejak Karya ({{ works.length }})</h2>

                <div v-if="works.length" class="grid sm:grid-cols-2 gap-3.5">
                    <div
                        v-for="item in works"
                        :key="item.id"
                        class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-2.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-[6px] bg-[#E8EFEC] text-[#17644E] text-[10px] font-bold uppercase tracking-wider">
                                {{ item.category }}
                            </span>
                            <span class="text-[11px] text-[#5B6D6A] flex items-center gap-1">
                                <Calendar class="w-3 h-3" />
                                {{ formatDate(item.occurred_at) }}
                            </span>
                        </div>
                        <h3 class="text-sm font-bold text-[#182B2A]">{{ item.title }}</h3>
                        <p class="text-xs text-[#5B6D6A] leading-relaxed">{{ item.description }}</p>
                    </div>
                </div>

                <div v-else class="rounded-[12px] bg-white border border-[#D8E0DD] p-8 text-center space-y-2">
                    <Lightbulb class="w-8 h-8 text-[#A17B3D] mx-auto" />
                    <p class="text-sm font-bold text-[#182B2A]">Portofolio karya masih kosong</p>
                    <p class="text-xs text-[#5B6D6A]">Gunakan formulir di atas untuk mencatat karya atau gagasan pertama Anda.</p>
                </div>
            </div>
        </div>

        <template #rail>
            <div class="rounded-[12px] bg-white border border-[#D8E0DD] p-4 space-y-3">
                <h3 class="text-[13px] font-extrabold text-[#182B2A] flex items-center gap-1.5">
                    <Sparkles class="w-4 h-4 text-[#A17B3D]" /> Tentang Ruang Karya
                </h3>
                <p class="text-xs text-[#5B6D6A] leading-relaxed">
                    Setiap karya yang tercatat otomatis tersinkron ke halaman Profil &amp; Paspor Digital Anda sebagai bukti kontribusi di YOTA.
                </p>
            </div>
        </template>
    </HubLayout>
</template>
