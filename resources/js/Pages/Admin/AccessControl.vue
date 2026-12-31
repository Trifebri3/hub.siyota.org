<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import { Check, KeyRound, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    hubUsers: { type: Array, default: () => [] },
    programs: { type: Array, default: () => [] },
});

const moduleOptions = [
    { key: 'overview', label: 'Ringkasan' },
    { key: 'programs', label: 'Kegiatan & Program' },
    { key: 'people', label: 'Peserta & Seleksi' },
    { key: 'attendance', label: 'Presensi QR' },
    { key: 'content', label: 'Konten & Misi' },
    { key: 'analytics', label: 'Insight & Laporan' },
];

const drafts = reactive({});
props.hubUsers.forEach((u) => {
    drafts[u.id] = {
        role: u.role || 'member',
        admin_permissions: Array.isArray(u.admin_permissions) ? [...u.admin_permissions] : ['overview', 'programs'],
        assigned_program_ids: Array.isArray(u.assigned_program_ids) ? [...u.assigned_program_ids] : [],
        account_status: u.account_status || 'active',
    };
});

const togglePerm = (userId, permKey) => {
    const list = drafts[userId].admin_permissions;
    if (list.includes(permKey)) {
        drafts[userId].admin_permissions = list.filter((x) => x !== permKey);
    } else {
        list.push(permKey);
    }
};

const toggleProgram = (userId, progId) => {
    const list = drafts[userId].assigned_program_ids;
    if (list.includes(progId)) {
        drafts[userId].assigned_program_ids = list.filter((x) => x !== progId);
    } else {
        list.push(progId);
    }
};

const saveAccess = (userId) => {
    router.patch(`/admin/users/${userId}/access`, drafts[userId], { preserveScroll: true });
};
</script>

<template>
    <Head title="Akses & Delegasi · SIYOTA Super Admin" />

    <AdminLayout active-page="access" breadcrumb="Kontrol / Akses & Delegasi">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Halaman Akses & Delegasi"
                summary="Atur menu apa saja yang boleh dibuka oleh masing-masing Admin Program tanpa mempengaruhi akun Super Admin."
                :steps="[
                    { action: 'Ubah peran menjadi Admin Program', detail: 'Pilih Admin Program pada dropdown peran di sebelah kanan nama pengguna.' },
                    { action: 'Pilih modul & program yang diizinkan', detail: 'Klik tombol modul (misal: Kegiatan & Presensi) dan pilih program khusus jika admin hanya mengurus 1 program.' },
                    { action: 'Wajib klik Simpan', detail: 'Setiap perubahan pada kartu pengguna baru berlaku setelah tombol Simpan ditekan.' }
                ]"
            />
            <div>
                <h1 class="text-xl font-bold text-slate-900">Akses & Delegasi Admin</h1>
                <p class="text-xs text-slate-500">Atur peran, izin modul, dan penugasan program untuk setiap pengelola tanpa membuat akun baru.</p>
            </div>

            <div v-if="hubUsers.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center text-xs text-slate-500">
                Belum ada pengguna terdaftar untuk didelegasikan.
            </div>

            <div v-else class="space-y-4">
                <section
                    v-for="u in hubUsers"
                    :key="u.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-[#0f4734]">
                                <KeyRound class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ u.full_name }}</p>
                                <p class="text-xs text-slate-500">{{ u.email }} · {{ u.yota_id || 'SIYOTA ID' }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <select v-model="drafts[u.id].role" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                <option value="member">Member / Peserta</option>
                                <option value="admin">Admin Program</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                            <select v-model="drafts[u.id].account_status" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                            </select>
                            <button
                                type="button"
                                @click="saveAccess(u.id)"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#0f4734] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#0b3828]"
                            >
                                <Check class="h-3.5 w-3.5" />
                                <span>Simpan</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="drafts[u.id].role !== 'member'" class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-bold text-slate-700">
                                <ShieldCheck class="h-3.5 w-3.5 text-[#0f4734]" />
                                <span>Izin Modul Admin</span>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="m in moduleOptions"
                                    :key="m.key"
                                    type="button"
                                    @click="togglePerm(u.id, m.key)"
                                    :class="drafts[u.id].admin_permissions.includes(m.key) ? 'border-[#0f4734] bg-emerald-50 text-[#0f4734]' : 'border-slate-200 bg-white text-slate-600'"
                                    class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition"
                                >
                                    {{ m.label }}
                                </button>
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-xs font-bold text-slate-700">Delegasi Program Khusus (Opsional)</p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="p in programs"
                                    :key="p.id"
                                    type="button"
                                    @click="toggleProgram(u.id, p.id)"
                                    :class="drafts[u.id].assigned_program_ids.includes(p.id) ? 'border-[#0f4734] bg-emerald-50 text-[#0f4734]' : 'border-slate-200 bg-white text-slate-600'"
                                    class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition"
                                >
                                    {{ p.title }}
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
