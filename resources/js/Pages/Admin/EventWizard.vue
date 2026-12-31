<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import StepWizard from '@/Components/V7/StepWizard.vue';
import { Plus, Trash2 } from 'lucide-vue-next';

defineProps({
    folders: { type: Array, default: () => [] },
    templates: { type: Array, default: () => [] },
});

const step = ref(1);
const wizardSteps = [
    { key: 'info', label: 'Informasi' },
    { key: 'form', label: 'Form & Seleksi' },
    { key: 'attendance', label: 'Presensi' },
    { key: 'credential', label: 'Tiket & Piagam' },
    { key: 'publish', label: 'Review & Terbit' },
];

const form = useForm({
    program_folder_id: '',
    title: '',
    category: 'Volunteer',
    description: '',
    location_name: '',
    is_online: false,
    starts_at: '',
    capacity: 100,
    selection_mode: 'auto',
    publish_action: 'draft',
    form_fields: [
        { label: 'Nomor WhatsApp Aktif', field_type: 'text', required: true, auto_sync_key: 'phone' },
        { label: 'Motivasi Bergabung', field_type: 'textarea', required: true, auto_sync_key: '' },
    ],
    checkpoints: [
        { name: 'Check-in Kedatangan', requires_qr: true, requires_geotag: false, geotag_radius_m: 150, allow_manual_exception: true },
    ],
});

const addField = () => form.form_fields.push({ label: '', field_type: 'text', required: true, auto_sync_key: '' });
const addCheckpoint = () => form.checkpoints.push({ name: '', requires_qr: true, requires_geotag: false, geotag_radius_m: 150, allow_manual_exception: true });

const submit = (action) => {
    form.publish_action = action;
    form.post('/admin/events/wizard');
};
</script>

<template>
    <Head title="Buat Kegiatan (Wizard 5 Langkah) · YOTA Admin" />
    <AdminLayout active-page="events" breadcrumb="Buat Kegiatan">
        <div class="max-w-4xl space-y-5">
            <div>
                <h1 class="text-[22px] font-bold text-[#18312B]">Buat Kegiatan &amp; Event</h1>
                <p class="text-[13px] text-[#5A6D65] mt-0.5">Konfigurasi informasi, form dinamis, checkpoint presensi, e-ticket, dan publikasi.</p>
            </div>

            <StepWizard :steps="wizardSteps" :current="step" @select="(s) => (step = s)" />

            <UiCard v-if="step === 1" class="space-y-4">
                <h2 class="text-[16px] font-bold text-[#18312B]">1. Informasi Dasar</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-semibold mb-1">Folder Program</label>
                        <select v-model="form.program_folder_id" class="w-full rounded-[10px] border border-[#D7E1DA] px-3 py-2.5 text-[13px]">
                            <option value="">Umum / Lintas Folder</option>
                            <option v-for="f in folders" :key="f.id" :value="f.id">{{ f.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold mb-1">Kategori</label>
                        <select v-model="form.category" class="w-full rounded-[10px] border border-[#D7E1DA] px-3 py-2.5 text-[13px]">
                            <option>Volunteer</option>
                            <option>Seminar</option>
                            <option>Lomba</option>
                            <option>Challenge</option>
                            <option>Kolaborasi</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold mb-1">Judul Kegiatan</label>
                    <input v-model="form.title" type="text" required class="w-full rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                </div>
                <div>
                    <label class="block text-[12px] font-semibold mb-1">Deskripsi</label>
                    <textarea v-model="form.description" rows="4" required class="w-full rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <input v-model="form.location_name" type="text" placeholder="Lokasi / Kota" class="rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                    <input v-model="form.starts_at" type="datetime-local" class="rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                    <input v-model.number="form.capacity" type="number" min="1" placeholder="Kuota" class="rounded-[10px] border border-[#D7E1DA] px-3.5 py-2.5 text-[13px]" />
                </div>
                <div class="flex justify-end"><UiButton @click="step = 2">Lanjut: Form &amp; Seleksi</UiButton></div>
            </UiCard>

            <UiCard v-if="step === 2" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-[16px] font-bold text-[#18312B]">2. Form Dinamis &amp; Seleksi</h2>
                    <UiButton size="sm" variant="secondary" @click="addField"><Plus class="h-3.5 w-3.5" /> Tambah Field</UiButton>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold mb-1">Mode Seleksi</label>
                    <select v-model="form.selection_mode" class="w-full rounded-[10px] border border-[#D7E1DA] px-3 py-2.5 text-[13px]">
                        <option value="auto">Langsung Lolos (Auto-Approve)</option>
                        <option value="staged">Seleksi Bertahap (Review Admin)</option>
                    </select>
                </div>
                <div v-for="(field, idx) in form.form_fields" :key="idx" class="grid grid-cols-1 sm:grid-cols-4 gap-2 items-center rounded-[10px] border border-[#D7E1DA] p-3">
                    <input v-model="field.label" type="text" placeholder="Label pertanyaan" class="sm:col-span-2 rounded-[8px] border border-[#D7E1DA] px-3 py-2 text-[12px]" />
                    <select v-model="field.field_type" class="rounded-[8px] border border-[#D7E1DA] px-2.5 py-2 text-[12px]">
                        <option value="text">Teks Singkat</option>
                        <option value="textarea">Paragraf</option>
                        <option value="select">Pilihan</option>
                        <option value="file">Unggah Berkas</option>
                    </select>
                    <button type="button" @click="form.form_fields.splice(idx, 1)" class="text-[#903B37] text-[12px] font-semibold inline-flex items-center gap-1 justify-end">
                        <Trash2 class="h-3.5 w-3.5" /> Hapus
                    </button>
                </div>
                <div class="flex justify-between">
                    <UiButton variant="secondary" @click="step = 1">Kembali</UiButton>
                    <UiButton @click="step = 3">Lanjut: Presensi</UiButton>
                </div>
            </UiCard>

            <UiCard v-if="step === 3" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-[16px] font-bold text-[#18312B]">3. Checkpoint Presensi</h2>
                    <UiButton size="sm" variant="secondary" @click="addCheckpoint"><Plus class="h-3.5 w-3.5" /> Tambah Checkpoint</UiButton>
                </div>
                <div v-for="(cp, idx) in form.checkpoints" :key="idx" class="rounded-[10px] border border-[#D7E1DA] p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <input v-model="cp.name" type="text" placeholder="Nama checkpoint" class="flex-1 rounded-[8px] border border-[#D7E1DA] px-3 py-2 text-[13px]" />
                        <button v-if="form.checkpoints.length > 1" type="button" @click="form.checkpoints.splice(idx, 1)" class="text-[#903B37] text-[12px] font-semibold">Hapus</button>
                    </div>
                    <div class="flex flex-wrap gap-4 text-[12px]">
                        <label class="inline-flex items-center gap-1.5"><input v-model="cp.requires_qr" type="checkbox" /> Wajib QR E-Ticket</label>
                        <label class="inline-flex items-center gap-1.5"><input v-model="cp.requires_geotag" type="checkbox" /> Wajib Geotag Radius</label>
                        <label class="inline-flex items-center gap-1.5"><input v-model="cp.allow_manual_exception" type="checkbox" /> Izinkan Verifikasi Manual</label>
                    </div>
                </div>
                <div class="flex justify-between">
                    <UiButton variant="secondary" @click="step = 2">Kembali</UiButton>
                    <UiButton @click="step = 4">Lanjut: Tiket &amp; Piagam</UiButton>
                </div>
            </UiCard>

            <UiCard v-if="step === 4" class="space-y-4">
                <h2 class="text-[16px] font-bold text-[#18312B]">4. E-Ticket &amp; Template Piagam</h2>
                <p class="text-[13px] text-[#5A6D65]">E-Ticket QR otomatis diterbitkan saat peserta lolos seleksi. Piagam terbit otomatis setelah check-in checkpoint wajib selesai.</p>
                <div class="flex justify-between">
                    <UiButton variant="secondary" @click="step = 3">Kembali</UiButton>
                    <UiButton @click="step = 5">Lanjut: Review</UiButton>
                </div>
            </UiCard>

            <UiCard v-if="step === 5" class="space-y-4">
                <h2 class="text-[16px] font-bold text-[#18312B]">5. Review &amp; Publikasi</h2>
                <div class="rounded-[10px] bg-[#F4F6F4] p-4 text-[13px] space-y-1">
                    <p><strong>Judul:</strong> {{ form.title || '—' }}</p>
                    <p><strong>Kategori:</strong> {{ form.category }} · <strong>Seleksi:</strong> {{ form.selection_mode }}</p>
                    <p><strong>Jumlah Field Form:</strong> {{ form.form_fields.length }} · <strong>Checkpoint Presensi:</strong> {{ form.checkpoints.length }}</p>
                </div>
                <div class="flex flex-wrap justify-between gap-2">
                    <UiButton variant="secondary" @click="step = 4">Kembali</UiButton>
                    <div class="flex flex-wrap gap-2">
                        <UiButton variant="secondary" :disabled="form.processing" @click="submit('draft')">Simpan Draft</UiButton>
                        <UiButton variant="mint" :disabled="form.processing" @click="submit('request_approval')">Ajukan Approval</UiButton>
                        <UiButton :disabled="form.processing" @click="submit('publish')">Terbitkan Sekarang</UiButton>
                    </div>
                </div>
            </UiCard>
        </div>
    </AdminLayout>
</template>
