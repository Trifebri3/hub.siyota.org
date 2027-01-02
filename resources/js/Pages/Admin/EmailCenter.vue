<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { BellRing, CheckCircle2, Mail, Send, Settings2, Users, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    settings: { type: Object, required: true },
    campaigns: { type: Array, default: () => [] },
    logs: { type: Array, default: () => [] },
    stats: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    regions: { type: Array, default: () => [] },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const activeTab = ref('compose');

const settingsForm = useForm({
    auto_notify_events: Boolean(props.settings.auto_notify_events),
    auto_notify_programs: Boolean(props.settings.auto_notify_programs),
    auto_notify_classes: Boolean(props.settings.auto_notify_classes),
    auto_notify_challenges: Boolean(props.settings.auto_notify_challenges),
    sender_name: props.settings.sender_name || 'YOTA HUB',
    reply_to_email: props.settings.reply_to_email || '',
});

const broadcastForm = useForm({
    subject: '',
    badge_label: 'Info YOTA HUB',
    body: '',
    target_audience: 'all_users',
    role: '',
    region: '',
    custom_emails: '',
    cta_label: 'Buka YOTA HUB',
    cta_url: 'https://hub.siyota.or.id/kegiatan',
});

const testEmail = ref('');

const saveSettings = () => {
    settingsForm.patch('/admin/email-center/settings', { preserveScroll: true });
};

const sendBroadcast = () => {
    broadcastForm.post('/admin/email-center/send', {
        preserveScroll: true,
        onSuccess: () => {
            broadcastForm.reset('subject', 'body', 'custom_emails');
        },
    });
};

const sendTest = () => {
    useForm({
        test_email: testEmail.value,
        subject: broadcastForm.subject,
        badge_label: broadcastForm.badge_label,
        body: broadcastForm.body,
        cta_label: broadcastForm.cta_label,
        cta_url: broadcastForm.cta_url,
    }).post('/admin/email-center/test', { preserveScroll: true });
};

const statusBadge = (status) => {
    if (status === 'sent') return 'bg-emerald-100 text-emerald-800';
    if (status === 'partial_failed') return 'bg-amber-100 text-amber-800';
    if (status === 'failed') return 'bg-rose-100 text-rose-800';
    return 'bg-slate-100 text-slate-700';
};
</script>

<template>
    <Head title="Email Center — Admin YOTA HUB" />
    <AdminLayout activePage="email-center" breadcrumb="Email Center">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-[#163A35]">Email Center &amp; Notifikasi Otomatis</h1>
                    <p class="text-sm text-[#4F6860] mt-1">
                        Kelola broadcast pengumuman dan notifikasi otomatis ke email pengguna setiap ada event, program, kelas, atau challenge baru.
                    </p>
                </div>
                <div class="px-3 py-1.5 rounded-lg bg-white border border-[#D4E0DC] text-xs font-medium text-[#163A35]">
                    Mailer: <span class="font-bold uppercase">{{ stats.mailer }}</span> • From: <span class="font-mono">{{ stats.from_address }}</span>
                </div>
            </div>

            <div v-if="flashSuccess" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center gap-2">
                <CheckCircle2 class="w-4 h-4 shrink-0" />
                <span>{{ flashSuccess }}</span>
            </div>
            <div v-if="flashError" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-2">
                <AlertTriangle class="w-4 h-4 shrink-0" />
                <span>{{ flashError }}</span>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-[#DCE5E2] p-4">
                    <div class="text-xs font-semibold text-[#5C746C] uppercase">Pengguna Aktif (Email)</div>
                    <div class="text-2xl font-bold text-[#163A35] mt-1 flex items-center gap-2">
                        <Users class="w-5 h-5 text-[#285747]" /> {{ stats.active_subscribers }}
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-[#DCE5E2] p-4">
                    <div class="text-xs font-semibold text-[#5C746C] uppercase">Total Email Terkirim</div>
                    <div class="text-2xl font-bold text-emerald-700 mt-1 flex items-center gap-2">
                        <Mail class="w-5 h-5" /> {{ stats.total_sent }}
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-[#DCE5E2] p-4">
                    <div class="text-xs font-semibold text-[#5C746C] uppercase">Total Campaign</div>
                    <div class="text-2xl font-bold text-[#163A35] mt-1 flex items-center gap-2">
                        <Send class="w-5 h-5 text-[#285747]" /> {{ stats.total_campaigns }}
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-[#DCE5E2] p-4">
                    <div class="text-xs font-semibold text-[#5C746C] uppercase">Gagal Kirim</div>
                    <div class="text-2xl font-bold text-rose-700 mt-1">{{ stats.total_failed }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2 border-b border-[#DCE5E2] pb-3">
                <button
                    @click="activeTab = 'compose'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition"
                    :class="activeTab === 'compose' ? 'bg-[#163A35] text-white' : 'bg-white text-[#355148] border border-[#DCE5E2]'"
                >
                    Kirim Broadcast
                </button>
                <button
                    @click="activeTab = 'settings'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition"
                    :class="activeTab === 'settings' ? 'bg-[#163A35] text-white' : 'bg-white text-[#355148] border border-[#DCE5E2]'"
                >
                    Notifikasi Otomatis
                </button>
                <button
                    @click="activeTab = 'history'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition"
                    :class="activeTab === 'history' ? 'bg-[#163A35] text-white' : 'bg-white text-[#355148] border border-[#DCE5E2]'"
                >
                    Riwayat &amp; Log ({{ campaigns.length }})
                </button>
            </div>

            <!-- Tab: Compose Broadcast -->
            <div v-if="activeTab === 'compose'" class="grid lg:grid-cols-3 gap-6">
                <form @submit.prevent="sendBroadcast" class="lg:col-span-2 bg-white rounded-xl border border-[#DCE5E2] p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#163A35] flex items-center gap-2">
                        <Send class="w-4 h-4" /> Buat Email Broadcast
                    </h2>

                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Subjek Email</label>
                            <input v-model="broadcastForm.subject" type="text" required placeholder="Contoh: Open Registration Kelas Konservasi YOTA EDU" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Badge Header</label>
                            <input v-model="broadcastForm.badge_label" type="text" placeholder="Info YOTA HUB" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Target Audiens</label>
                            <select v-model="broadcastForm.target_audience" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm">
                                <option value="all_users">Semua Pengguna Aktif</option>
                                <option value="role">Berdasarkan Role</option>
                                <option value="region">Berdasarkan Wilayah / Region</option>
                                <option value="custom_emails">Daftar Email Manual</option>
                            </select>
                        </div>

                        <div v-if="broadcastForm.target_audience === 'role'">
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Pilih Role</label>
                            <select v-model="broadcastForm.role" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm">
                                <option value="">-- Pilih Role --</option>
                                <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                            </select>
                        </div>

                        <div v-if="broadcastForm.target_audience === 'region'">
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Wilayah</label>
                            <input v-model="broadcastForm.region" type="text" list="region-list" placeholder="Contoh: Bandung" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                            <datalist id="region-list">
                                <option v-for="reg in regions" :key="reg" :value="reg" />
                            </datalist>
                        </div>
                    </div>

                    <div v-if="broadcastForm.target_audience === 'custom_emails'">
                        <label class="block text-xs font-semibold text-[#355148] mb-1">Daftar Email (pisahkan dengan koma atau baris baru)</label>
                        <textarea v-model="broadcastForm.custom_emails" rows="3" placeholder="user1@example.com, user2@example.com" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#355148] mb-1">Isi Pesan</label>
                        <textarea v-model="broadcastForm.body" rows="6" required placeholder="Tulis pengumuman event, program, atau kelas baru di sini..." class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm"></textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Teks Tombol CTA (Opsional)</label>
                            <input v-model="broadcastForm.cta_label" type="text" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">URL Tombol CTA (Opsional)</label>
                            <input v-model="broadcastForm.cta_url" type="url" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <button type="submit" :disabled="broadcastForm.processing" class="px-5 py-2.5 rounded-lg bg-[#163A35] text-white text-sm font-semibold hover:bg-[#1E4E47] disabled:opacity-50">
                            {{ broadcastForm.processing ? 'Mengirim...' : 'Kirim Broadcast Sekarang' }}
                        </button>
                    </div>
                </form>

                <!-- Test Email Box -->
                <div class="bg-white rounded-xl border border-[#DCE5E2] p-6 space-y-4 h-fit">
                    <h3 class="text-base font-bold text-[#163A35] flex items-center gap-2">
                        <BellRing class="w-4 h-4" /> Uji Coba SMTP / Test Email
                    </h3>
                    <p class="text-xs text-[#4F6860] leading-relaxed">
                        Kirim preview email ke alamat tertentu sebelum mengirim broadcast ke seluruh pengguna. Kosongkan jika ingin dikirim ke email akun Anda sendiri.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-[#355148] mb-1">Email Tujuan Test</label>
                        <input v-model="testEmail" type="email" placeholder="nama@email.com (opsional)" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                    </div>
                    <button type="button" @click="sendTest" class="w-full px-4 py-2 rounded-lg bg-[#B8DB76] text-[#102C22] text-sm font-bold hover:brightness-95">
                        Kirim Test Email
                    </button>
                </div>
            </div>

            <!-- Tab: Settings -->
            <form v-if="activeTab === 'settings'" @submit.prevent="saveSettings" class="bg-white rounded-xl border border-[#DCE5E2] p-6 max-w-2xl space-y-5">
                <h2 class="text-base font-bold text-[#163A35] flex items-center gap-2">
                    <Settings2 class="w-4 h-4" /> Pengaturan Notifikasi Email Otomatis
                </h2>

                <div class="space-y-3">
                    <label class="flex items-center justify-between p-3 rounded-lg border border-[#DCE5E2] cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold text-[#163A35]">Event Baru Dipublish</div>
                            <div class="text-xs text-[#5C746C]">Kirim email otomatis ke seluruh pengguna aktif saat event baru dipublish.</div>
                        </div>
                        <input v-model="settingsForm.auto_notify_events" type="checkbox" class="w-4 h-4 accent-[#163A35]" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg border border-[#DCE5E2] cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold text-[#163A35]">Program Baru Dipublish</div>
                            <div class="text-xs text-[#5C746C]">Kirim email otomatis saat program baru (RUMA, BioTag, DigiService, dll) dibuka.</div>
                        </div>
                        <input v-model="settingsForm.auto_notify_programs" type="checkbox" class="w-4 h-4 accent-[#163A35]" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg border border-[#DCE5E2] cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold text-[#163A35]">Kelas / Pelatihan Baru</div>
                            <div class="text-xs text-[#5C746C]">Kirim email otomatis saat ada kelas baru di HUB atau sinkronisasi kelas dari YOTA EDU.</div>
                        </div>
                        <input v-model="settingsForm.auto_notify_classes" type="checkbox" class="w-4 h-4 accent-[#163A35]" />
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-lg border border-[#DCE5E2] cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold text-[#163A35]">Challenge &amp; Lomba Baru</div>
                            <div class="text-xs text-[#5C746C]">Kirim email otomatis saat challenge baru dipublish.</div>
                        </div>
                        <input v-model="settingsForm.auto_notify_challenges" type="checkbox" class="w-4 h-4 accent-[#163A35]" />
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-[#355148] mb-1">Nama Pengirim</label>
                        <input v-model="settingsForm.sender_name" type="text" required class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#355148] mb-1">Reply-To Email (Opsional)</label>
                        <input v-model="settingsForm.reply_to_email" type="email" placeholder="halo@siyota.or.id" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                    </div>
                </div>

                <button type="submit" :disabled="settingsForm.processing" class="px-5 py-2.5 rounded-lg bg-[#163A35] text-white text-sm font-semibold hover:bg-[#1E4E47]">
                    Simpan Pengaturan
                </button>
            </form>

            <!-- Tab: History -->
            <div v-if="activeTab === 'history'" class="space-y-6">
                <div class="bg-white rounded-xl border border-[#DCE5E2] overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-[#DCE5E2] font-bold text-sm text-[#163A35]">Riwayat Campaign Email</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAF9] text-xs uppercase text-[#5C746C]">
                                <tr>
                                    <th class="px-4 py-3">Tipe</th>
                                    <th class="px-4 py-3">Subjek</th>
                                    <th class="px-4 py-3">Target</th>
                                    <th class="px-4 py-3">Terkirim / Gagal</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EEF2F0]">
                                <tr v-for="c in campaigns" :key="c.id">
                                    <td class="px-4 py-3 font-mono text-xs">{{ c.type }}</td>
                                    <td class="px-4 py-3 font-semibold text-[#163A35]">{{ c.subject }}</td>
                                    <td class="px-4 py-3 text-xs text-[#4F6860]">{{ c.target_audience }} ({{ c.total_recipients }})</td>
                                    <td class="px-4 py-3 text-xs">{{ c.sent_count }} / {{ c.failed_count }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="statusBadge(c.status)">{{ c.status }}</span>
                                    </td>
                                </tr>
                                <tr v-if="!campaigns.length">
                                    <td colspan="5" class="px-4 py-6 text-center text-xs text-[#5C746C]">Belum ada riwayat campaign email.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-[#DCE5E2] overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-[#DCE5E2] font-bold text-sm text-[#163A35]">Log Pengiriman Terbaru</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAF9] text-xs uppercase text-[#5C746C]">
                                <tr>
                                    <th class="px-4 py-3">Penerima</th>
                                    <th class="px-4 py-3">Subjek</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EEF2F0]">
                                <tr v-for="log in logs" :key="log.id">
                                    <td class="px-4 py-3 text-xs font-mono">{{ log.recipient_email }}</td>
                                    <td class="px-4 py-3 text-xs">{{ log.subject }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="statusBadge(log.status)">{{ log.status }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-rose-600">{{ log.error_message || '-' }}</td>
                                </tr>
                                <tr v-if="!logs.length">
                                    <td colspan="4" class="px-4 py-6 text-center text-xs text-[#5C746C]">Belum ada log pengiriman email.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
