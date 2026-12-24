<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import {
    AlertTriangle,
    BookOpen,
    Cpu,
    Leaf,
    Sprout,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    communities: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const tab = ref('explore');

const displayed = computed(() => {
    if (tab.value === 'mine') {
        return props.communities.filter((c) => ['active', 'pending'].includes(c.my_status));
    }
    return props.communities;
});

const pillarStyle = (pillar) => ({
    Environment: { icon: Leaf, cls: 'bg-emerald-50 text-emerald-700' },
    'Disaster Resilience': { icon: AlertTriangle, cls: 'bg-rose-50 text-rose-600' },
    Technology: { icon: Cpu, cls: 'bg-indigo-50 text-indigo-600' },
    Education: { icon: BookOpen, cls: 'bg-teal-50 text-teal-700' },
    'Community Development': { icon: Users, cls: 'bg-amber-50 text-amber-700' },
    Agriculture: { icon: Sprout, cls: 'bg-lime-50 text-lime-700' },
}[pillar] ?? { icon: Users, cls: 'bg-slate-100 text-slate-700' });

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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Komunitas</h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Bergabung dalam komunitas 6 pilar YOTA sesuai minat dan bidangmu.
                    </p>
                </div>

                <!-- Segmented Toggle: Komunitas Saya | Jelajahi -->
                <div class="inline-flex rounded-full bg-white border border-slate-200 p-1 self-start">
                    <button
                        @click="tab = 'mine'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition"
                        :class="tab === 'mine' ? 'bg-[#144D29] text-white' : 'text-slate-600'"
                    >
                        Komunitas Saya
                    </button>
                    <button
                        @click="tab = 'explore'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition"
                        :class="tab === 'explore' ? 'bg-[#144D29] text-white' : 'text-slate-600'"
                    >
                        Jelajahi
                    </button>
                </div>
            </div>

            <!-- 6-Pillar Clean Community Rows (Matching Mockup) -->
            <div class="grid sm:grid-cols-2 gap-3.5">
                <article
                    v-for="comm in displayed"
                    :key="comm.id"
                    class="rounded-2xl bg-white border border-slate-200/80 p-4 flex items-center justify-between gap-4 hover:border-[#144D29]/40 transition"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="h-12 w-12 rounded-2xl flex items-center justify-center shrink-0" :class="pillarStyle(comm.pillar).cls">
                            <component :is="pillarStyle(comm.pillar).icon" class="w-6 h-6" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-sm text-slate-900 truncate">{{ comm.name }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ comm.member_count }} anggota · {{ visibilityLabel(comm.visibility) }}
                            </p>
                        </div>
                    </div>

                    <div v-if="user" class="shrink-0">
                        <button
                            v-if="comm.my_status === 'active'"
                            @click="leaveCommunity(comm.id)"
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#144D29] text-xs font-bold hover:bg-rose-50 hover:text-rose-600 transition"
                        >
                            Bergabung ✓
                        </button>
                        <button
                            v-else-if="comm.my_status === 'pending'"
                            @click="leaveCommunity(comm.id)"
                            class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 text-xs font-bold"
                        >
                            Menunggu
                        </button>
                        <button
                            v-else
                            @click="joinCommunity(comm.id)"
                            class="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-semibold hover:bg-[#0D381E] transition"
                        >
                            Gabung
                        </button>
                    </div>
                </article>
            </div>
        </div>
    </HubLayout>
</template>
