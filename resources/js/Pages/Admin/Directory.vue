<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AdminGuideCard from '@/Components/AdminGuideCard.vue';
import {
    KeyRound,
    Search,
    ShieldCheck,
    UserCheck,
    UserCog,
    UserPlus,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    hubUsers: { type: Array, default: () => [] },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const query = ref('');
const roleFilter = ref('all');
const statusFilter = ref('all');
const createModalOpen = ref(false);

const createForm = reactive({
    full_name: '',
    email: '',
    password: '',
    role: 'member',
    region: '',
});

const filteredUsers = computed(() => {
    return props.hubUsers.filter((u) => {
        const q = query.value.trim().toLowerCase();
        const matchQ = !q
            || String(u.full_name || '').toLowerCase().includes(q)
            || String(u.email || '').toLowerCase().includes(q)
            || String(u.yota_id || '').toLowerCase().includes(q);
        const matchRole = roleFilter.value === 'all' || u.role === roleFilter.value;
        const matchStatus = statusFilter.value === 'all' || (u.account_status || 'active') === statusFilter.value;
        return matchQ && matchRole && matchStatus;
    });
});

const stats = computed(() => ({
    total: props.hubUsers.length,
    superAdmin: props.hubUsers.filter((u) => u.role === 'super_admin').length,
    admin: props.hubUsers.filter((u) => u.role === 'admin').length,
    active: props.hubUsers.filter((u) => (u.account_status || 'active') === 'active').length,
}));

const impersonateUser = (user) => {
    router.post(`/admin/users/${user.id}/impersonate`);
};

const updateRole = (user, newRole) => {
    router.patch(`/admin/users/${user.id}/access`, {
        role: newRole,
        admin_permissions: user.admin_permissions || ['overview', 'programs'],
        assigned_program_ids: user.assigned_program_ids || [],
        account_status: user.account_status || 'active',
    }, { preserveScroll: true });
};

const toggleStatus = (user) => {
    const nextStatus = (user.account_status || 'active') === 'active' ? 'suspended' : 'active';
    router.patch(`/admin/users/${user.id}/access`, {
        role: user.role || 'member',
        admin_permissions: user.admin_permissions || ['overview', 'programs'],
        assigned_program_ids: user.assigned_program_ids || [],
        account_status: nextStatus,
    }, { preserveScroll: true });
};

const submitCreateUser = () => {
    router.post('/admin/users', createForm, {
        preserveScroll: true,
        onSuccess: () => {
            createModalOpen.value = false;
            createForm.full_name = '';
            createForm.email = '';
            createForm.password = '';
            createForm.role = 'member';
            createForm.region = '';
        },
    });
};
</script>

<template>
    <Head title="Management User · SIYOTA Super Admin" />

    <AdminLayout active-page="directory" breadcrumb="Kontrol / Management User">
        <div class="space-y-6">
            <AdminGuideCard
                title="Catatan Halaman Management User"
                summary="Gunakan halaman ini untuk membuat akun baru, mengubah peran (Member/Admin/Super Admin), atau mencoba tampilan akun user lain."
                :steps="[
                    { action: 'Cara membuat akun baru', detail: 'Klik tombol + Buat Akun (Sinkron Core). Akun otomatis terdaftar di SIYOTA Core SSO.' },
                    { action: 'Cara masuk sebagai user lain (Impersonate)', detail: 'Klik tombol Impersonate di sebelah kanan baris user. Untuk kembali, klik Kembali ke Super Admin di banner kuning atas.' },
                    { action: 'Cara menonaktifkan / mengaktifkan akun', detail: 'Klik badge status (active / suspended) di kolom Status untuk mengganti status akun secara instan.' }
                ]"
            />
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Management User & Impersonate</h1>
                    <p class="text-xs text-slate-500">
                        Kelola seluruh akun SIYOTA HUB yang tersinkron dengan SIYOTA Core, atur peran, atau masuk sebagai pengguna (Impersonate).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/admin/access"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-[#0f4734] hover:text-[#0f4734]"
                    >
                        <KeyRound class="h-3.5 w-3.5" />
                        <span>Delegasi Modul</span>
                    </Link>
                    <button
                        type="button"
                        @click="createModalOpen = true"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#0f4734] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0b3828]"
                    >
                        <UserPlus class="h-4 w-4" />
                        <span>Buat Akun (Sinkron Core)</span>
                    </button>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Total Akun</span>
                        <Users class="h-4 w-4 text-[#0f4734]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ stats.total }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Super Admin</span>
                        <ShieldCheck class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ stats.superAdmin }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Admin Program</span>
                        <UserCog class="h-4 w-4 text-sky-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ stats.admin }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Status Aktif</span>
                        <UserCheck class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ stats.active }}</p>
                </div>
            </section>

            <!-- Table Management User -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="relative w-full max-w-sm">
                        <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                        <input
                            v-model="query"
                            type="text"
                            placeholder="Cari nama, email, atau YOTA ID..."
                            class="w-full rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-xs focus:border-[#0f4734] focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select v-model="roleFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                            <option value="all">Semua Peran</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="admin">Admin</option>
                            <option value="member">Member / Peserta</option>
                        </select>
                        <select v-model="statusFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                            <option value="all">Semua Status</option>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>

                <div v-if="filteredUsers.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Tidak ada pengguna yang sesuai dengan filter.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="pb-2.5 font-semibold">Pengguna</th>
                                <th class="pb-2.5 font-semibold">YOTA ID</th>
                                <th class="pb-2.5 font-semibold">Wilayah</th>
                                <th class="pb-2.5 font-semibold">Peran</th>
                                <th class="pb-2.5 font-semibold">Status</th>
                                <th class="pb-2.5 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in filteredUsers" :key="u.id" class="hover:bg-slate-50/60">
                                <td class="py-3">
                                    <p class="font-semibold text-slate-900">{{ u.full_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ u.email }}</p>
                                </td>
                                <td class="py-3 font-mono text-slate-600">{{ u.yota_id || '-' }}</td>
                                <td class="py-3 text-slate-600">{{ u.region || '-' }}</td>
                                <td class="py-3">
                                    <select
                                        :value="u.role"
                                        @change="updateRole(u, $event.target.value)"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700"
                                    >
                                        <option value="member">member</option>
                                        <option value="admin">admin</option>
                                        <option value="super_admin">super_admin</option>
                                    </select>
                                </td>
                                <td class="py-3">
                                    <button
                                        type="button"
                                        @click="toggleStatus(u)"
                                        :class="(u.account_status || 'active') === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold transition"
                                    >
                                        {{ u.account_status || 'active' }}
                                    </button>
                                </td>
                                <td class="py-3 text-right">
                                    <button
                                        v-if="u.id !== currentUserId"
                                        type="button"
                                        @click="impersonateUser(u)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#0f4734] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#0b3828]"
                                    >
                                        <UserCheck class="h-3.5 w-3.5" />
                                        <span>Impersonate</span>
                                    </button>
                                    <span v-else class="text-[11px] font-semibold text-slate-400">Akun aktif Anda</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Modal Buat Akun Baru (Sinkron SIYOTA Core) -->
        <div v-if="createModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Buat Akun SIYOTA Core</h3>
                        <p class="text-[11px] text-slate-500">Akun otomatis tersinkron ke SIYOTA Core SSO.</p>
                    </div>
                    <button type="button" @click="createModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <form @submit.prevent="submitCreateUser" class="space-y-3">
                    <input v-model="createForm.full_name" type="text" required placeholder="Nama Lengkap" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    <input v-model="createForm.email" type="email" required placeholder="Email Aktif" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    <input v-model="createForm.password" type="password" required minlength="8" placeholder="Kata Sandi (min. 8 karakter)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    <div class="grid grid-cols-2 gap-2">
                        <select v-model="createForm.role" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                            <option value="member">Member</option>
                            <option value="admin">Admin</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                        <input v-model="createForm.region" type="text" placeholder="Wilayah (opsional)" class="rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-[#0f4734] py-2.5 text-xs font-semibold text-white hover:bg-[#0b3828]">
                        Simpan & Sinkron ke Core
                    </button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
