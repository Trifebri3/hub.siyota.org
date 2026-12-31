<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Search, ShieldCheck, Users } from 'lucide-vue-next';

const props = defineProps({
    hubUsers: { type: Array, default: () => [] },
});

const query = ref('');
const roleFilter = ref('all');

const filteredUsers = computed(() => {
    return props.hubUsers.filter((u) => {
        const q = query.value.trim().toLowerCase();
        const matchQ = !q
            || String(u.full_name || '').toLowerCase().includes(q)
            || String(u.email || '').toLowerCase().includes(q)
            || String(u.yota_id || '').toLowerCase().includes(q);
        const matchRole = roleFilter.value === 'all' || u.role === roleFilter.value;
        return matchQ && matchRole;
    });
});
</script>

<template>
    <Head title="Direktori Pengguna · SIYOTA Super Admin" />

    <AdminLayout active-page="directory" breadcrumb="Kontrol / Direktori Pengguna">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Direktori Pengguna SIYOTA HUB</h1>
                    <p class="text-xs text-slate-500">Daftar seluruh akun peserta, relawan, admin program, dan super admin yang tersinkron dari SIYOTA ID.</p>
                </div>
                <Link
                    href="/admin/access"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#0f4734] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0b3828]"
                >
                    <ShieldCheck class="h-4 w-4" />
                    <span>Atur Akses & Delegasi</span>
                </Link>
            </div>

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
                    <select v-model="roleFilter" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                        <option value="all">Semua Peran</option>
                        <option value="super_admin">Super Admin</option>
                        <option value="admin">Admin</option>
                        <option value="member">Member / Peserta</option>
                    </select>
                </div>

                <div v-if="filteredUsers.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Tidak ada pengguna yang sesuai dengan pencarian.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="pb-2.5 font-semibold">Nama & Email</th>
                                <th class="pb-2.5 font-semibold">YOTA ID</th>
                                <th class="pb-2.5 font-semibold">Wilayah</th>
                                <th class="pb-2.5 font-semibold">Peran</th>
                                <th class="pb-2.5 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in filteredUsers" :key="u.id">
                                <td class="py-3">
                                    <p class="font-semibold text-slate-900">{{ u.full_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ u.email }}</p>
                                </td>
                                <td class="py-3 font-mono text-slate-600">{{ u.yota_id || '-' }}</td>
                                <td class="py-3 text-slate-600">{{ u.region || '-' }}</td>
                                <td class="py-3">
                                    <span
                                        :class="u.role === 'super_admin' ? 'bg-emerald-100 text-emerald-800' : (u.role === 'admin' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700')"
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    >
                                        {{ u.role }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                        {{ u.account_status || 'active' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
