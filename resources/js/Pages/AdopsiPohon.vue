<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import { Award, Calendar, CheckCircle2, ExternalLink, Leaf, ShieldCheck, Sprout, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    certificate: { type: Object, default: () => ({ total_trees: 0, total_co2e_kg: 0, items: [] }) },
    bioTagUrl: { type: String, default: 'https://biotag.siyota.or.id' },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const adoptForm = useForm({
    mode: 'free',
    tree_code: '',
    organization_name: '',
});

const submitAdoption = () => {
    adoptForm.post('/adopsi-pohon', {
        preserveScroll: true,
        onSuccess: () => {
            adoptForm.reset('tree_code');
        },
    });
};
</script>

<template>
    <Head title="Adopsi Pohon &amp; Piagam BioTag · YOTA HUB" />
    <HubLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Ekosistem BioTag × YOTA HUB</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Adopsi Pohon &amp; Piagam Penghargaan</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">
                        Adopsi pohon langsung dari akun YOTA HUB Anda. Setiap adopsi otomatis memperbarui piagam penghargaan beserta tanggal adopsinya.
                    </p>
                </div>
                <div class="flex gap-2">
                    <a :href="bioTagUrl" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[10px] border border-[#C6D5CE] bg-white text-[13px] font-semibold text-[#18312B] hover:bg-[#F3F5F4]">
                        Buka Portal BioTag <ExternalLink class="w-4 h-4" />
                    </a>
                    <UiButton variant="secondary" href="/kredensial">Semua Piagam</UiButton>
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

            <div class="grid lg:grid-cols-3 gap-6">
                <!-- Piagam Penghargaan -->
                <UiCard class="lg:col-span-2 bg-gradient-to-br from-[#163A35] to-[#1D4A43] text-white border-0">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#B8DB76] text-[#102C22] text-[11px] font-bold uppercase tracking-wider">
                                <Award class="w-3.5 h-3.5" /> Piagam Penghargaan Konservasi
                            </span>
                            <h2 class="text-xl font-bold mt-3">{{ certificate.recipient_name || page.props.auth?.user?.full_name }}</h2>
                            <p class="text-xs text-[#B6CFC6] mt-0.5 font-mono">
                                {{ certificate.certificate_number || 'Belum ada nomor piagam' }} • YOTA ID: {{ certificate.yota_id || page.props.auth?.user?.yota_id }}
                            </p>
                        </div>
                        <a
                            v-if="certificate.verify_url && (certificate.total_trees || 0) > 0"
                            :href="certificate.verify_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold text-white"
                        >
                            Verifikasi Publik <ExternalLink class="w-3.5 h-3.5" />
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mt-5 pt-4 border-t border-white/15">
                        <div>
                            <div class="text-[11px] text-[#A9C7BC] uppercase">Total Pohon</div>
                            <div class="text-2xl font-bold text-[#B8DB76] mt-0.5">{{ certificate.total_trees ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] text-[#A9C7BC] uppercase">Estimasi CO₂e</div>
                            <div class="text-2xl font-bold mt-0.5">{{ certificate.total_co2e_kg ?? 0 }} <span class="text-xs font-normal">kg</span></div>
                        </div>
                        <div>
                            <div class="text-[11px] text-[#A9C7BC] uppercase">Update Terakhir</div>
                            <div class="text-sm font-semibold mt-1.5">{{ certificate.last_updated_at || '-' }}</div>
                        </div>
                    </div>
                </UiCard>

                <!-- Form Adopsi Langsung dari HUB -->
                <UiCard>
                    <h2 class="text-[16px] font-bold text-[#18312B] flex items-center gap-2">
                        <Sprout class="w-5 h-5 text-[#176C52]" /> Adopsi Pohon Sekarang
                    </h2>
                    <p class="text-[12px] text-[#5A6D65] mt-1">
                        Pilih skema adopsi langsung dari YOTA HUB. Sistem akan memilih pohon aktif atau sesuai kode BioTag yang Anda masukkan.
                    </p>

                    <form @submit.prevent="submitAdoption" class="mt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Skema Adopsi</label>
                            <select v-model="adoptForm.mode" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm">
                                <option value="free">Adopsi Komunitas / Gratis</option>
                                <option value="paid">Adopsi Dukungan Konservasi (Paid)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Kode Tag Pohon (Opsional)</label>
                            <input v-model="adoptForm.tree_code" type="text" placeholder="Kosongkan untuk pilihkan otomatis" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#355148] mb-1">Nama Organisasi / Komunitas (Opsional)</label>
                            <input v-model="adoptForm.organization_name" type="text" placeholder="Jika mewakili lembaga/korporat" class="w-full rounded-lg border border-[#CEDAD6] px-3 py-2 text-sm" />
                        </div>

                        <button type="submit" :disabled="adoptForm.processing" class="w-full py-2.5 px-4 rounded-lg bg-[#163A35] text-white text-sm font-semibold hover:bg-[#1E4E47] disabled:opacity-50">
                            {{ adoptForm.processing ? 'Memproses Adopsi...' : 'Adopsi Pohon & Perbarui Piagam' }}
                        </button>
                    </form>
                </UiCard>
            </div>

            <!-- Riwayat Pohon Teradopsi -->
            <UiCard>
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#DCE5E2]">
                    <h3 class="text-[16px] font-bold text-[#18312B] flex items-center gap-2">
                        <Leaf class="w-4 h-4 text-[#176C52]" /> Daftar Pohon pada Piagam Anda
                    </h3>
                    <span class="text-xs text-[#5A6D65]">Sinkron langsung dengan BioTag</span>
                </div>

                <div v-if="(certificate.items || []).length === 0" class="py-8 text-center text-sm text-[#5A6D65]">
                    Belum ada pohon yang diadopsi pada akun ini. Gunakan form di atas untuk mengadopsi pohon pertama Anda.
                </div>

                <div v-else class="overflow-x-auto mt-3">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-[#5A6D65] bg-[#F8FAF9]">
                            <tr>
                                <th class="px-4 py-2.5">Tanggal Adopsi</th>
                                <th class="px-4 py-2.5">Kode Pohon</th>
                                <th class="px-4 py-2.5">Jenis Pohon</th>
                                <th class="px-4 py-2.5">Zona</th>
                                <th class="px-4 py-2.5">Referensi</th>
                                <th class="px-4 py-2.5">CO₂e</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F0]">
                            <tr v-for="item in certificate.items" :key="item.id || item.reference_code">
                                <td class="px-4 py-3 text-xs font-medium text-[#18312B] whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1"><Calendar class="w-3.5 h-3.5 text-[#176C52]" /> {{ item.adopted_date }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs font-bold text-[#176C52]">{{ item.tree_code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#18312B]">{{ item.tree_name }}</div>
                                    <div class="text-[11px] italic text-[#5A6D65]">{{ item.scientific_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#5A6D65]">{{ item.zone || '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ item.reference_code }}</td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#176C52]">
                                    <span class="inline-flex items-center gap-1"><ShieldCheck class="w-3.5 h-3.5" /> {{ item.co2e_kg ?? 0 }} kg</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </UiCard>
        </div>
    </HubLayout>
</template>
