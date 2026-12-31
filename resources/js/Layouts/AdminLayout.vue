<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    FileText,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    Network,
    QrCode,
    Search,
    Settings,
    Shield,
    Sparkles,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    activeMenu: { type: String, default: 'overview' },
    searchQuery: { type: String, default: '' },
    workspacePreview: { type: String, default: 'super_admin' },
});

const emit = defineEmits(['update:activeMenu', 'update:searchQuery', 'update:workspacePreview', 'quick-action', 'open-scanner']);

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isSuperAdmin = computed(() => Boolean(user.value?.is_super_admin));
const mobileOpen = ref(false);

const allMenus = [
    { id: 'overview', label: 'Overview', icon: LayoutDashboard },
    { id: 'programs', label: 'Programs', icon: Layers },
    { id: 'people', label: 'People', icon: Users },
    { id: 'experience', label: 'Experience', icon: Sparkles },
    { id: 'content', label: 'Content', icon: FileText },
    { id: 'analytics', label: 'Analytics', icon: BarChart3 },
    { id: 'access', label: 'Access Control', icon: Shield },
    { id: 'integrations', label: 'Integrations', icon: Network },
    { id: 'system', label: 'System Settings', icon: Settings },
];

const visibleMenus = computed(() => {
    if (props.workspacePreview === 'super_admin' && isSuperAdmin.value) {
        return allMenus;
    }
    const adminDefault = ['overview', 'programs', 'people', 'content', 'analytics'];
    const perms = isSuperAdmin.value
        ? adminDefault
        : (user.value?.admin_permissions ?? adminDefault);

    return allMenus.filter((m) => perms.includes(m.id));
});

const urlChip = computed(() =>
    props.workspacePreview === 'super_admin' && isSuperAdmin.value
        ? 'hub.siyota.or.id/super-admin/'
        : 'hub.siyota.or.id/admin/'
);

const selectMenu = (id) => {
    emit('update:activeMenu', id);
    mobileOpen.value = false;
};

const switchWorkspace = (mode) => {
    if (mode === 'user') {
        router.visit('/');
        return;
    }
    if (mode === 'super_admin' && !isSuperAdmin.value) return;
    emit('update:workspacePreview', mode);
    if (mode === 'admin' && !['overview', 'programs', 'people', 'content', 'analytics'].includes(props.activeMenu)) {
        emit('update:activeMenu', 'overview');
    }
};

const signOut = () => router.post('/auth/logout');
</script>

<template>
    <div class="min-h-screen bg-[#F4F6F5] text-[#192D28] grid md:grid-cols-[252px_minmax(0,1fr)]">
        <!-- Mobile backdrop -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 bg-[#0F2C26]/50 z-40 md:hidden"
            @click="mobileOpen = false"
        />

        <!-- Left Sidebar -->
        <aside
            class="fixed md:sticky top-0 left-0 z-50 h-screen w-[252px] bg-[#0F2C26] text-[#E2EBE7] flex flex-col border-r border-white/10 transition-transform duration-200 md:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="px-4 py-4 border-b border-white/10 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-[8px] bg-[#17644E] text-white font-extrabold text-sm grid place-items-center shrink-0">
                        Y.
                    </div>
                    <div>
                        <div class="text-[13.5px] font-extrabold text-white leading-tight">SIYOTA / HUB</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-[#9BB5AB]">Management System</div>
                    </div>
                </div>
                <button type="button" class="md:hidden p-1.5 rounded-md hover:bg-white/10" @click="mobileOpen = false">
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Workspace Switcher -->
            <div class="px-3.5 py-3 border-b border-white/10 space-y-1.5">
                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-[#8BA89E]">
                    <span>Workspace</span>
                    <span>{{ workspacePreview === 'super_admin' && isSuperAdmin ? 'Super Admin' : 'Admin' }}</span>
                </div>
                <div class="grid gap-1">
                    <button
                        v-if="isSuperAdmin"
                        type="button"
                        @click="switchWorkspace('super_admin')"
                        class="flex items-center justify-between px-2.5 py-1.5 rounded-[7px] text-xs font-semibold transition"
                        :class="workspacePreview === 'super_admin' ? 'bg-[#17644E] text-white' : 'bg-white/5 text-[#CFE0D9] hover:bg-white/10'"
                    >
                        <span>Super Admin</span>
                        <span class="text-[10px] opacity-80">Global</span>
                    </button>
                    <button
                        type="button"
                        @click="switchWorkspace('admin')"
                        class="flex items-center justify-between px-2.5 py-1.5 rounded-[7px] text-xs font-semibold transition"
                        :class="workspacePreview === 'admin' ? 'bg-[#17644E] text-white' : 'bg-white/5 text-[#CFE0D9] hover:bg-white/10'"
                    >
                        <span>Admin</span>
                        <span class="text-[10px] opacity-80">Program</span>
                    </button>
                    <button
                        type="button"
                        @click="switchWorkspace('user')"
                        class="flex items-center justify-between px-2.5 py-1.5 rounded-[7px] text-xs font-semibold bg-white/5 text-[#CFE0D9] hover:bg-white/10 transition"
                    >
                        <span>User Mode</span>
                        <span class="text-[10px] opacity-80">Peserta →</span>
                    </button>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-2.5 py-3 space-y-0.5" aria-label="Menu Administrator">
                <div class="px-2.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-[#8BA89E]">
                    {{ workspacePreview === 'super_admin' && isSuperAdmin ? '8 Modul Super Admin' : 'Menu Pengelola' }}
                </div>
                <button
                    v-for="m in visibleMenus"
                    :key="m.id"
                    type="button"
                    @click="selectMenu(m.id)"
                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-[7px] text-[13px] font-semibold transition text-left"
                    :class="activeMenu === m.id
                        ? 'bg-[#214F43] text-white shadow-[inset_3px_0_0_#AF8950]'
                        : 'text-[#D1DFD9] hover:bg-white/10 hover:text-white'"
                >
                    <component :is="m.icon" class="w-4 h-4 shrink-0" />
                    <span>{{ m.label }}</span>
                </button>
            </nav>

            <!-- User Footer -->
            <div class="px-3.5 py-3 border-t border-white/10 flex items-center justify-between gap-2 text-[11px]">
                <div class="min-w-0">
                    <div class="font-bold text-white truncate">{{ user?.full_name }}</div>
                    <div class="text-[#9BB5AB] truncate">{{ user?.email }}</div>
                </div>
                <span class="px-2 py-0.5 rounded bg-[#AF8950]/20 text-[#E7D3A8] font-bold text-[10px] shrink-0">
                    {{ isSuperAdmin ? 'ROOT' : 'ADMIN' }}
                </span>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="min-w-0 flex flex-col">
            <header class="sticky top-0 z-30 bg-white border-b border-[#DCE3DF] px-4 md:px-6 py-2.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 flex-1 min-w-0">
                    <button
                        type="button"
                        class="md:hidden p-2 rounded-[7px] border border-[#DCE3DF] text-[#192D28]"
                        @click="mobileOpen = true"
                        aria-label="Buka menu"
                    >
                        <Menu class="w-4 h-4" />
                    </button>
                    <div class="relative flex-1 max-w-md">
                        <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            :value="searchQuery"
                            @input="$emit('update:searchQuery', $event.target.value)"
                            type="search"
                            placeholder="Cari program, peserta, atau pengaturan..."
                            class="w-full pl-9 pr-3 py-1.5 rounded-[8px] border border-[#DCE3DF] bg-[#F8FAF9] text-xs focus:bg-white focus:border-[#17644E] outline-none"
                        >
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="hidden lg:inline-block font-mono text-[11px] bg-[#F1F5F3] border border-[#DCE3DF] text-[#153C34] px-2.5 py-1 rounded-[6px] font-semibold">
                        {{ urlChip }}
                    </span>
                    <button
                        type="button"
                        @click="$emit('open-scanner')"
                        class="px-3 py-1.5 rounded-[7px] border border-[#DCE3DF] hover:border-[#17644E] bg-white text-[#153C34] text-xs font-semibold transition inline-flex items-center gap-1.5"
                    >
                        <QrCode class="w-3.5 h-3.5 text-[#17644E]" />
                        <span class="hidden sm:inline">Scanner</span>
                    </button>
                    <button
                        type="button"
                        @click="$emit('quick-action')"
                        class="px-3 py-1.5 rounded-[7px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition"
                    >
                        + Program Baru
                    </button>
                    <button
                        type="button"
                        @click="signOut"
                        title="Keluar"
                        class="p-2 rounded-[7px] border border-[#DCE3DF] hover:border-rose-300 hover:bg-rose-50 text-[#475569] hover:text-rose-700 transition"
                    >
                        <LogOut class="w-4 h-4" />
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 max-w-[1360px] w-full mx-auto space-y-5">
                <div v-if="page.props.flash?.success" class="rounded-[9px] bg-[#E8F0EC] border border-[#17644E]/30 px-4 py-2.5 text-xs font-semibold text-[#153C34]">
                    {{ page.props.flash.success }}
                </div>
                <div v-if="page.props.flash?.error" class="rounded-[9px] bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs font-semibold text-rose-800">
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
