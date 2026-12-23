<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { Users } from 'lucide-vue-next';

defineProps({
    communities: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const visibilityLabel = (v) => ({
    public: 'Publik',
    member_only: 'Khusus Anggota',
    private: 'Privat',
}[v] ?? v);

const joinCommunity = (id) => router.post(`/komunitas/${id}/gabung`, {}, { preserveScroll: true });
const leaveCommunity = (id) => router.delete(`/komunitas/${id}/gabung`, { preserveScroll: true });
</script>

<template>
    <Head title="Komunitas" />
    <HubLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Komunitas YOTA</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Ruang bertumbuh bersama berdasarkan enam pilar YOTA — model Hybrid (Publik, Anggota, dan Privat).
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <article
                    v-for="comm in communities"
                    :key="comm.id"
                    class="rounded-2xl bg-white p-5 border border-slate-200/70 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-[#144D29]">
                                {{ comm.pillar }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-[#F2F5F0] text-slate-700 text-[11px] font-medium">
                                {{ visibilityLabel(comm.visibility) }}
                            </span>
                        </div>
                        <h2 class="font-semibold text-slate-900">{{ comm.name }}</h2>
                        <p class="text-sm text-slate-600">{{ comm.description }}</p>
                        <p class="text-xs text-slate-400 flex items-center gap-1 pt-1">
                            <Users class="w-3.5 h-3.5" />
                            {{ comm.member_count }} anggota aktif
                        </p>
                    </div>

                    <div v-if="user">
                        <div v-if="comm.my_status === 'active'" class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#144D29] text-xs font-semibold">
                                Sudah Bergabung
                            </span>
                            <button
                                type="button"
                                @click="leaveCommunity(comm.id)"
                                class="text-xs text-slate-500 hover:text-rose-600 font-medium"
                            >
                                Keluar
                            </button>
                        </div>
                        <div v-else-if="comm.my_status === 'pending'" class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 text-xs font-semibold">
                                Menunggu Persetujuan
                            </span>
                            <button
                                type="button"
                                @click="leaveCommunity(comm.id)"
                                class="text-xs text-slate-500 hover:text-rose-600 font-medium"
                            >
                                Batalkan
                            </button>
                        </div>
                        <button
                            v-else
                            type="button"
                            @click="joinCommunity(comm.id)"
                            class="w-full py-2 rounded-xl border border-[#144D29] text-[#144D29] text-sm font-medium hover:bg-[#144D29] hover:text-white transition"
                        >
                            {{ comm.visibility === 'public' ? 'Gabung Komunitas' : 'Ajukan Bergabung' }}
                        </button>
                    </div>
                    <p v-else class="text-xs text-slate-500">Masuk dengan YOTA ID untuk bergabung.</p>
                </article>
            </div>
        </div>
    </HubLayout>
</template>
