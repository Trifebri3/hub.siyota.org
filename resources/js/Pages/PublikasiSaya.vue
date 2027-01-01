<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import WordEditor from '../Components/WordEditor.vue';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileEdit,
    Lock,
    PenTool,
    Send,
    Sparkles,
    Trash2,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    publications: { type: Array, default: () => [] },
    eligibleEvents: { type: Array, default: () => [] },
    eligibleProjects: { type: Array, default: () => [] },
    availableCollaborators: { type: Array, default: () => [] },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

const allSources = computed(() => [
    ...props.eligibleEvents.map((e) => ({ ...e, key: `event:${e.id}` })),
    ...props.eligibleProjects.map((p) => ({ ...p, key: `project:${p.id}` })),
]);

const canWriteBerita = computed(() => allSources.value.length > 0);
const editingId = ref(null);
const collabSearch = ref('');
const bannerPreview = ref('');
const activeFolder = ref('all');

const folderCounts = computed(() => ({
    all: props.publications.length,
    draft: props.publications.filter((p) => p.status === 'draft').length,
    pending_review: props.publications.filter((p) => p.status === 'pending_review').length,
    needs_revision: props.publications.filter((p) => p.status === 'needs_revision').length,
    approved: props.publications.filter((p) => p.status === 'approved').length,
}));

const filteredPublications = computed(() => {
    if (activeFolder.value === 'all') return props.publications;
    return props.publications.filter((p) => p.status === activeFolder.value);
});

const onBannerSelected = (event) => {
    const file = event.target?.files?.[0];
    form.banner = file || null;
    if (file) {
        bannerPreview.value = URL.createObjectURL(file);
    } else {
        bannerPreview.value = '';
    }
};

const form = useForm({
    kind: canWriteBerita.value ? 'berita' : 'opini',
    source_key: canWriteBerita.value ? allSources.value[0].key : '',
    title: '',
    summary: '',
    content: '',
    author_note: '',
    scientific_sections: {
        abstract: '',
        introduction: '',
        methodology: '',
        results: '',
        discussion: '',
        conclusion: '',
        references: '',
    },
    banner: null,
    co_author_ids: [],
    action: 'draft',
});

const filteredCollaborators = computed(() => {
    const q = collabSearch.value.trim().toLowerCase();
    const list = props.availableCollaborators || [];
    if (!q) return list.slice(0, 12);
    return list.filter((u) => `${u.name} ${u.email ?? ''} ${u.yota_id ?? ''}`.toLowerCase().includes(q)).slice(0, 15);
});

const toggleCollaborator = (id) => {
    const idx = form.co_author_ids.indexOf(id);
    if (idx >= 0) {
        form.co_author_ids.splice(idx, 1);
    } else {
        form.co_author_ids.push(id);
    }
};

const startEdit = (pub) => {
    editingId.value = pub.id;
    form.kind = pub.kind;
    form.source_key = pub.source_type && pub.source_id ? `${pub.source_type}:${pub.source_id}` : '';
    form.title = pub.title;
    form.summary = pub.summary || '';
    form.content = pub.content || '';
    form.scientific_sections = {
        abstract: pub.scientific_sections?.abstract || '',
        introduction: pub.scientific_sections?.introduction || '',
        methodology: pub.scientific_sections?.methodology || '',
        results: pub.scientific_sections?.results || '',
        discussion: pub.scientific_sections?.discussion || '',
        conclusion: pub.scientific_sections?.conclusion || '',
        references: pub.scientific_sections?.references || '',
    };
    form.banner = null;
    bannerPreview.value = pub.banner_url || '';
    form.co_author_ids = (pub.co_authors || []).map((c) => c.id);
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const resetForm = () => {
    editingId.value = null;
    bannerPreview.value = '';
    form.reset();
    form.kind = canWriteBerita.value ? 'berita' : 'opini';
    form.source_key = canWriteBerita.value ? allSources.value[0].key : '';
    form.co_author_ids = [];
};

const submitForm = (actionMode) => {
    form.action = actionMode;
    const onDone = () => {
        activeFolder.value = actionMode === 'draft' ? 'draft' : 'pending_review';
        resetForm();
    };
    if (editingId.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(`/publikasi-saya/${editingId.value}`, {
            forceFormData: true,
            onSuccess: onDone,
        });
    } else {
        form.post('/publikasi-saya', {
            forceFormData: true,
            onSuccess: onDone,
        });
    }
};

const submitDraftToOmc = (id) => {
    router.post(`/publikasi-saya/${id}/submit`);
};

const deletePublication = (id) => {
    if (window.confirm('Hapus naskah ini?')) {
        router.delete(`/publikasi-saya/${id}`);
    }
};

const chatDrafts = ref({});
const sendChatMessage = (id) => {
    const msg = (chatDrafts.value[id] || '').trim();
    if (!msg) return;
    router.post(`/publikasi-saya/${id}/comment`, { message: msg }, {
        preserveScroll: true,
        onSuccess: () => {
            chatDrafts.value[id] = '';
        },
    });
};

const wrapTag = (tag) => {
    if (tag === 'h2') form.content += '\n<h2>Sub Judul</h2>\n';
    else if (tag === 'b') form.content += ' <strong>teks tebal</strong> ';
    else if (tag === 'i') form.content += ' <em>teks miring</em> ';
    else if (tag === 'ul') form.content += '\n<ul>\n  <li>Poin 1</li>\n  <li>Poin 2</li>\n</ul>\n';
    else if (tag === 'blockquote') form.content += '\n<blockquote>Kutipan penting...</blockquote>\n';
};

const statusMap = {
    draft: { label: 'Draf', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
    pending_review: { label: 'Menunggu Review OMC', cls: 'bg-sky-50 text-sky-800 border-sky-200' },
    needs_revision: { label: 'Perlu Revisi OMC', cls: 'bg-amber-50 text-amber-800 border-amber-200' },
    approved: { label: 'Disetujui & Tayang', cls: 'bg-emerald-50 text-emerald-800 border-emerald-200' },
    rejected: { label: 'Ditolak', cls: 'bg-rose-50 text-rose-800 border-rose-200' },
};
</script>

<template>
    <Head title="Tulis Berita & Artikel — YOTA HUB" />
    <HubLayout>
        <div class="space-y-6">
            <div class="rounded-3xl bg-[#113F23] text-white p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[#BEF264] text-[11px] font-bold mb-2">
                        <PenTool class="w-3.5 h-3.5" />
                        <span>Kontributor Ekosistem · Sinkron ke SIYOTA.OR.ID</span>
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight">Tulis Berita, Opini &amp; Artikel Komunitas</h1>
                    <p class="text-xs sm:text-sm text-emerald-100/80 mt-1 max-w-2xl">
                        Berita wajib terhubung dengan Kegiatan atau Project yang Anda ikuti. Artikel Opini &amp; Umum ditandai <strong>Non-Official</strong> dan seluruh kiriman akan direview tim OMC sebelum terbit.
                    </p>
                </div>
                <div class="flex gap-2 shrink-0">
                    <div class="rounded-2xl bg-white/10 px-4 py-2.5 text-center">
                        <p class="text-lg font-black text-[#BEF264]">{{ eligibleEvents.length }}</p>
                        <p class="text-[10px] uppercase tracking-wider text-emerald-100">Kegiatan</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 px-4 py-2.5 text-center">
                        <p class="text-lg font-black text-[#BEF264]">{{ eligibleProjects.length }}</p>
                        <p class="text-[10px] uppercase tracking-wider text-emerald-100">Project OS</p>
                    </div>
                </div>
            </div>

            <div v-if="flashSuccess" class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-900 flex items-center gap-2">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ flashSuccess }}</span>
            </div>

            <!-- Form Tulis / Edit -->
            <div class="rounded-3xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#0D381E]">
                        {{ editingId ? 'Edit Naskah / Revisi' : 'Buat Naskah Baru' }}
                    </h2>
                    <button v-if="editingId" type="button" @click="resetForm" class="text-xs font-bold text-slate-500 hover:text-[#0D381E]">
                        Batal Edit
                    </button>
                </div>

                <!-- Pilihan Jenis Tulisan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <button type="button"
                            :disabled="!canWriteBerita"
                            @click="canWriteBerita && (form.kind = 'berita')"
                            :class="[
                                'rounded-2xl border p-4 text-left transition',
                                !canWriteBerita ? 'opacity-60 cursor-not-allowed bg-slate-50 border-slate-200' : (form.kind === 'berita' ? 'border-[#144D29] bg-emerald-50/50 ring-2 ring-[#BEF264]' : 'border-slate-200 hover:border-slate-300')
                            ]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-extrabold text-[#0D381E]">Berita Kegiatan / Project</span>
                            <Lock v-if="!canWriteBerita" class="w-3.5 h-3.5 text-slate-400" />
                        </div>
                        <p class="text-[11px] text-slate-500">
                            {{ canWriteBerita ? 'Terhubung dengan Kegiatan atau Project Anda.' : 'Terkunci: Ikuti minimal 1 Kegiatan atau Project dahulu.' }}
                        </p>
                    </button>

                    <button type="button"
                            @click="form.kind = 'opini'; form.source_key = ''"
                            :class="[
                                'rounded-2xl border p-4 text-left transition',
                                form.kind === 'opini' ? 'border-[#144D29] bg-amber-50/40 ring-2 ring-amber-200' : 'border-slate-200 hover:border-slate-300'
                            ]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-extrabold text-[#0D381E]">Artikel Opini</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold">Non-Official</span>
                        </div>
                        <p class="text-[11px] text-slate-500">Terbuka untuk semua anggota. Ditandai bukan rilis official.</p>
                    </button>

                    <button type="button"
                            @click="form.kind = 'artikel_umum'; form.source_key = ''"
                            :class="[
                                'rounded-2xl border p-4 text-left transition',
                                form.kind === 'artikel_umum' ? 'border-[#144D29] bg-amber-50/40 ring-2 ring-amber-200' : 'border-slate-200 hover:border-slate-300'
                            ]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-extrabold text-[#0D381E]">Artikel Umum</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold">Non-Official</span>
                        </div>
                        <p class="text-[11px] text-slate-500">Tulisan edukasi/wawasan bebas dari anggota komunitas.</p>
                    </button>

                    <button type="button"
                            @click="form.kind = 'kajian_ilmiah'; form.source_key = ''"
                            :class="[
                                'rounded-2xl border p-4 text-left transition',
                                form.kind === 'kajian_ilmiah' ? 'border-[#144D29] bg-emerald-50/70 ring-2 ring-[#144D29]/40' : 'border-slate-200 hover:border-slate-300'
                            ]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-extrabold text-[#0D381E]">Kajian Ilmiah</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-[#144D29] text-[9px] font-bold">IEEE PDF</span>
                        </div>
                        <p class="text-[11px] text-slate-500">Naskah riset terstruktur (Abstrak–Referensi) &amp; review OMC.</p>
                    </button>
                </div>

                <div v-if="!canWriteBerita" class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex items-center justify-between gap-3">
                    <span>Ingin mengirim <strong>Berita</strong>? Anda harus mengikuti minimal 1 Kegiatan atau tergabung di Project YOTA OS terlebih dahulu.</span>
                    <Link href="/kegiatan" class="px-3 py-1.5 rounded-xl bg-[#144D29] text-[#BEF264] text-[11px] font-bold shrink-0">Jelajah Kegiatan</Link>
                </div>

                <!-- Pilih Kegiatan / Project (wajib untuk Berita) -->
                <div v-if="form.kind === 'berita' && canWriteBerita">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Kegiatan atau Project YOTA (Wajib) *</label>
                    <select v-model="form.source_key" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="src in allSources" :key="src.key" :value="src.key">
                            {{ src.subtitle }} — {{ src.title }}
                        </option>
                    </select>
                    <p v-if="form.errors.source_key" class="text-xs text-rose-600 mt-1">{{ form.errors.source_key }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Judul Tulisan *</label>
                        <input v-model="form.title" type="text" placeholder="Judul berita atau artikel..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.title" class="text-xs text-rose-600 mt-1">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Banner Gambar (Opsional, 16:9 · 1600×900 px, max 2MB)</label>
                        <input type="file" accept="image/*" @change="onBannerSelected" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#144D29] file:text-[#BEF264] file:font-bold" />
                        <div v-if="bannerPreview" class="mt-3 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 aspect-[16/9] max-h-44">
                            <img :src="bannerPreview" alt="Preview Banner" class="w-full h-full object-cover" />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Ringkasan Singkat</label>
                    <textarea v-model="form.summary" rows="2" placeholder="Ringkasan 1-2 kalimat..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
                </div>

                <div v-if="form.kind === 'kajian_ilmiah'" class="space-y-4 rounded-2xl bg-emerald-50/40 border border-emerald-200/80 p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#0D381E]">Struktur Naskah Kajian Ilmiah (Standar IEEE)</span>
                        <span class="text-[10px] font-bold text-emerald-700">Terproteksi Anti-Copy &amp; Anti-Screenshot saat terbit</span>
                    </div>
                    <p v-if="form.errors.scientific_sections" class="text-xs text-rose-600">{{ form.errors.scientific_sections }}</p>
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Abstrak / Abstract *</label>
                            <WordEditor v-model="form.scientific_sections.abstract" min-height="130px" placeholder="Ringkasan tujuan, metode, hasil utama, dan kesimpulan penelitian..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">I. Pendahuluan / Introduction</label>
                            <WordEditor v-model="form.scientific_sections.introduction" min-height="160px" placeholder="Latar belakang, rumusan masalah, dan tujuan kajian..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">II. Metodologi / Methodology</label>
                            <WordEditor v-model="form.scientific_sections.methodology" min-height="160px" placeholder="Desain penelitian, instrumen, tabel, dan teknik analisis..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">III. Hasil / Results</label>
                            <WordEditor v-model="form.scientific_sections.results" min-height="160px" placeholder="Temuan data lapangan/eksperimen..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">IV. Diskusi / Discussion</label>
                            <WordEditor v-model="form.scientific_sections.discussion" min-height="160px" placeholder="Interpretasi hasil dan perbandingan dengan studi terdahulu..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">V. Kesimpulan / Conclusion</label>
                            <WordEditor v-model="form.scientific_sections.conclusion" min-height="130px" placeholder="Simpulan utama dan rekomendasi..." />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Referensi / References</label>
                            <WordEditor v-model="form.scientific_sections.references" min-height="130px" placeholder="Daftar pustaka (format APA / IEEE)..." />
                        </div>
                    </div>
                </div>

                <div v-else>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Isi Naskah *</label>
                    <WordEditor v-model="form.content" min-height="260px" placeholder="Tulis atau paste langsung dari Microsoft Word (mendukung format, tabel, & sisip gambar)..." />
                    <p v-if="form.errors.content" class="text-xs text-rose-600 mt-1">{{ form.errors.content }}</p>
                </div>

                <!-- Invite Co-Authors (Menulis Bareng) -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Users class="w-4 h-4 text-[#144D29]" />
                            <span class="text-xs font-extrabold text-[#0D381E]">Undang Kolaborator (Menulis Bareng)</span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-500">{{ form.co_author_ids.length }} dipilih</span>
                    </div>
                    <input v-model="collabSearch" type="text" placeholder="Cari nama, email, atau YOTA ID kolaborator..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" />
                    <div class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto">
                        <button v-for="u in filteredCollaborators" :key="u.id" type="button"
                                @click="toggleCollaborator(u.id)"
                                :class="form.co_author_ids.includes(u.id) ? 'bg-[#144D29] text-[#BEF264] border-[#144D29]' : 'bg-white text-slate-700 border-slate-200'"
                                class="px-3 py-1 rounded-full border text-[11px] font-bold transition">
                            {{ u.name }} <span v-if="u.yota_id" class="opacity-70">({{ u.yota_id }})</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Balasan ke Reviewer OMC (Opsional)</label>
                    <input v-model="form.author_note" type="text" placeholder="Misal: Bagian metodologi sudah kami perbaiki sesuai arahan OMC..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs" />
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <button type="button" :disabled="form.processing" @click="submitForm('draft')"
                            class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Simpan Draf
                    </button>
                    <button type="button" :disabled="form.processing" @click="submitForm('submit')"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#144D29] text-[#BEF264] text-xs font-extrabold hover:bg-[#0D381E]">
                        <Send class="w-3.5 h-3.5" />
                        <span>Ajukan Review OMC</span>
                    </button>
                </div>
            </div>

            <!-- Daftar Tulisan Saya & Kolaborasi (Folder Status) -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="text-base font-extrabold text-[#0D381E]">Naskah Saya &amp; Kolaborasi ({{ publications.length }})</h2>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="tab in [
                            { key: 'all', label: 'Semua' },
                            { key: 'draft', label: 'Folder Draf' },
                            { key: 'pending_review', label: 'Menunggu Review' },
                            { key: 'needs_revision', label: 'Perlu Revisi' },
                            { key: 'approved', label: 'Terbit' },
                        ]" :key="tab.key" type="button" @click="activeFolder = tab.key"
                            :class="activeFolder === tab.key ? 'bg-[#144D29] text-[#BEF264] border-[#144D29]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#144D29]'"
                            class="px-3 py-1.5 rounded-full border text-[11px] font-bold transition">
                            {{ tab.label }} ({{ folderCounts[tab.key] }})
                        </button>
                    </div>
                </div>
                <div v-if="filteredPublications.length === 0" class="rounded-3xl bg-white border border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada naskah di folder ini.
                </div>

                <div v-for="pub in filteredPublications" :key="pub.id" class="rounded-3xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span :class="['px-2.5 py-0.5 rounded-full border text-[10px] font-bold', statusMap[pub.status]?.cls || 'bg-slate-100 text-slate-700']">
                                    {{ statusMap[pub.status]?.label || pub.status }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                    {{ pub.kind.replace('_', ' ') }}
                                </span>
                                <span v-if="!pub.is_official" class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                                    Non-Official
                                </span>
                                <span v-if="!pub.is_owner" class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                    Co-Author
                                </span>
                            </div>
                            <h3 class="text-base font-extrabold text-[#0D381E]">{{ pub.title }}</h3>
                            <p class="text-[11px] text-slate-500">
                                Penulis: {{ pub.author_name }}
                                <span v-if="pub.co_authors?.length"> · Kolaborator: {{ pub.co_authors.map(c => c.name).join(', ') }}</span>
                                <span v-if="pub.source_title"> · {{ pub.source_title }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button v-if="pub.status === 'draft' || pub.status === 'needs_revision'" type="button" @click="startEdit(pub)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-[#0D381E] hover:bg-slate-50">
                                <FileEdit class="w-3.5 h-3.5" />
                                <span>Edit</span>
                            </button>
                            <button v-if="pub.status === 'draft' || pub.status === 'needs_revision'" type="button" @click="submitDraftToOmc(pub.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#144D29] text-[#BEF264] text-xs font-bold">
                                <Send class="w-3.5 h-3.5" />
                                <span>Kirim ke OMC</span>
                            </button>
                            <a v-if="pub.status === 'approved' && pub.public_url" :href="pub.public_url" target="_blank"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                                <span>Lihat Terbit</span>
                                <ExternalLink class="w-3.5 h-3.5" />
                            </a>
                            <button v-if="pub.is_owner" type="button" @click="deletePublication(pub.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-rose-200 text-xs font-bold text-rose-600 hover:bg-rose-50">
                                <Trash2 class="w-3.5 h-3.5" />
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="pub.status !== 'draft' || pub.revision_logs?.length || pub.reviewer_notes" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Riwayat Chat &amp; Revisi dengan OMC</p>
                        <div v-if="pub.revision_logs?.length" class="space-y-2 max-h-48 overflow-y-auto pr-1">
                            <div v-for="(log, idx) in pub.revision_logs" :key="idx"
                                 :class="log.role === 'author' ? 'flex justify-end' : 'flex justify-start'">
                                <div :class="log.role === 'author' ? 'bg-[#144D29] text-white' : 'bg-amber-50 border border-amber-200 text-amber-950'"
                                     class="max-w-[85%] rounded-2xl px-3.5 py-2 text-xs">
                                    <div :class="log.role === 'author' ? 'text-[#BEF264]' : 'text-amber-700'"
                                         class="flex items-center justify-between gap-3 text-[10px] font-bold mb-0.5">
                                        <span>{{ log.sender }}</span>
                                        <span>{{ log.at }}</span>
                                    </div>
                                    <p class="leading-relaxed">{{ log.message }}</p>
                                </div>
                            </div>
                        </div>
                        <div v-else-if="pub.reviewer_notes" class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900 flex items-start gap-2">
                            <AlertCircle class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                            <div><strong>Catatan Reviewer OMC ({{ pub.reviewed_by || 'OMC' }}):</strong> {{ pub.reviewer_notes }}</div>
                        </div>
                        <p v-else class="text-[11px] text-slate-500 italic">
                            Menunggu tanggapan Reviewer OMC. Anda dapat mengirim pesan atau klarifikasi di bawah ini.
                        </p>

                        <form @submit.prevent="sendChatMessage(pub.id)" class="flex gap-2 pt-1">
                            <input v-model="chatDrafts[pub.id]" type="text" placeholder="Tulis pesan / balasan revisi ke OMC..."
                                   class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#144D29] outline-none" />
                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-[#BEF264] text-[11px] font-bold hover:bg-[#0D381E] shrink-0">
                                Kirim
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </HubLayout>
</template>
