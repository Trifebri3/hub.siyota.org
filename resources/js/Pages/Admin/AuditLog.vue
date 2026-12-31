<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ClipboardList, Search } from 'lucide-vue-next';

const props = defineProps({
    auditLogs: { type: Array, default: () => [] },
});

const query = ref('');

const filteredLogs = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.auditLogs;
    return props.auditLogs.filter((log) => {
        return String(log.actor_name || '').toLowerCase().includes(q)
            || String(log.action || '').toLowerCase().includes(q)
            || String(log.target_type || '').toLowerCase().includes(q);
    });
});
</script>

<template>
    <Head title="Audit Log · SIYOTA Admin" />

    <AdminLayout active-page="audit" breadcrumb="Kontrol / Audit Log">
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Audit Log & Jejak Perubahan</h1>
                <p class="text-xs text-slate-500">Rekam jejak seluruh perubahan program, validasi peserta, presensi, dan konfigurasi akses.</p>
            </div>

            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div class="relative w-full max-w-sm">
                        <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                        <input
                            v-model="query"
                            type="text"
                            placeholder="Cari aktor, aksi, atau target..."
                            class="w-full rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-xs focus:border-[#0f4734] focus:outline-none"
                        />
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ filteredLogs.length }} catatan</span>
                </div>

                <div v-if="filteredLogs.length === 0" class="rounded-xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                    Belum ada catatan audit log yang tersedia.
                </div>

                <div v-else class="divide-y divide-slate-100">
                    <div v-for="log in filteredLogs" :key="log.id" class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <ClipboardList class="mt-0.5 h-4 w-4 text-[#0f4734]" />
                            <div>
                                <p class="text-xs font-bold text-slate-900">
                                    {{ log.action }}
                                    <span v-if="log.target_type" class="font-normal text-slate-500">· {{ log.target_type }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Oleh {{ log.actor_name || log.actor_email || 'System' }} ({{ log.workspace_role || 'admin' }})
                                </p>
                            </div>
                        </div>
                        <span class="text-[11px] text-slate-400">{{ log.created_at }}</span>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
