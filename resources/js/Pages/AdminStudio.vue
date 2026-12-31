<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
    Award, BarChart3, ChevronRight, ClipboardCheck, Gift, Handshake,
    MapPin, Megaphone, Network, ShieldCheck, SlidersHorizontal, Trash2, Trophy, Ticket, X,
} from 'lucide-vue-next';

const props = defineProps({
    workspaceMode: { type: String, default: 'super_admin' },
    stats: { type: Object, default: () => ({}) },
    programs: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
    hubUsers: { type: Array, default: () => [] },
    banners: { type: Array, default: () => [] },
    missions: { type: Array, default: () => [] },
    featureToggles: { type: Array, default: () => [] },
    registrationsList: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
    auditLogs: { type: Array, default: () => [] },
    ecosystemStats: { type: Object, default: () => ({ os_synced: 0, edu_synced: 0, id_synced: 0, pending_events: 0, failed_events: 0, recent_events: [] }) },
});

const activeMenu = ref('overview');
const workspacePreview = ref(props.workspaceMode);
const searchQuery = ref('');
const studioProgramId = ref(null);
const studioTab = ref('overview');
const attendanceMode = ref('config');
const selectedIds = ref([]);
const showCreateModal = ref(false);

// Camera QR Scanner state
const cameraOpen = ref(false);
const cameraError = ref('');
const qrInput = ref('');
const videoRef = ref(null);
let mediaStream = null;
let scanTimer = null;

const stopCamera = () => {
    if (scanTimer) {
        clearInterval(scanTimer);
        scanTimer = null;
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
    }
    cameraOpen.value = false;
};

const submitQrCode = (code) => {
    if (!code || !activeProgram.value) return;
    router.post('/admin/registrations/scan-qr', {
        event_id: activeProgram.value.id,
        qr_code: code,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            qrInput.value = '';
            stopCamera();
        },
    });
};

const startCamera = async () => {
    cameraError.value = '';
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        cameraError.value = 'Browser ini tidak mendukung akses kamera langsung. Gunakan input kode tiket di bawah.';
        return;
    }
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });
        cameraOpen.value = true;
        await new Promise((r) => setTimeout(r, 60));
        if (videoRef.value) {
            videoRef.value.srcObject = mediaStream;
            await videoRef.value.play();
        }
        if ('BarcodeDetector' in window) {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            scanTimer = setInterval(async () => {
                if (!videoRef.value || videoRef.value.readyState < 2) return;
                try {
                    const codes = await detector.detect(videoRef.value);
                    if (codes.length && codes[0].rawValue) {
                        submitQrCode(codes[0].rawValue);
                    }
                } catch {
                    // ignore frame decode error
                }
            }, 350);
        } else {
            cameraError.value = 'Kamera aktif, namun auto-scan QR tidak didukung browser ini. Ketik kode tiket peserta (mis. YT-XXXXXXXX) di bawah.';
        }
    } catch {
        cameraError.value = 'Izin kamera ditolak atau kamera tidak tersedia.';
        stopCamera();
    }
};

onBeforeUnmount(() => stopCamera());

const studioTabs = [
    { id: 'overview', label: 'Overview' },
    { id: 'setup', label: 'Program Setup' },
    { id: 'registration', label: 'Registration' },
    { id: 'selection', label: 'Selection' },
    { id: 'participants', label: 'Participants' },
    { id: 'journey', label: 'Journey Builder' },
    { id: 'onboarding', label: 'Onboarding' },
    { id: 'attendance', label: 'Attendance' },
    { id: 'gamification', label: 'Gamification' },
    { id: 'communication', label: 'Communication' },
    { id: 'reports', label: 'Reports' },
    { id: 'team', label: 'Team Access' },
    { id: 'integration', label: 'Program Integration' },
];

const filteredPrograms = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.programs;
    return props.programs.filter((p) =>
        (p.title || '').toLowerCase().includes(q) ||
        (p.division || '').toLowerCase().includes(q) ||
        (p.category || '').toLowerCase().includes(q)
    );
});

const filteredApplications = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.applications;
    return props.applications.filter((a) =>
        (a.full_name || '').toLowerCase().includes(q) ||
        (a.email || '').toLowerCase().includes(q) ||
        (a.program || '').toLowerCase().includes(q)
    );
});

const activeProgram = computed(() =>
    props.programs.find((p) => p.id === studioProgramId.value) || null
);

const studioForm = reactive({
    title: '',
    category: 'Volunteer',
    division: 'Youth Development',
    phase: 'Fase persiapan',
    location_name: '',
    is_online: false,
    capacity: 100,
    description: '',
    selection_mode: 'manual',
    reg_fields: [],
    journey_steps: [],
    onboarding_config: { quiz_enabled: true, ice_breaking: 'Eksplorasi minat & peran', full_action: 'Daftar tunggu' },
    attendance_config: {
        qr_enabled: true,
        geo_enabled: true,
        radius_m: 150,
        manual_enabled: true,
        privacy_checkin_only: true,
        checkpoints: [
            { title: '01 Check-in awal', method: 'Geotag · radius 150 m', window: '08.00–08.30 WIB', zone: 'Titik lokasi / zona ditetapkan admin' },
            { title: '02 Check-out akhir', method: 'QR (scan peserta atau panitia)', window: '11.30–12.00 WIB', zone: 'Titik lokasi / zona ditetapkan admin' },
        ],
    },
    gamification_config: { xp_completion: 100, badge_name: 'Kontributor Aktif' },
    communication_config: { auto_email: true, announcement: '' },
    certificate_config: {
        enabled: true,
        min_attendance: 1,
        format: 'PDF · landscape A4',
        variables: 'Nama peserta · kegiatan · tanggal · ID · QR',
        issuance_rule: 'Presensi lengkap / approval admin / kombinasi',
    },
    team_access: [],
    integration: {
        os_connected: false,
        os_project_id: '',
        os_project_name: '',
        edu_connected: false,
        edu_course_id: '',
        edu_course_name: '',
        edu_required_before_impl: true,
        sync_categories: ['project_membership', 'task_completion', 'attendance', 'learning_progress', 'certificates', 'xp_achievements'],
    },
});

const openStudio = (prog) => {
    activeMenu.value = 'programs';
    studioProgramId.value = prog.id;
    studioTab.value = 'overview';
    Object.assign(studioForm, {
        title: prog.title || '',
        category: prog.category || 'Volunteer',
        division: prog.division || 'Youth Development',
        phase: prog.phase || 'Fase persiapan',
        location_name: prog.location_name || '',
        is_online: Boolean(prog.is_online),
        capacity: prog.capacity || 100,
        description: prog.description || '',
        selection_mode: prog.selection_mode || 'manual',
        reg_fields: JSON.parse(JSON.stringify(prog.reg_fields || [])),
        journey_steps: [...(prog.journey_steps || [])],
        onboarding_config: { ...(prog.onboarding_config || { quiz_enabled: true, ice_breaking: '' }) },
        attendance_config: JSON.parse(JSON.stringify(prog.attendance_config || {
            qr_enabled: true,
            geo_enabled: true,
            radius_m: 150,
            manual_enabled: true,
            privacy_checkin_only: true,
            checkpoints: [
                { title: '01 Check-in awal', method: 'Geotag · radius 150 m', window: '08.00–08.30 WIB', zone: 'Titik lokasi / zona ditetapkan admin' },
                { title: '02 Check-out akhir', method: 'QR (scan peserta atau panitia)', window: '11.30–12.00 WIB', zone: 'Titik lokasi / zona ditetapkan admin' },
            ],
        })),
        gamification_config: { ...(prog.gamification_config || { xp_completion: 100, badge_name: 'Kontributor Aktif' }) },
        communication_config: { ...(prog.communication_config || { auto_email: true, announcement: '' }) },
        certificate_config: JSON.parse(JSON.stringify(prog.certificate_config || {
            enabled: true,
            min_attendance: 1,
            format: 'PDF · landscape A4',
            variables: 'Nama peserta · kegiatan · tanggal · ID · QR',
            issuance_rule: 'Presensi lengkap / approval admin / kombinasi',
        })),
        team_access: [...(prog.team_access || [])],
        integration: JSON.parse(JSON.stringify(prog.integration || {
            os_connected: false, os_project_id: '', os_project_name: '',
            edu_connected: false, edu_course_id: '', edu_course_name: '',
            edu_required_before_impl: true,
            sync_categories: ['project_membership', 'task_completion', 'attendance', 'learning_progress', 'certificates', 'xp_achievements'],
        })),
    });
};

const saveStudioConfig = () => {
    if (!activeProgram.value) return;
    if (studioTab.value === 'integration') {
        router.patch(`/admin/programs/${activeProgram.value.id}/integration`, studioForm.integration, { preserveScroll: true });
        return;
    }
    router.patch(`/admin/programs/${activeProgram.value.id}/config`, studioForm, { preserveScroll: true });
};

const toggleProgramStatus = (prog) => {
    router.patch(`/admin/programs/${prog.id}/status`, {}, { preserveScroll: true });
};

const newProgramForm = useForm({
    title: '',
    category: 'Volunteer',
    division: 'Youth Development',
    location_name: 'Bandung / Online',
    is_online: false,
    capacity: 100,
    description: '',
});

const submitNewProgram = () => {
    newProgramForm.post('/admin/programs', {
        onSuccess: () => {
            newProgramForm.reset('title', 'description');
            showCreateModal.value = false;
            activeMenu.value = 'programs';
        },
    });
};

const bannerForm = useForm({
    badge: 'PENGUMUMAN',
    title: '',
    subtitle: '',
    cta_label: 'Lihat Detail',
    cta_url: '/kegiatan',
    is_active: true,
});

const missionForm = useForm({
    title: '',
    category: 'siaga',
    xp_reward: 25,
    target_url: '/siaga',
});

const toggleSelect = (id) => {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    } else {
        selectedIds.value.push(id);
    }
};

const runBulk = (action) => {
    if (!selectedIds.value.length) return;
    router.post('/admin/people/bulk', { ids: selectedIds.value, action }, {
        preserveScroll: true,
        onSuccess: () => { selectedIds.value = []; },
    });
};

const updateUserRole = (u, role) => {
    router.patch(`/admin/users/${u.id}/access`, {
        role,
        admin_permissions: u.admin_permissions,
        assigned_program_ids: u.assigned_program_ids || [],
    }, { preserveScroll: true });
};

const toggleUserPermission = (u, perm) => {
    const current = Array.isArray(u.admin_permissions) ? [...u.admin_permissions] : ['overview', 'programs', 'people', 'content', 'analytics'];
    const next = current.includes(perm) ? current.filter((x) => x !== perm) : [...current, perm];
    router.patch(`/admin/users/${u.id}/access`, {
        role: u.role,
        admin_permissions: next,
        assigned_program_ids: u.assigned_program_ids || [],
    }, { preserveScroll: true });
};

const openStudioTab = (tab) => {
    if (props.programs.length) {
        openStudio(props.programs[0]);
        studioTab.value = tab;
    } else {
        activeMenu.value = 'programs';
    }
};

const runSingleAction = (id, action) => {
    router.post('/admin/people/bulk', { ids: [id], action }, { preserveScroll: true });
};

const reviewCounts = computed(() => {
    const list = filteredApplications.value;
    return {
        pending: list.filter((a) => a.status === 'submitted' || a.status === 'pending').length,
        approved: list.filter((a) => a.status === 'approved').length,
        rejected: list.filter((a) => a.status === 'rejected').length,
    };
});

const experienceTab = ref('challenge');
const rewardForm = reactive({
    xp_points: '500 XP · 100 reward points',
    cash_prize: 'Rp500.000',
    voucher: 'Tote bag · voucher EDU · mentoring',
    winners_stock: '3 pemenang · batas inventori',
});
const challengeForm = reactive({
    type: 'Competition · inovasi produk',
    participants: 'Tim / individu / keduanya',
    form_mode: 'Profil otomatis · pertanyaan tambahan · seleksi',
    schedule_quota: 'Deadline, kapasitas, tahap seleksi',
});

const openScannerShortcut = () => {
    if (props.programs.length) {
        openStudio(props.programs[0]);
        studioTab.value = 'attendance';
        attendanceMode.value = 'live';
    } else {
        activeMenu.value = 'programs';
    }
};

const activeFeatureCount = computed(() => props.featureToggles.filter((f) => f.is_enabled).length);
</script>

<template>
    <AdminLayout
        v-model:active-menu="activeMenu"
        v-model:search-query="searchQuery"
        v-model:workspace-preview="workspacePreview"
        @quick-action="showCreateModal = true"
        @open-scanner="openScannerShortcut"
    >
        <Head title="SIYOTA Admin — YOTA HUB Management System" />

        <!-- 1. OVERVIEW -->
        <template v-if="activeMenu === 'overview'">
            <div
                class="rounded-[10px] border px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs"
                :class="workspacePreview === 'super_admin' ? 'bg-[#153C34] text-white border-[#153C34]' : 'bg-[#FFFBEB] text-[#92400E] border-[#FDE68A]'"
            >
                <span>
                    <strong>{{ workspacePreview === 'super_admin' ? 'Super Admin Workspace' : 'Admin Workspace (Terbatas)' }}</strong>
                    — {{ workspacePreview === 'super_admin'
                        ? 'Kontrol penuh seluruh ekosistem: 8 modul, Access Control, Integration Center, Global Feature Control & Audit Trail.'
                        : 'Mengelola program, seleksi peserta, konten, dan analitik sesuai izin yang diberikan Super Admin.' }}
                </span>
                <span class="px-2 py-0.5 rounded font-bold text-[10px]" :class="workspacePreview === 'super_admin' ? 'bg-white/15 text-[#E7D3A8]' : 'bg-[#FEF3C7] text-[#92400E]'">
                    {{ workspacePreview === 'super_admin' ? 'GLOBAL ACCESS' : 'SCOPED ACCESS' }}
                </span>
            </div>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                        {{ workspacePreview === 'super_admin' ? 'Organization / Global' : 'Admin Workspace' }}
                    </div>
                    <h1 class="text-xl font-extrabold text-[#192D28]">Overview</h1>
                    <p class="text-xs text-[#64748B]">Organization-wide monitoring seluruh program dan partisipasi YOTA HUB</p>
                </div>
                <button
                    v-if="programs.length"
                    type="button"
                    @click="openStudio(programs[0])"
                    class="px-3.5 py-2 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition"
                >
                    Buka Program Studio
                </button>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4">
                    <div class="text-xs font-semibold text-[#64748B]">Active programs</div>
                    <div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.active_programs ?? 0 }}</div>
                    <div class="text-[11px] font-semibold text-[#17644E]">Total {{ stats.total_programs ?? 0 }} program</div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4">
                    <div class="text-xs font-semibold text-[#64748B]">Participants</div>
                    <div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.participants ?? 0 }}</div>
                    <div class="text-[11px] font-semibold text-[#17644E]">Tersinkron YOTA ID</div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4">
                    <div class="text-xs font-semibold text-[#64748B]">Pending review</div>
                    <div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.pending_review ?? 0 }}</div>
                    <div class="text-[11px] font-semibold text-[#AF8950]">Menunggu verifikasi</div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4">
                    <div class="text-xs font-semibold text-[#64748B]">Event registrations</div>
                    <div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.registrations ?? 0 }}</div>
                    <div class="text-[11px] font-semibold text-[#17644E]">{{ stats.communities ?? 0 }} komunitas aktif</div>
                </div>
            </div>

            <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#192D28]">Kelola Ekosistem</h2>
                    <span class="text-[11px] text-[#64748B]">Akses cepat seluruh modul Admin &amp; Super Admin</span>
                </div>
                <div class="grid sm:grid-cols-2 gap-2.5">
                    <button type="button" @click="openStudioTab('registration')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Ticket class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Kegiatan &amp; pendaftaran</div><div class="text-[11px] text-[#64748B]">Form, event, tiket, seleksi</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="openStudioTab('attendance')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><MapPin class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Presensi &amp; check-in</div><div class="text-[11px] text-[#64748B]">Geotag, QR, konfigurasi checkpoint</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="openStudioTab('reports')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Award class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Credential Studio</div><div class="text-[11px] text-[#64748B]">Template PDF, gambar, piagam</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'challenge'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Trophy class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Challenge &amp; lomba</div><div class="text-[11px] text-[#64748B]">Quest, kompetisi, kuis, juri</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'kolaborasi'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Handshake class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Project &amp; kolaborasi</div><div class="text-[11px] text-[#64748B]">Official, mentor, YOTA OS &amp; EDU</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'rewards'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Gift class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Reward Manager</div><div class="text-[11px] text-[#64748B]">Poin, hadiah dan merchandise</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'content'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Megaphone class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Banner &amp; promosi</div><div class="text-[11px] text-[#64748B]">Iklan kegiatan, seminar, sponsor</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'siaga'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><ShieldCheck class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Siaga Mission Studio</div><div class="text-[11px] text-[#64748B]">Misi kesiapsiagaan harian, review materi</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'people'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><ClipboardCheck class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Seleksi peserta &amp; Moderasi</div><div class="text-[11px] text-[#64748B]">Review aplikasi &amp; keamanan sosial</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'analytics'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><BarChart3 class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Analitik onboarding</div><div class="text-[11px] text-[#64748B]">Minat &amp; rekomendasi agregat</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-4">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#192D28]">Program Terdaftar</h2>
                        <button type="button" @click="activeMenu = 'programs'" class="text-xs font-semibold text-[#17644E] hover:underline">Kelola semua →</button>
                    </div>
                    <div class="divide-y divide-[#EEF2F0]">
                        <div v-for="p in filteredPrograms.slice(0, 5)" :key="p.id" class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-[#192D28] truncate">{{ p.title }}</div>
                                <div class="text-[11px] text-[#64748B]">{{ p.division }} · {{ p.applicants }}/{{ p.capacity }} peserta</div>
                            </div>
                            <button type="button" @click="openStudio(p)" class="px-2.5 py-1 rounded-[6px] border border-[#DCE3DF] text-[11px] font-semibold hover:border-[#17644E]">
                                Studio
                            </button>
                        </div>
                        <div v-if="!filteredPrograms.length" class="py-4 text-xs text-[#64748B] text-center">Belum ada program. Klik + Program Baru.</div>
                    </div>
                </div>

                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#192D28]">Audit Trail Terbaru</h2>
                        <span class="text-[11px] text-[#64748B]">Real-time log</span>
                    </div>
                    <div class="divide-y divide-[#EEF2F0]">
                        <div v-for="log in auditLogs.slice(0, 5)" :key="log.id" class="py-2">
                            <div class="text-xs font-semibold text-[#192D28]">{{ log.action }}</div>
                            <div class="text-[11px] text-[#64748B]">{{ log.actor_name }} · {{ log.workspace_role }}</div>
                        </div>
                        <div v-if="!auditLogs.length" class="py-4 text-xs text-[#64748B] text-center">Belum ada aktivitas tercatat.</div>
                    </div>
                </div>
            </div>
        </template>

        <!-- 2. PROGRAMS & PROGRAM MANAGEMENT STUDIO -->
        <template v-if="activeMenu === 'programs'">
            <div v-if="!activeProgram" class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Programs / Daftar Program</div>
                        <h1 class="text-xl font-extrabold text-[#192D28]">Pengelolaan Program &amp; Kegiatan</h1>
                        <p class="text-xs text-[#64748B]">Buka Program Management Studio untuk mengatur pendaftaran, seleksi, journey, presensi, hingga sertifikat.</p>
                    </div>
                    <button type="button" @click="showCreateModal = true" class="px-3.5 py-2 rounded-[8px] bg-[#17644E] text-white text-xs font-semibold">
                        + Buat Program Baru
                    </button>
                </div>

                <div class="bg-white border border-[#DCE3DF] rounded-[10px] overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F8FAF9] text-[#64748B] uppercase text-[10.5px] border-b border-[#DCE3DF]">
                            <tr>
                                <th class="px-4 py-2.5">Program</th>
                                <th class="px-4 py-2.5">Divisi</th>
                                <th class="px-4 py-2.5">Fase</th>
                                <th class="px-4 py-2.5">Pendaftar</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F0]">
                            <tr v-for="p in filteredPrograms" :key="p.id" class="hover:bg-[#FAFDFB]">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#192D28]">{{ p.title }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ p.category }} · Seleksi: {{ p.selection_mode }}</div>
                                </td>
                                <td class="px-4 py-3">{{ p.division }}</td>
                                <td class="px-4 py-3">{{ p.phase }}</td>
                                <td class="px-4 py-3 font-semibold">{{ p.applicants }} / {{ p.capacity }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-[5px] text-[10.5px] font-bold" :class="p.status === 'published' ? 'bg-[#E8F0EC] text-[#17644E]' : 'bg-[#F7F3EA] text-[#8A6732]'">
                                        {{ p.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <button type="button" @click="openStudio(p)" class="px-3 py-1.5 rounded-[7px] bg-[#153C34] hover:bg-[#17644E] text-white text-[11px] font-semibold">
                                        Buka Studio →
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PROGRAM MANAGEMENT STUDIO (12 SUBMODUL) -->
            <div v-else class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Programs / Program Workspace</div>
                        <h1 class="text-xl font-extrabold text-[#192D28]">Program Management Studio</h1>
                    </div>
                    <button type="button" @click="studioProgramId = null" class="px-3 py-1.5 rounded-[7px] border border-[#DCE3DF] bg-white text-xs font-semibold">
                        ← Kembali ke Daftar
                    </button>
                </div>

                <div class="rounded-[12px] bg-[#153C34] text-white p-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-white/15 text-[#E7D3A8] text-[10px] font-bold uppercase">{{ activeProgram.phase }} · {{ activeProgram.status }}</span>
                        <h2 class="text-lg font-extrabold mt-1">{{ activeProgram.title }}</h2>
                        <p class="text-xs text-[#C8DAD3]">{{ activeProgram.division }} · {{ activeProgram.applicants }}/{{ activeProgram.capacity }} pendaftar</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleProgramStatus(activeProgram)" class="px-3 py-1.5 rounded-[7px] bg-white/15 hover:bg-white/25 text-white text-xs font-semibold">
                            {{ activeProgram.status === 'published' ? 'Jadikan Draft' : 'Publish Program' }}
                        </button>
                        <button type="button" @click="saveStudioConfig" class="px-3.5 py-1.5 rounded-[7px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold">
                            Simpan Konfigurasi
                        </button>
                    </div>
                </div>

                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-2 flex flex-wrap gap-1.5">
                    <button
                        v-for="t in studioTabs"
                        :key="t.id"
                        type="button"
                        @click="studioTab = t.id"
                        class="px-3 py-1.5 rounded-[7px] text-xs font-semibold transition"
                        :class="studioTab === t.id ? 'bg-[#153C34] text-white' : 'text-[#475569] hover:bg-[#F1F5F3]'"
                    >
                        {{ t.label }}
                    </button>
                </div>

                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-5 space-y-4">
                    <template v-if="studioTab === 'overview'">
                        <h3 class="text-sm font-bold">Ringkasan Program</h3>
                        <p class="text-xs text-[#64748B]">{{ activeProgram.description || 'Belum ada deskripsi.' }}</p>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="p-3 rounded-[8px] border border-[#DCE3DF]"><div class="text-[11px] text-[#64748B]">Pendaftar</div><div class="text-lg font-extrabold">{{ activeProgram.applicants }}</div></div>
                            <div class="p-3 rounded-[8px] border border-[#DCE3DF]"><div class="text-[11px] text-[#64748B]">Kuota</div><div class="text-lg font-extrabold">{{ studioForm.capacity }}</div></div>
                            <div class="p-3 rounded-[8px] border border-[#DCE3DF]"><div class="text-[11px] text-[#64748B]">Mode Seleksi</div><div class="text-sm font-extrabold mt-1">{{ studioForm.selection_mode }}</div></div>
                            <div class="p-3 rounded-[8px] border border-[#DCE3DF]"><div class="text-[11px] text-[#64748B]">Field Form</div><div class="text-lg font-extrabold">{{ studioForm.reg_fields.length }}</div></div>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'setup'">
                        <h3 class="text-sm font-bold">Program Setup — Identitas &amp; Konfigurasi</h3>
                        <div class="grid md:grid-cols-2 gap-3 text-xs">
                            <label class="space-y-1"><span>Judul Program</span><input v-model="studioForm.title" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></label>
                            <label class="space-y-1"><span>Divisi</span><input v-model="studioForm.division" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></label>
                            <label class="space-y-1"><span>Fase</span><input v-model="studioForm.phase" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></label>
                            <label class="space-y-1"><span>Kuota</span><input v-model.number="studioForm.capacity" type="number" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></label>
                            <label class="space-y-1 md:col-span-2"><span>Lokasi / Platform</span><input v-model="studioForm.location_name" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></label>
                            <label class="space-y-1 md:col-span-2"><span>Deskripsi</span><textarea v-model="studioForm.description" rows="3" class="w-full px-3 py-2 rounded-[7px] border border-[#DCE3DF]"></textarea></label>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'registration'">
                        <!-- 4-Step Quick Stepper -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            <button type="button" @click="studioTab = 'setup'" class="px-3 py-2 rounded-[8px] bg-[#EEF3F0] text-[#153C34] font-semibold text-left hover:bg-[#E1EAE5]">1. Informasi</button>
                            <button type="button" @click="studioTab = 'registration'" class="px-3 py-2 rounded-[8px] bg-[#153C34] text-white font-semibold text-left">2. Pendaftaran</button>
                            <button type="button" @click="studioTab = 'attendance'" class="px-3 py-2 rounded-[8px] bg-[#EEF3F0] text-[#153C34] font-semibold text-left hover:bg-[#E1EAE5]">3. Presensi</button>
                            <button type="button" @click="studioTab = 'overview'" class="px-3 py-2 rounded-[8px] bg-[#EEF3F0] text-[#153C34] font-semibold text-left hover:bg-[#E1EAE5]">4. Tinjau</button>
                        </div>

                        <div class="grid lg:grid-cols-[1.15fr_.85fr] gap-5 items-start">
                            <!-- Left: Formulir pendaftaran -->
                            <div class="space-y-3.5">
                                <h3 class="text-sm font-extrabold text-[#192D28]">Formulir pendaftaran</h3>
                                <div class="rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB] p-4 space-y-1">
                                    <div class="text-xs font-bold text-[#153C34]">✓ Identitas akun otomatis</div>
                                    <p class="text-[11px] text-[#64748B]">Nama · email · data diri diambil dari CORE. Tidak dapat ditambahkan ulang sebagai pertanyaan biasa.</p>
                                    <p class="text-[11px] text-[#64748B]">Jika belum lengkap: arahkan ke profil.</p>
                                </div>

                                <div class="text-xs font-bold text-[#192D28] pt-1">Pertanyaan khusus kegiatan</div>
                                <div class="space-y-2">
                                    <div v-for="(f, idx) in studioForm.reg_fields" :key="idx" class="rounded-[10px] border border-[#DCE3DF] p-3 text-xs space-y-2 bg-white">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-[#192D28]">{{ idx + 1 }}. {{ f.label || 'Pertanyaan baru' }}</span>
                                            <button type="button" @click="studioForm.reg_fields.splice(idx, 1)" class="text-rose-600 p-1"><Trash2 class="w-3.5 h-3.5" /></button>
                                        </div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <input v-model="f.label" placeholder="Label pertanyaan" class="px-2.5 py-1.5 rounded border border-[#DCE3DF]">
                                            <select v-model="f.type" class="px-2.5 py-1.5 rounded border border-[#DCE3DF]">
                                                <option>Teks singkat</option>
                                                <option>Teks panjang</option>
                                                <option>Pilihan tunggal</option>
                                                <option>Pilihan ganda</option>
                                                <option>Tanggal/jam</option>
                                                <option>Angka</option>
                                                <option>File</option>
                                                <option>Persetujuan</option>
                                            </select>
                                            <label class="flex items-center gap-1.5 text-[11px] font-semibold"><input type="checkbox" v-model="f.required"> Wajib diisi</label>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="studioForm.reg_fields.push({ label: 'Pertanyaan Baru', type: 'Pilihan tunggal', required: false })"
                                    class="w-full py-2.5 rounded-[8px] border border-[#DCE3DF] hover:border-[#17644E] bg-white text-xs font-bold text-[#192D28] transition"
                                >
                                    + Tambah / edit pertanyaan
                                </button>
                                <div class="rounded-[8px] bg-[#FFFBEB] border border-[#FDE68A] px-3 py-2 text-[11px] text-[#92400E]">
                                    Tipe: teks, pilihan, file, tanggal, angka, persetujuan. Dukung aturan tampil jika jawaban tertentu.
                                </div>
                            </div>

                            <!-- Right: Mode penerimaan & Kuota -->
                            <div class="space-y-3.5">
                                <h3 class="text-sm font-extrabold text-[#192D28]">Mode penerimaan</h3>
                                <div class="space-y-2 text-xs">
                                    <label
                                        v-for="m in [
                                            { id: 'auto', title: 'Langsung diterima', desc: 'Jika memenuhi syarat dan kuota.' },
                                            { id: 'manual', title: 'Review tunggal', desc: 'Admin meninjau sebelum menerima.' },
                                            { id: 'multi_stage', title: 'Seleksi bertahap', desc: 'Atur beberapa tahap dan penilaian.' },
                                        ]"
                                        :key="m.id"
                                        class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border cursor-pointer transition"
                                        :class="studioForm.selection_mode === m.id ? 'border-[#17644E] bg-[#F4F8F6]' : 'border-[#DCE3DF] bg-white'"
                                    >
                                        <div class="flex items-start gap-2.5">
                                            <input type="radio" :value="m.id" v-model="studioForm.selection_mode" class="mt-0.5 accent-[#17644E]">
                                            <div>
                                                <div class="font-bold text-[#192D28]">{{ m.title }}</div>
                                                <div class="text-[11px] text-[#64748B]">{{ m.desc }}</div>
                                            </div>
                                        </div>
                                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0 mt-1" />
                                    </label>
                                </div>

                                <label class="block space-y-1 text-xs">
                                    <span class="font-semibold text-[#192D28]">Kuota kegiatan</span>
                                    <input v-model.number="studioForm.capacity" type="number" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]">
                                </label>

                                <label class="block space-y-1 text-xs">
                                    <span class="font-semibold text-[#192D28]">Jika penuh</span>
                                    <select v-model="studioForm.onboarding_config.full_action" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]">
                                        <option value="Daftar tunggu">Daftar tunggu</option>
                                        <option value="Tutup otomatis">Tutup pendaftaran otomatis</option>
                                    </select>
                                </label>

                                <div class="space-y-2 pt-1">
                                    <button type="button" @click="studioTab = 'attendance'" class="w-full py-2.5 rounded-[8px] bg-[#153C34] hover:bg-[#17644E] text-white text-xs font-semibold transition">
                                        Atur presensi →
                                    </button>
                                    <button type="button" @click="studioTab = 'reports'" class="w-full py-2.5 rounded-[8px] border border-[#DCE3DF] hover:border-[#17644E] bg-white text-xs font-semibold text-[#192D28] transition">
                                        Template piagam
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'selection'">
                        <h3 class="text-sm font-bold">Selection — Mekanisme Seleksi</h3>
                        <div class="grid gap-2 max-w-lg text-xs">
                            <label v-for="m in [{ id: 'auto', t: 'Langsung Lolos' }, { id: 'manual', t: 'Manual Review Admin' }, { id: 'multi_stage', t: 'Multi-Tahap (Seleksi & Wawancara)' }]" :key="m.id" class="flex items-center justify-between p-3 rounded-[8px] border border-[#DCE3DF] cursor-pointer">
                                <span class="font-semibold">{{ m.t }}</span>
                                <input type="radio" :value="m.id" v-model="studioForm.selection_mode">
                            </label>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'reports'">
                        <div class="grid lg:grid-cols-[1.1fr_.9fr] gap-5 items-start">
                            <!-- Left: Credential Studio Form -->
                            <div class="space-y-3.5 text-xs">
                                <div>
                                    <h3 class="text-sm font-extrabold text-[#192D28]">Credential Studio</h3>
                                    <p class="text-[11px] text-[#64748B]">Template piagam per event, challenge atau program.</p>
                                </div>
                                <div class="p-4 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB] space-y-1">
                                    <div class="font-bold text-[#153C34]">Template piagam</div>
                                    <div class="text-[11px] text-[#64748B]">Desain dasar A4 dengan integrasi data peserta otomatis dari SIYOTA ID / CORE.</div>
                                </div>
                                <label class="block space-y-1">
                                    <span class="font-semibold text-[#192D28]">Format &amp; orientasi</span>
                                    <select v-model="studioForm.certificate_config.format" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF] bg-white">
                                        <option>PDF · landscape A4</option>
                                        <option>PDF · portrait A4</option>
                                        <option>PNG · 1920x1080</option>
                                    </select>
                                </label>
                                <label class="block space-y-1">
                                    <span class="font-semibold text-[#192D28]">Variabel dinamis</span>
                                    <input v-model="studioForm.certificate_config.variables" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF] bg-white">
                                </label>
                                <label class="block space-y-1">
                                    <span class="font-semibold text-[#192D28]">Syarat penerbitan</span>
                                    <select v-model="studioForm.certificate_config.issuance_rule" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF] bg-white">
                                        <option>Presensi lengkap / approval admin / kombinasi</option>
                                        <option>Presensi lengkap (QR / Geotag)</option>
                                        <option>Approval manual Admin</option>
                                        <option>Lulus kuis &amp; tugas</option>
                                    </select>
                                </label>
                                <button type="button" @click="saveStudioConfig" class="w-full py-2.5 rounded-[8px] bg-[#153C34] hover:bg-[#17644E] text-white font-semibold transition">
                                    Simpan Template Piagam
                                </button>
                            </div>

                            <!-- Right: Live Preview & Info -->
                            <div class="space-y-3 text-xs">
                                <div class="p-4 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB] space-y-2">
                                    <div class="flex items-center justify-between">
                                        <strong class="text-[#153C34]">Pratinjau Piagam ({{ studioForm.certificate_config.format }})</strong>
                                        <span class="px-2 py-0.5 rounded bg-[#E8F0EC] text-[#17644E] text-[10px] font-bold">Valid · QR</span>
                                    </div>
                                    <div class="rounded-[8px] border border-dashed border-[#BBD2C8] bg-white p-4 text-center space-y-1.5">
                                        <div class="text-[10px] uppercase tracking-widest text-[#AF8950] font-bold">Yayasan Yota Wujudkan Asa</div>
                                        <div class="text-sm font-extrabold text-[#153C34]">SERTIFIKAT PARTISIPASI</div>
                                        <div class="text-xs font-semibold text-[#192D28]">[Nama Peserta — Sinkron SIYOTA ID]</div>
                                        <div class="text-[11px] text-[#64748B]">Program: {{ activeProgram.title }}</div>
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white space-y-0.5">
                                    <div class="font-bold text-[#192D28]">Verifikasi</div>
                                    <div class="text-[11px] text-[#64748B]">Nomor unik · QR · status valid / dicabut</div>
                                </div>
                                <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white space-y-0.5">
                                    <div class="font-bold text-[#192D28]">Data CORE</div>
                                    <div class="text-[11px] text-[#64748B]">Nama dan data event mengisi otomatis</div>
                                </div>
                                <button type="button" @click="studioTab = 'registration'" class="w-full py-2 rounded-[8px] border border-[#DCE3DF] hover:border-[#17644E] font-semibold">
                                    Kembali ke event builder
                                </button>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'integration'">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold">Program Integration Builder</h3>
                                <p class="text-[11px] text-[#64748B]">Hubungkan program ini dengan YOTA OS dan YOTA EDU tanpa menulis kode.</p>
                            </div>
                            <button type="button" @click="saveStudioConfig" class="px-3 py-1.5 rounded-[7px] bg-[#17644E] text-white text-xs font-semibold">Simpan Integration</button>
                        </div>
                        <div class="grid md:grid-cols-2 gap-3 text-xs">
                            <div class="p-3.5 rounded-[9px] border border-[#DCE3DF] space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <strong>YOTA OS · Project &amp; Operations</strong>
                                    <label class="flex items-center gap-1.5 font-semibold"><input type="checkbox" v-model="studioForm.integration.os_connected"> Hubungkan</label>
                                </div>
                                <input v-model="studioForm.integration.os_project_name" placeholder="Nama project terhubung (mis. Disaster Resilience 2027)" class="w-full px-3 py-1.5 rounded border border-[#DCE3DF]">
                                <input v-model="studioForm.integration.os_project_id" placeholder="ID Project OS (opsional)" class="w-full px-3 py-1.5 rounded border border-[#DCE3DF]">
                            </div>
                            <div class="p-3.5 rounded-[9px] border border-[#DCE3DF] space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <strong>YOTA EDU · Learning &amp; Competency</strong>
                                    <label class="flex items-center gap-1.5 font-semibold"><input type="checkbox" v-model="studioForm.integration.edu_connected"> Hubungkan</label>
                                </div>
                                <input v-model="studioForm.integration.edu_course_name" placeholder="Nama kursus/shortcourse (mis. Shortcourse Disaster Resilience)" class="w-full px-3 py-1.5 rounded border border-[#DCE3DF]">
                                <label class="flex items-center gap-1.5"><input type="checkbox" v-model="studioForm.integration.edu_required_before_impl"> Wajib lulus sebelum tahap implementasi OS</label>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-[9px] border border-[#DCE3DF] space-y-2 text-xs">
                            <strong>Automatic Data Sync ({{ studioForm.integration.sync_categories.length }} kategori dipilih)</strong>
                            <div class="grid sm:grid-cols-3 gap-2">
                                <label v-for="cat in [
                                    { k: 'project_membership', l: 'Project membership' },
                                    { k: 'task_completion', l: 'Task completion' },
                                    { k: 'attendance', l: 'Attendance & contribution' },
                                    { k: 'learning_progress', l: 'Learning progress' },
                                    { k: 'certificates', l: 'Certificates & skills' },
                                    { k: 'xp_achievements', l: 'XP & achievements' },
                                ]" :key="cat.k" class="flex items-center gap-2 p-2 rounded border border-[#EEF2F0]">
                                    <input type="checkbox" :value="cat.k" v-model="studioForm.integration.sync_categories">
                                    <span>{{ cat.l }}</span>
                                </label>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="studioTab === 'attendance'">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#EEF2F0]">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#192D28]">{{ attendanceMode === 'live' ? 'Presensi Live &amp; Check-in' : 'Konfigurasi Presensi' }}</h3>
                                <p class="text-[11px] text-[#64748B]">{{ attendanceMode === 'live' ? 'Pantau checkpoint per peserta, dengan fallback manual dan audit.' : 'Jumlah checkpoint, metode, zona dan jendela waktu dipilih per program.' }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 bg-[#F4F6F5] p-1 rounded-[8px] border border-[#DCE3DF] text-xs">
                                <button type="button" @click="attendanceMode = 'config'" class="px-3 py-1 rounded-[6px] font-semibold" :class="attendanceMode === 'config' ? 'bg-[#153C34] text-white' : 'text-[#475569]'">Konfigurasi</button>
                                <button type="button" @click="attendanceMode = 'live'" class="px-3 py-1 rounded-[6px] font-semibold" :class="attendanceMode === 'live' ? 'bg-[#153C34] text-white' : 'text-[#475569]'">Presensi Live</button>
                            </div>
                        </div>

                        <div v-if="attendanceMode === 'live'" class="grid lg:grid-cols-[1.15fr_.85fr] gap-5 items-start">
                            <div class="space-y-3">
                                <div class="flex flex-wrap gap-2 text-[11px]">
                                    <span v-for="(cp, idx) in (studioForm.attendance_config.checkpoints || [])" :key="idx" class="px-2.5 py-1 rounded-[6px] font-bold" :class="idx === 0 ? 'bg-[#E8F0EC] text-[#17644E]' : 'bg-[#FFFBEB] text-[#92400E]'">
                                        {{ cp.title }} · {{ idx === 0 ? 'aktif' : 'menunggu' }}
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    <div
                                        v-for="reg in registrationsList.filter((r) => r.event_id === activeProgram.id)"
                                        :key="reg.id"
                                        class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white flex items-center justify-between gap-3 text-xs"
                                    >
                                        <div>
                                            <div class="font-bold text-[#192D28]">Peserta #{{ String(reg.id).slice(0, 8) }}</div>
                                            <div class="text-[11px] text-[#64748B]">
                                                {{ reg.status === 'checked_in' ? `Check-in ${reg.checked_in_at || ''} WIB · terverifikasi` : 'Belum check-in · menunggu validasi' }}
                                            </div>
                                        </div>
                                        <button
                                            v-if="reg.status !== 'checked_in'"
                                            type="button"
                                            @click="router.patch(`/admin/registrations/${reg.id}/checkin`, {}, { preserveScroll: true })"
                                            class="px-3 py-1.5 rounded-[7px] bg-[#17644E] text-white text-[11px] font-semibold"
                                        >
                                            Verifikasi manual
                                        </button>
                                        <span v-else class="px-2.5 py-1 rounded bg-[#E8F0EC] text-[#17644E] text-[11px] font-bold">Hadir</span>
                                    </div>
                                    <div v-if="!registrationsList.filter((r) => r.event_id === activeProgram.id).length" class="p-4 rounded-[10px] border border-dashed border-[#DCE3DF] text-xs text-[#64748B] text-center">
                                        Belum ada peserta terdaftar untuk check-in pada kegiatan ini.
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB] text-xs">
                                    <div class="font-bold text-[#153C34]">Audit presensi</div>
                                    <div class="text-[11px] text-[#64748B]">Waktu, checkpoint, metode, petugas, serta alasan perubahan tercatat di Audit Trail.</div>
                                </div>
                            </div>

                            <div class="p-5 rounded-[12px] border border-[#DCE3DF] bg-white text-center space-y-3">
                                <div class="text-sm font-extrabold text-[#192D28]">Scanner QR Peserta</div>
                                <div v-if="cameraOpen" class="space-y-2">
                                    <video ref="videoRef" playsinline muted class="w-full rounded-[10px] border border-[#17644E] bg-black aspect-square object-cover" />
                                    <button type="button" @click="stopCamera" class="w-full py-2 rounded-[8px] border border-rose-200 text-rose-700 text-xs font-semibold">
                                        Tutup Kamera
                                    </button>
                                </div>
                                <div v-else class="w-28 h-28 mx-auto rounded-[10px] border border-[#DCE3DF] bg-[#F8FAF9] grid place-items-center p-2">
                                    <svg viewBox="0 0 24 24" class="w-20 h-20 text-[#153C34]" fill="currentColor">
                                        <path d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm10 0h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2zm4-4h2v2h-2v-2zm0 4h2v2h-2v-2z"/>
                                    </svg>
                                </div>
                                <p v-if="cameraError" class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-[7px] px-2.5 py-1.5">{{ cameraError }}</p>
                                <button v-if="!cameraOpen" type="button" @click="startCamera" class="w-full py-2.5 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition">
                                    Buka Kamera Scan QR
                                </button>
                                <form @submit.prevent="submitQrCode(qrInput)" class="flex gap-1.5 pt-1">
                                    <input v-model="qrInput" placeholder="Atau ketik kode YT-XXXXXXXX" class="flex-1 px-2.5 py-1.5 rounded-[7px] border border-[#DCE3DF] text-xs">
                                    <button type="submit" class="px-3 py-1.5 rounded-[7px] bg-[#153C34] text-white text-xs font-semibold">Cek</button>
                                </form>
                                <button type="button" @click="attendanceMode = 'config'" class="w-full py-2 rounded-[8px] border border-[#DCE3DF] text-xs font-semibold">Konfigurasi checkpoint</button>
                            </div>
                        </div>

                        <div v-else class="grid lg:grid-cols-[1.15fr_.85fr] gap-5 items-start">
                            <!-- Left: Checkpoint kegiatan -->
                            <div class="space-y-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-extrabold text-[#192D28]">Checkpoint kegiatan</h3>
                                        <p class="text-[11px] text-[#64748B]">Jumlah checkpoint, metode, zona dan jendela waktu dipilih per program.</p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="(studioForm.attendance_config.checkpoints ||= []).push({ title: `${String((studioForm.attendance_config.checkpoints?.length || 0) + 1).padStart(2, '0')} Checkpoint tambahan`, method: 'QR (scan peserta atau panitia)', window: '13.00–13.30 WIB', zone: 'Titik lokasi / zona ditetapkan admin' })"
                                        class="px-2.5 py-1.5 rounded-[7px] border border-[#DCE3DF] hover:border-[#17644E] text-[11px] font-bold"
                                    >
                                        + Checkpoint
                                    </button>
                                </div>

                                <div
                                    v-for="(cp, idx) in (studioForm.attendance_config.checkpoints || [])"
                                    :key="idx"
                                    class="rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB] p-4 space-y-2.5 text-xs"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <input v-model="cp.title" class="font-extrabold text-[#153C34] bg-transparent border-b border-transparent focus:border-[#17644E] outline-none">
                                        <button
                                            v-if="(studioForm.attendance_config.checkpoints || []).length > 1"
                                            type="button"
                                            @click="studioForm.attendance_config.checkpoints.splice(idx, 1)"
                                            class="text-rose-600 p-1"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                    <label class="block space-y-1">
                                        <span class="text-[11px] text-[#64748B] font-semibold">Metode</span>
                                        <select v-model="cp.method" class="w-full px-3 py-1.5 rounded-[7px] border border-[#DCE3DF] bg-white">
                                            <option>Geotag · radius 150 m</option>
                                            <option>QR (scan peserta atau panitia)</option>
                                            <option>QR + Geotag</option>
                                            <option>Manual beralasan</option>
                                        </select>
                                    </label>
                                    <div class="grid sm:grid-cols-2 gap-2">
                                        <label class="block space-y-1">
                                            <span class="text-[11px] text-[#64748B] font-semibold">Jendela aktif</span>
                                            <input v-model="cp.window" class="w-full px-3 py-1.5 rounded-[7px] border border-[#DCE3DF] bg-white">
                                        </label>
                                        <label class="block space-y-1">
                                            <span class="text-[11px] text-[#64748B] font-semibold">Zona kegiatan</span>
                                            <input v-model="cp.zone" class="w-full px-3 py-1.5 rounded-[7px] border border-[#DCE3DF] bg-white">
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Aturan validasi -->
                            <div class="space-y-3">
                                <h3 class="text-sm font-extrabold text-[#192D28]">Aturan validasi</h3>
                                <label class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white cursor-pointer text-xs">
                                    <div>
                                        <div class="font-bold text-[#192D28]">Waktu &amp; zona</div>
                                        <div class="text-[11px] text-[#64748B]">Validasi server berdasarkan zona dan jendela program.</div>
                                    </div>
                                    <input type="checkbox" v-model="studioForm.attendance_config.geo_enabled" class="mt-1 accent-[#17644E]">
                                </label>
                                <label class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white cursor-pointer text-xs">
                                    <div>
                                        <div class="font-bold text-[#192D28]">QR aman</div>
                                        <div class="text-[11px] text-[#64748B]">Kode sekali pakai/bermasa aktif, cegah duplikasi.</div>
                                    </div>
                                    <input type="checkbox" v-model="studioForm.attendance_config.qr_enabled" class="mt-1 accent-[#17644E]">
                                </label>
                                <label class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white cursor-pointer text-xs">
                                    <div>
                                        <div class="font-bold text-[#192D28]">Manual</div>
                                        <div class="text-[11px] text-[#64748B]">Wajib alasan, petugas dan audit log.</div>
                                    </div>
                                    <input type="checkbox" v-model="studioForm.attendance_config.manual_enabled" class="mt-1 accent-[#17644E]">
                                </label>
                                <label class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border border-[#DCE3DF] bg-white cursor-pointer text-xs">
                                    <div>
                                        <div class="font-bold text-[#192D28]">Privasi lokasi</div>
                                        <div class="text-[11px] text-[#64748B]">GPS hanya saat check-in, bukan pelacakan kontinu.</div>
                                    </div>
                                    <input type="checkbox" v-model="studioForm.attendance_config.privacy_checkin_only" class="mt-1 accent-[#17644E]">
                                </label>
                                <button type="button" @click="saveStudioConfig" class="w-full py-2.5 rounded-[8px] bg-[#17644E] hover:bg-[#114D3B] text-white text-xs font-semibold transition">
                                    Simpan &amp; preview
                                </button>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <h3 class="text-sm font-bold uppercase">{{ studioTab }}</h3>
                        <p class="text-xs text-[#64748B]">Pengaturan modul <strong>{{ studioTab }}</strong> untuk program {{ activeProgram.title }}. Klik Simpan Konfigurasi di atas untuk menyimpan ke database.</p>
                        <div v-if="studioTab === 'gamification'" class="grid sm:grid-cols-2 gap-3 text-xs">
                            <label class="p-3 rounded-[8px] border border-[#DCE3DF] space-y-1"><span>XP Penyelesaian</span><input type="number" v-model.number="studioForm.gamification_config.xp_completion" class="w-full px-2 py-1 border rounded"></label>
                            <label class="p-3 rounded-[8px] border border-[#DCE3DF] space-y-1"><span>Nama Badge Program</span><input v-model="studioForm.gamification_config.badge_name" class="w-full px-2 py-1 border rounded"></label>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <!-- 3. PEOPLE / SELEKSI & REVIEW KANDIDAT -->
        <template v-if="activeMenu === 'people'">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Seleksi &amp; Database Peserta</div>
                    <h1 class="text-xl font-extrabold text-[#192D28]">Review Kandidat</h1>
                    <p class="text-xs text-[#64748B]">Satu daftar peserta; tahap, status, dan keputusan terlihat jelas.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="runBulk('approve')" :disabled="!selectedIds.length" class="px-3 py-1.5 rounded-[7px] bg-[#17644E] disabled:opacity-40 text-white text-xs font-semibold">
                        Terima Terpilih ({{ selectedIds.length }})
                    </button>
                    <button type="button" @click="runBulk('reject')" :disabled="!selectedIds.length" class="px-3 py-1.5 rounded-[7px] border border-rose-200 disabled:opacity-40 text-rose-700 text-xs font-semibold">
                        Tolak ({{ selectedIds.length }})
                    </button>
                </div>
            </div>

            <!-- Summary Pills -->
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="px-3 py-1.5 rounded-[8px] bg-[#FFFBEB] border border-[#FDE68A] text-[#92400E] font-bold">{{ reviewCounts.pending }} perlu review</span>
                <span class="px-3 py-1.5 rounded-[8px] bg-[#E8F0EC] border border-[#C5DDD4] text-[#17644E] font-bold">{{ reviewCounts.approved }} diterima</span>
                <span class="px-3 py-1.5 rounded-[8px] bg-slate-100 border border-slate-200 text-slate-700 font-bold">{{ reviewCounts.rejected }} ditolak / tunggu</span>
            </div>

            <div class="bg-white border border-[#DCE3DF] rounded-[10px] overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F8FAF9] text-[#64748B] uppercase text-[10.5px] border-b border-[#DCE3DF]">
                        <tr><th class="px-3 py-2.5 w-8"></th><th class="px-4 py-2.5">Nama</th><th class="px-4 py-2.5">Tahap aktif</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Reviewer</th><th class="px-4 py-2.5">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F0]">
                        <tr v-for="a in filteredApplications" :key="a.id" class="hover:bg-[#FAFDFB]">
                            <td class="px-3 py-2.5"><input type="checkbox" :checked="selectedIds.includes(a.id)" @change="toggleSelect(a.id)"></td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-[#192D28]">{{ a.full_name }}</div>
                                <div class="text-[11px] text-[#64748B]">{{ a.email }} · {{ a.region }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-[#153C34]">{{ a.program }}</td>
                            <td class="px-4 py-2.5">
                                <span
                                    class="px-2 py-0.5 rounded font-bold text-[10.5px]"
                                    :class="a.status === 'approved' ? 'bg-[#E8F0EC] text-[#17644E]' : a.status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-[#FFFBEB] text-[#92400E]'"
                                >
                                    {{ a.status === 'approved' ? 'Diterima' : a.status === 'rejected' ? 'Ditolak' : 'Perlu review' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-[#64748B]">Tim program</td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="runSingleAction(a.id, 'approve')" class="px-2.5 py-1 rounded bg-[#17644E] hover:bg-[#114D3B] text-white text-[11px] font-semibold">Terima</button>
                                    <button type="button" @click="runSingleAction(a.id, 'reject')" class="px-2.5 py-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold">Tolak</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!filteredApplications.length"><td colspan="6" class="px-4 py-6 text-center text-[#64748B]">Belum ada pengajuan kandidat masuk.</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-5 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-[#192D28]">Moderasi Ruang</h2>
                    <p class="text-xs text-[#64748B]">Jaga forum, chat dan karya tetap aman.</p>
                </div>
                <div class="grid lg:grid-cols-2 gap-4 text-xs">
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Laporan konten ({{ reports.length }})</div><div class="text-[11px] text-[#64748B]">Review spam, pelecehan dan karya tak sesuai</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Laporan pengguna</div><div class="text-[11px] text-[#64748B]">Blokir, pembatasan, dan proses banding</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Privasi &amp; anak</div><div class="text-[11px] text-[#64748B]">Pengaturan umur, visibilitas dan komunikasi</div></div>
                    </div>
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Audit</div><div class="text-[11px] text-[#64748B]">Keputusan dan alasan dicatat di Audit Trail</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Kanal privat</div><div class="text-[11px] text-[#64748B]">Aspirasi sensitif hanya untuk tim berwenang</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold text-[#192D28]">Pencapaian</div><div class="text-[11px] text-[#64748B]">XP hanya dari kontribusi bermakna, bukan spam</div></div>
                    </div>
                </div>
                <div v-if="reports.length" class="divide-y divide-[#EEF2F0] pt-2 border-t border-[#EEF2F0]">
                    <div v-for="r in reports" :key="r.id" class="py-2.5 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold">{{ r.reason }} · <span class="text-[#64748B]">{{ r.target_type }}</span></div>
                            <div class="text-[11px] text-[#64748B]">{{ r.details || 'Tidak ada catatan tambahan' }}</div>
                        </div>
                        <button
                            v-if="r.status !== 'resolved'"
                            type="button"
                            @click="router.patch(`/admin/reports/${r.id}/resolve`, {}, { preserveScroll: true })"
                            class="px-2.5 py-1 rounded bg-[#17644E] text-white text-[11px] font-semibold"
                        >
                            Selesaikan
                        </button>
                        <span v-else class="px-2 py-0.5 rounded bg-[#E8F0EC] text-[#17644E] text-[10.5px] font-bold">Selesai</span>
                    </div>
                </div>
                <div v-else class="text-xs text-[#64748B]">Tidak ada laporan moderasi aktif saat ini.</div>
            </div>
        </template>

        <!-- 4. EXPERIENCE (CHALLENGE BUILDER, KOLABORASI, REWARD MANAGER, SIAGA STUDIO) -->
        <template v-if="activeMenu === 'experience'">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Experience / Ekosistem Aksi</div>
                    <h1 class="text-xl font-extrabold text-[#192D28]">Challenge, Kolaborasi, Rewards &amp; Siaga</h1>
                </div>
                <div class="flex flex-wrap gap-1.5 bg-white border border-[#DCE3DF] p-1 rounded-[8px] text-xs">
                    <button v-for="t in [
                        { id: 'challenge', label: 'Challenge Builder' },
                        { id: 'kolaborasi', label: 'Kolaborasi' },
                        { id: 'rewards', label: 'Reward Manager' },
                        { id: 'siaga', label: 'Siaga Mission Studio' },
                    ]" :key="t.id" type="button" @click="experienceTab = t.id" class="px-3 py-1.5 rounded-[6px] font-semibold" :class="experienceTab === t.id ? 'bg-[#153C34] text-white' : 'text-[#475569]'">
                        {{ t.label }}
                    </button>
                </div>
            </div>

            <div v-if="experienceTab === 'challenge'" class="bg-white border border-[#DCE3DF] rounded-[10px] p-5 space-y-4">
                <div><h2 class="text-base font-extrabold text-[#192D28]">Challenge Builder</h2><p class="text-xs text-[#64748B]">Satu mesin untuk Quest, Quiz, Competition dan Innovation.</p></div>
                <div class="grid lg:grid-cols-2 gap-5 text-xs">
                    <div class="space-y-3">
                        <label class="block space-y-1"><span class="font-semibold">Jenis</span><input v-model="challengeForm.type" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Peserta</span><input v-model="challengeForm.participants" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Form &amp; penerimaan</span><input v-model="challengeForm.form_mode" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Jadwal / kuota</span><input v-model="challengeForm.schedule_quota" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <button type="button" @click="openStudioTab('registration')" class="w-full py-2.5 rounded-[8px] bg-[#153C34] text-white font-semibold">Atur tahapan kompetisi</button>
                        <button type="button" @click="experienceTab = 'rewards'" class="w-full py-2 rounded-[8px] border border-[#DCE3DF] font-semibold">Konfigurasi hadiah</button>
                    </div>
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Quest &amp; Quiz</div><div class="text-[11px] text-[#64748B]">Bukti tindakan atau soal otomatis</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Kompetisi karya</div><div class="text-[11px] text-[#64748B]">Submission, juri, rubrik dan final</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Publikasi produk</div><div class="text-[11px] text-[#64748B]">Karya masuk portfolio; izin publikasi</div></div>
                        <button type="button" @click="activeMenu = 'people'" class="w-full py-2.5 rounded-[8px] bg-[#17644E] text-white font-semibold">Review submission</button>
                    </div>
                </div>
            </div>

            <div v-else-if="experienceTab === 'kolaborasi'" class="bg-white border border-[#DCE3DF] rounded-[10px] p-5 space-y-4">
                <div><h2 class="text-base font-extrabold text-[#192D28]">Review proyek &amp; kolaborator</h2><p class="text-xs text-[#64748B]">Kelola permohonan dukungan dan status official tanpa memindah data.</p></div>
                <div class="grid lg:grid-cols-2 gap-5 text-xs">
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Smart Green Garden</div><div class="text-[11px] text-[#64748B]">Permohonan mentorship &amp; resources · pending</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Resilience Collective</div><div class="text-[11px] text-[#64748B]">Official YOTA Collaborator · aktif</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Community Project</div><div class="text-[11px] text-[#64748B]">Proyek mandiri tetap dapat berjalan</div></div>
                        <button type="button" @click="activeMenu = 'people'" class="w-full py-2.5 rounded-[8px] bg-[#153C34] text-white font-semibold">Review permohonan</button>
                    </div>
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Status official</div><div class="text-[11px] text-[#64748B]">Terpisah dari progres proyek</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Kriteria eskalasi OS</div><div class="text-[11px] text-[#64748B]">Anggaran, struktur, risiko, KPI formal</div></div>
                        <button type="button" @click="openStudioTab('integration')" class="w-full py-2.5 rounded-[8px] bg-[#17644E] text-white font-semibold">Kelola Integrasi OS &amp; Mentor</button>
                    </div>
                </div>
            </div>

            <div v-else-if="experienceTab === 'rewards'" class="bg-white border border-[#DCE3DF] rounded-[10px] p-5 space-y-4">
                <div><h2 class="text-base font-extrabold text-[#192D28]">Reward Manager</h2><p class="text-xs text-[#64748B]">Konfigurasi hadiah dan alokasi dengan persetujuan anggaran.</p></div>
                <div class="grid lg:grid-cols-2 gap-5 text-xs">
                    <div class="space-y-3">
                        <label class="block space-y-1"><span class="font-semibold">XP / poin</span><input v-model="rewardForm.xp_points" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Hadiah uang</span><input v-model="rewardForm.cash_prize" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Produk / voucher</span><input v-model="rewardForm.voucher" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <label class="block space-y-1"><span class="font-semibold">Jumlah pemenang &amp; stok</span><input v-model="rewardForm.winners_stock" class="w-full px-3 py-2 rounded-[8px] border border-[#DCE3DF]"></label>
                        <button type="button" @click="activeMenu = 'system'" class="w-full py-2.5 rounded-[8px] bg-[#153C34] text-white font-semibold">Kontrol &amp; Audit Hadiah</button>
                    </div>
                    <div class="space-y-2.5">
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Saldo hadiah</div><div class="text-[11px] text-[#64748B]">Catatan hadiah disetujui, bukan e-wallet mandiri</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Payout resmi</div><div class="text-[11px] text-[#64748B]">Provider berizin, verifikasi dan audit</div></div>
                        <div class="p-3.5 rounded-[10px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Kontrol</div><div class="text-[11px] text-[#64748B]">Cegah hadiah ganda; reversal dan laporan</div></div>
                    </div>
                </div>
            </div>

            <div v-else class="grid lg:grid-cols-2 gap-4">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3 text-xs">
                    <h2 class="text-sm font-bold">Editor Misi Harian ({{ missions.length }})</h2>
                    <form @submit.prevent="missionForm.post('/admin/studio/missions', { onSuccess: () => missionForm.reset('title') })" class="space-y-2.5 pb-3 border-b border-[#EEF2F0]">
                        <input v-model="missionForm.title" required placeholder="Judul misi baru..." class="w-full px-3 py-2 rounded border border-[#DCE3DF]">
                        <div class="grid grid-cols-2 gap-2">
                            <select v-model="missionForm.category" class="px-3 py-2 rounded border border-[#DCE3DF]"><option value="siaga">Siaga</option><option value="beranda">Beranda</option><option value="jelajah">Jelajah</option><option value="komunitas">Komunitas</option></select>
                            <input v-model.number="missionForm.xp_reward" type="number" class="px-3 py-2 rounded border border-[#DCE3DF]">
                        </div>
                        <button type="submit" class="px-3.5 py-2 rounded-[7px] bg-[#17644E] text-white font-semibold">Tambah &amp; Jadwalkan Misi</button>
                    </form>
                    <div class="divide-y divide-[#EEF2F0]">
                        <div v-for="m in missions" :key="m.id" class="py-2.5 flex items-center justify-between gap-2">
                            <div><div class="font-bold">{{ m.title }}</div><div class="text-[11px] text-[#64748B]">{{ m.category }} · +{{ m.xp_reward }} XP</div></div>
                            <button type="button" @click="router.patch(`/admin/studio/missions/${m.id}/toggle`)" class="px-2.5 py-1 rounded border text-[11px] font-semibold">
                                {{ m.is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </div>
                    </div>
                </div>
                <div class="space-y-3 text-xs">
                    <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2">
                        <h2 class="text-sm font-bold">Aturan pengalaman Siaga</h2>
                        <ul class="list-disc pl-4 space-y-1 text-[#475569]">
                            <li>Menu wajib untuk semua akun; check-in harian tetap muncul.</li>
                            <li>Boleh selesai, belum, atau perlu bantuan.</li>
                            <li>Data pribadi rumah &amp; keluarga tidak ditampilkan ke admin.</li>
                            <li>Review materi oleh tim kompeten sebelum publikasi.</li>
                        </ul>
                    </div>
                    <a href="/siaga" class="block text-center py-2.5 rounded-[8px] bg-[#153C34] text-white font-semibold">Lihat Siaga sebagai Sobat →</a>
                </div>
            </div>
        </template>

        <!-- 5. CONTENT (BANNER & PROMOSI + LIVE PREVIEW) -->
        <template v-if="activeMenu === 'content'">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Content / Kampanye Promosi</div>
                <h1 class="text-xl font-extrabold text-[#192D28]">Banner &amp; Pengumuman</h1>
            </div>
            <div class="grid lg:grid-cols-2 gap-4">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                    <h2 class="text-sm font-bold">Kampanye promosi ({{ banners.length }})</h2>
                    <div class="divide-y divide-[#EEF2F0]">
                        <div v-for="b in banners" :key="b.id" class="py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div><div class="font-bold">{{ b.title }}</div><div class="text-[11px] text-[#64748B]">{{ b.badge }} · {{ b.cta_url }}</div></div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="router.patch(`/admin/studio/banners/${b.id}/toggle`)" class="px-2.5 py-1 rounded border text-[11px] font-semibold">{{ b.is_active ? 'Aktif' : 'Nonaktif' }}</button>
                                <button type="button" @click="router.delete(`/admin/studio/banners/${b.id}`)" class="p-1 text-rose-600"><Trash2 class="w-4 h-4" /></button>
                            </div>
                        </div>
                    </div>
                </div>
                <form @submit.prevent="bannerForm.post('/admin/studio/banners', { onSuccess: () => bannerForm.reset('title', 'subtitle') })" class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3 text-xs">
                    <h2 class="text-sm font-bold">Editor banner</h2>
                    <input v-model="bannerForm.title" required placeholder="Judul banner..." class="w-full px-3 py-2 rounded border border-[#DCE3DF]">
                    <textarea v-model="bannerForm.subtitle" rows="2" placeholder="Deskripsi singkat..." class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="bannerForm.badge" placeholder="Label promosi (mis. Seminar YOTA)" class="px-3 py-2 rounded border border-[#DCE3DF]">
                        <input v-model="bannerForm.cta_label" required placeholder="Label CTA" class="px-3 py-2 rounded border border-[#DCE3DF]">
                    </div>
                    <input v-model="bannerForm.cta_url" required placeholder="URL tujuan (mis. /kegiatan)" class="w-full px-3 py-2 rounded border border-[#DCE3DF]">
                    <button type="submit" class="px-3.5 py-2 rounded-[7px] bg-[#17644E] text-white font-semibold">Simpan Banner</button>
                    <div class="rounded-[10px] bg-[#153C34] text-white p-4 space-y-2 mt-2">
                        <span class="px-2 py-0.5 rounded bg-white/15 text-[#E7D3A8] text-[10px] font-bold">{{ bannerForm.badge || 'PROMOSI' }}</span>
                        <div class="text-sm font-extrabold">{{ bannerForm.title || 'Pratinjau Judul Banner' }}</div>
                        <div class="text-[11px] text-[#D8E0DD]">{{ bannerForm.subtitle || 'Deskripsi singkat banner akan tampil di sini.' }}</div>
                        <span class="inline-block px-3 py-1 rounded bg-[#17644E] text-white text-[11px] font-semibold">{{ bannerForm.cta_label || 'Lihat Detail' }}</span>
                    </div>
                </form>
            </div>
        </template>

        <!-- 6. ANALYTICS (DISCOVERY ANALYTICS) -->
        <template v-if="activeMenu === 'analytics'">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Analytics / Laporan</div>
                <h1 class="text-xl font-extrabold text-[#192D28]">Discovery analytics</h1>
                <p class="text-xs text-[#64748B]">Analitik agregat untuk minat dan rekomendasi, bukan psikotes.</p>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4"><div class="text-xs text-[#64748B]">Total Pengguna</div><div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.participants ?? 0 }}</div></div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4"><div class="text-xs text-[#64748B]">Total Registrasi</div><div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.registrations ?? 0 }}</div></div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4"><div class="text-xs text-[#64748B]">Komunitas</div><div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.communities ?? 0 }}</div></div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4"><div class="text-xs text-[#64748B]">Program Aktif</div><div class="text-2xl font-extrabold text-[#153C34] mt-1">{{ stats.active_programs ?? 0 }}</div></div>
            </div>
            <div class="grid lg:grid-cols-2 gap-4 text-xs">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2.5">
                    <div class="p-3 rounded-[8px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Minat pengguna</div><div class="text-[11px] text-[#64748B]">Lingkungan · teknologi · edukasi</div></div>
                    <div class="p-3 rounded-[8px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Preferensi kolaborasi</div><div class="text-[11px] text-[#64748B]">Rekomendasi aktivitas secara opsional</div></div>
                    <div class="p-3 rounded-[8px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Tingkat penyelesaian</div><div class="text-[11px] text-[#64748B]">Onboarding, kegiatan pertama, retensi</div></div>
                    <div class="rounded-[8px] bg-[#FFFBEB] border border-[#FDE68A] px-3 py-2 text-[11px] text-[#92400E]">
                        Jawaban tidak menjadi dasar otomatis menolak volunteer; minimalkan data dan izinkan opt-out.
                    </div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2.5">
                    <div class="p-3 rounded-[8px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Persetujuan</div><div class="text-[11px] text-[#64748B]">Kumpulkan sesuai tujuan yang diinformasikan</div></div>
                    <div class="p-3 rounded-[8px] border border-[#DCE3DF] bg-[#FAFDFB]"><div class="font-bold">Akses</div><div class="text-[11px] text-[#64748B]">Data agregat bagi admin yang berwenang</div></div>
                </div>
            </div>
        </template>

        <!-- 7. ACCESS CONTROL (KHUSUS SUPER ADMIN) -->
        <template v-if="activeMenu === 'access'">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Access Control / Otorisasi Super Admin</div>
                <h1 class="text-xl font-extrabold text-[#192D28]">Admin, Role &amp; Permission</h1>
                <p class="text-xs text-[#64748B]">Tentukan role dan modul yang boleh diakses setiap Admin. Perubahan langsung berlaku di backend.</p>
            </div>
            <div class="bg-white border border-[#DCE3DF] rounded-[10px] overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F8FAF9] text-[#64748B] uppercase text-[10.5px] border-b border-[#DCE3DF]">
                        <tr><th class="px-4 py-2.5">Pengguna</th><th class="px-4 py-2.5">Role</th><th class="px-4 py-2.5">Izin Modul Admin</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2F0]">
                        <tr v-for="u in hubUsers" :key="u.id">
                            <td class="px-4 py-2.5">
                                <div class="font-bold">{{ u.full_name }}</div>
                                <div class="text-[11px] text-[#64748B]">{{ u.email }} · {{ u.region }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <select :value="u.role" @change="updateUserRole(u, $event.target.value)" class="px-2.5 py-1 rounded border border-[#DCE3DF] text-xs font-semibold">
                                    <option value="member">User (Member)</option>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                            </td>
                            <td class="px-4 py-2.5">
                                <span v-if="u.role === 'super_admin'" class="px-2 py-0.5 rounded bg-[#F7F3EA] text-[#8A6732] font-bold text-[10.5px]">Seluruh 8 Modul (Global)</span>
                                <span v-else-if="u.role === 'member'" class="text-[11px] text-[#64748B]">Akses peserta biasa</span>
                                <div v-else class="flex flex-wrap gap-1.5">
                                    <label
                                        v-for="perm in ['overview', 'programs', 'people', 'experience', 'content', 'analytics']"
                                        :key="perm"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded border border-[#DCE3DF] bg-[#FAFDFB] text-[10.5px] cursor-pointer"
                                    >
                                        <input type="checkbox" :checked="(u.admin_permissions || []).includes(perm)" @change="toggleUserPermission(u, perm)" class="accent-[#17644E]">
                                        <span>{{ perm }}</span>
                                    </label>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- 8. INTEGRATIONS (SIYOTA INTEGRATION CENTER) -->
        <template v-if="activeMenu === 'integrations'">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Integration Engine / Super Admin</div>
                    <h1 class="text-xl font-extrabold text-[#192D28]">SIYOTA Integration Center</h1>
                    <p class="text-xs text-[#64748B]">Single Identity, Connected Data, Multiple Workspaces — monitoring sinkronisasi lintas platform.</p>
                </div>
                <button type="button" @click="router.post('/admin/integrations/reconcile', {}, { preserveScroll: true })" class="px-3.5 py-2 rounded-[8px] bg-[#17644E] text-white text-xs font-semibold">
                    Jalankan Rekonsiliasi Manual
                </button>
            </div>

            <div class="grid md:grid-cols-3 gap-3.5">
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2">
                    <div class="flex items-center justify-between"><strong class="text-sm">YOTA OS</strong><span class="px-2 py-0.5 rounded bg-[#E8F0EC] text-[#17644E] text-[10.5px] font-bold">Connected</span></div>
                    <div class="text-[11px] font-mono text-[#64748B]">os.siyota.or.id</div>
                    <div class="text-xs">Synced records: <strong>{{ ecosystemStats.os_synced }}</strong> · Mode: Automatic</div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2">
                    <div class="flex items-center justify-between"><strong class="text-sm">YOTA EDU</strong><span class="px-2 py-0.5 rounded bg-[#E8F0EC] text-[#17644E] text-[10.5px] font-bold">Connected</span></div>
                    <div class="text-[11px] font-mono text-[#64748B]">edu.siyota.or.id</div>
                    <div class="text-xs">Synced records: <strong>{{ ecosystemStats.edu_synced }}</strong> · Mode: Automatic</div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-2">
                    <div class="flex items-center justify-between"><strong class="text-sm">SIYOTA ID</strong><span class="px-2 py-0.5 rounded bg-[#E8F0EC] text-[#17644E] text-[10.5px] font-bold">Connected</span></div>
                    <div class="text-[11px] font-mono text-[#64748B]">id.siyota.or.id</div>
                    <div class="text-xs">Synced profiles: <strong>{{ ecosystemStats.id_synced }}</strong> · Pending: <strong>{{ ecosystemStats.pending_events }}</strong> · Failed: <strong>{{ ecosystemStats.failed_events }}</strong></div>
                </div>
            </div>

            <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                <h2 class="text-sm font-bold">Pemisahan Data Internal &amp; Eksternal (YOTA OS → HUB)</h2>
                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-[8px] bg-[#F4F8F6] border border-[#C5DDD4]">
                        <strong class="text-[#17644E]">Tersinkron ke HUB (Diizinkan):</strong>
                        <p class="text-[#475569] mt-1">Nama proyek pengguna, penugasan pribadi, status penyelesaian tugas, jam kontribusi terverifikasi, riwayat kehadiran pribadi.</p>
                    </div>
                    <div class="p-3 rounded-[8px] bg-rose-50/70 border border-rose-200">
                        <strong class="text-rose-800">Diblokir (Khusus Internal OS):</strong>
                        <p class="text-rose-700 mt-1">Catatan rahasia pengelola, evaluasi internal staf, keuangan operasional, percakapan internal tim, dokumen rahasia organisasi.</p>
                    </div>
                </div>
            </div>
        </template>

        <!-- 9. SYSTEM SETTINGS (GLOBAL FEATURE CONTROL & AUDIT) -->
        <template v-if="activeMenu === 'system'">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">System / Global Configuration</div>
                    <h1 class="text-xl font-extrabold text-[#192D28]">Global Feature Control</h1>
                </div>
                <span class="px-2.5 py-1 rounded-[6px] bg-[#E8F0EC] text-[#17644E] text-xs font-bold">{{ activeFeatureCount }} / {{ featureToggles.length }} aktif</span>
            </div>
            <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#192D28]">Kelola Ekosistem</h2>
                    <span class="text-[11px] text-[#64748B]">Akses cepat seluruh modul Admin &amp; Super Admin</span>
                </div>
                <div class="grid sm:grid-cols-2 gap-2.5">
                    <button type="button" @click="openStudioTab('registration')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Ticket class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Kegiatan &amp; pendaftaran</div><div class="text-[11px] text-[#64748B]">Form, event, tiket, seleksi</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="openStudioTab('attendance')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><MapPin class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Presensi &amp; check-in</div><div class="text-[11px] text-[#64748B]">Geotag, QR, konfigurasi checkpoint</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="openStudioTab('reports')" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Award class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Credential Studio</div><div class="text-[11px] text-[#64748B]">Template PDF, gambar, piagam</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'challenge'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Trophy class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Challenge &amp; lomba</div><div class="text-[11px] text-[#64748B]">Quest, kompetisi, kuis, juri</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'kolaborasi'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Handshake class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Project &amp; kolaborasi</div><div class="text-[11px] text-[#64748B]">Official, mentor, YOTA OS &amp; EDU</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'rewards'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Gift class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Reward Manager</div><div class="text-[11px] text-[#64748B]">Poin, hadiah dan merchandise</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'content'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><Megaphone class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Banner &amp; promosi</div><div class="text-[11px] text-[#64748B]">Iklan kegiatan, seminar, sponsor</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = workspacePreview === 'super_admin' ? 'experience' : 'programs'; experienceTab = 'siaga'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><ShieldCheck class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Siaga Mission Studio</div><div class="text-[11px] text-[#64748B]">Misi kesiapsiagaan harian, review materi</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'people'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><ClipboardCheck class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Seleksi peserta &amp; Moderasi</div><div class="text-[11px] text-[#64748B]">Review aplikasi &amp; keamanan sosial</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                    <button type="button" @click="activeMenu = 'analytics'" class="p-3.5 rounded-[9px] border border-[#DCE3DF] hover:border-[#17644E] bg-white flex items-center justify-between gap-3 text-left transition">
                        <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-[8px] bg-[#E8F0EC] text-[#17644E] grid place-items-center shrink-0"><BarChart3 class="w-4 h-4" /></span><div><div class="text-xs font-bold text-[#192D28]">Analitik onboarding</div><div class="text-[11px] text-[#64748B]">Minat &amp; rekomendasi agregat</div></div></div>
                        <ChevronRight class="w-4 h-4 text-[#64748B] shrink-0" />
                    </button>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <div v-for="f in featureToggles" :key="f.key" class="bg-white border border-[#DCE3DF] rounded-[9px] p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold text-[#192D28]">{{ f.name }}</div>
                            <div class="text-[11px] text-[#64748B]">{{ f.description }}</div>
                        </div>
                        <button
                            type="button"
                            @click="router.patch(`/admin/features/${f.key}/toggle`, {}, { preserveScroll: true })"
                            class="w-10 h-5 rounded-full transition relative shrink-0"
                            :class="f.is_enabled ? 'bg-[#17644E]' : 'bg-slate-300'"
                        >
                            <span class="block w-4 h-4 rounded-full bg-white transition-transform" :class="f.is_enabled ? 'translate-x-5' : 'translate-x-0.5'" />
                        </button>
                    </div>
                </div>
                <div class="bg-white border border-[#DCE3DF] rounded-[10px] p-4 space-y-3 h-fit">
                    <h2 class="text-sm font-bold">Audit Trail Global</h2>
                    <div class="divide-y divide-[#EEF2F0]">
                        <div v-for="log in auditLogs" :key="log.id" class="py-2">
                            <div class="text-xs font-semibold">{{ log.action }}</div>
                            <div class="text-[11px] text-[#64748B]">{{ log.actor_name }} · {{ log.workspace_role }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Buat Program Baru -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-[#0F2C26]/55 grid place-items-center p-4">
            <form @submit.prevent="submitNewProgram" class="bg-white border border-[#DCE3DF] rounded-[12px] w-full max-w-md p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between pb-2 border-b border-[#DCE3DF]">
                    <h2 class="text-sm font-bold">Buat Program Baru</h2>
                    <button type="button" @click="showCreateModal = false" class="p-1"><X class="w-4 h-4" /></button>
                </div>
                <label class="block space-y-1"><span>Judul Program</span><input v-model="newProgramForm.title" required class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="block space-y-1"><span>Kategori</span><select v-model="newProgramForm.category" class="w-full px-3 py-2 rounded border border-[#DCE3DF]"><option>Volunteer</option><option>Seminar</option><option>Lomba</option><option>Belajar</option><option>Challenge</option><option>Kolaborasi</option></select></label>
                    <label class="block space-y-1"><span>Kuota</span><input v-model.number="newProgramForm.capacity" type="number" class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></label>
                </div>
                <label class="block space-y-1"><span>Divisi</span><input v-model="newProgramForm.division" class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></label>
                <label class="block space-y-1"><span>Lokasi</span><input v-model="newProgramForm.location_name" class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></label>
                <label class="block space-y-1"><span>Deskripsi</span><textarea v-model="newProgramForm.description" rows="2" class="w-full px-3 py-2 rounded border border-[#DCE3DF]"></textarea></label>
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#17644E] text-white font-semibold">Simpan Program</button>
            </form>
        </div>
    </AdminLayout>
</template>
