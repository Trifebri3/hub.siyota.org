<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HubLayout from '@/Layouts/HubLayout.vue';
import UiCard from '@/Components/V7/UiCard.vue';
import UiButton from '@/Components/V7/UiButton.vue';
import { Award, Calendar, CheckCircle2, ExternalLink, Leaf, MapPin, Printer, ShieldCheck, Sprout, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    certificate: { type: Object, default: () => ({ total_trees: 0, total_co2e_kg: 0, items: [] }) },
    bioTagUrl: { type: String, default: 'https://biotag.siyota.or.id' },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const currentPage = ref(1);
const perPage = 8;
const allItems = computed(() => props.certificate?.items || []);
const totalPages = computed(() => Math.max(1, Math.ceil(allItems.value.length / perPage)));
const paginatedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return allItems.value.slice(start, start + perPage);
});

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

const statusBadge = (key) => {
    if (key === 'dead') return 'bg-rose-50 text-rose-700 border-rose-200';
    if (key === 'unverified') return 'bg-amber-50 text-amber-800 border-amber-200';
    return 'bg-emerald-50 text-emerald-700 border-emerald-200';
};

const printCertificate = () => window.print();
</script>

<template>
    <Head title="Adopsi Pohon &amp; Piagam BioTag · YOTA HUB" />
    <HubLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#176C52]">Ekosistem BioTag × YOTA HUB</p>
                    <h1 class="text-[24px] font-bold text-[#18312B] mt-0.5">Adopsi Pohon &amp; Piagam Orang Tua Asuh</h1>
                    <p class="text-[13px] text-[#5A6D65] mt-0.5">
                        Terhubung langsung dengan URL BioTag. Cetak PDF piagam atau pindai QR verifikasi untuk melihat peta titik &amp; status pohon.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a
                        v-if="certificate.verify_url"
                        :href="`${certificate.verify_url}/pdf`"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[10px] bg-[#163A35] text-white text-[13px] font-semibold hover:bg-[#1E4E47]"
                    >
                        <Printer class="w-4 h-4" /> Download PDF Piagam (1 Lembar A4)
                    </a>
                    <a
                        v-if="certificate.verify_url"
                        :href="certificate.verify_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[10px] border border-[#C6D5CE] bg-white text-[13px] font-semibold text-[#18312B] hover:bg-[#F3F5F4]"
                    >
                        Buka Piagam &amp; Peta di BioTag <ExternalLink class="w-4 h-4" />
                    </a>
                    <UiButton variant="secondary" href="/aktivitas">Kembali ke Aktivitas</UiButton>
                </div>
            </div>

            <div v-if="flashSuccess" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center gap-2 print:hidden">
                <CheckCircle2 class="w-4 h-4 shrink-0" />
                <span>{{ flashSuccess }}</span>
            </div>
            <div v-if="flashError" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-center gap-2 print:hidden">
                <AlertTriangle class="w-4 h-4 shrink-0" />
                <span>{{ flashError }}</span>
            </div>

            <div class="grid lg:grid-cols-3 gap-6">
                <!-- Piagam Elegan & Siap PDF -->
                <div class="lg:col-span-2 rounded-[20px] border-2 border-[#163A35] bg-white p-6 sm:p-8 space-y-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#DCE5E2] pb-4">
                        <div class="flex items-center gap-3">
                            <img src="/logo.png" alt="YOTA Adiwidya Center" class="h-10 w-auto object-contain" />
                            <img src="/images/logo-biotag.png" alt="BioTag" class="h-9 w-auto object-contain" />
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#176C52]">YOTA Adiwidya Center · Program Adopsi Pohon BioTag</p>
                                <h2 class="text-xl font-extrabold text-[#163A35]">Piagam Apresiasi atas Kontribusi Konservasi</h2>
                            </div>
                        </div>
                        <div class="text-right text-xs">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#E9F3E6] text-[#176C52] font-bold">
                                <Award class="w-3.5 h-3.5" /> Terverifikasi
                            </span>
                            <div class="font-mono font-bold text-[#5A6D65] mt-1">{{ certificate.certificate_number || '-' }}</div>
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A6D65]">Identitas Orang Tua Asuh ({{ certificate.account_type || 'Individu' }})</p>
                        <h3 class="text-2xl font-extrabold text-[#163A35] mt-1">{{ certificate.recipient_name || page.props.auth?.user?.full_name }}</h3>
                        <p class="text-xs text-[#5A6D65] mt-1 font-mono">YOTA ID: {{ certificate.yota_id || page.props.auth?.user?.yota_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 rounded-xl bg-[#F7F9F6] border border-[#DCE5E2] p-3.5">
                        <div>
                            <div class="text-[10px] text-[#5A6D65] uppercase font-semibold">Total</div>
                            <div class="text-lg font-extrabold text-[#163A35]">{{ certificate.total_trees ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-emerald-700 uppercase font-semibold">Hidup</div>
                            <div class="text-lg font-extrabold text-emerald-700">{{ certificate.alive_count ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-rose-700 uppercase font-semibold">Mati</div>
                            <div class="text-lg font-extrabold text-rose-700">{{ certificate.dead_count ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-amber-700 uppercase font-semibold">Blm Verif</div>
                            <div class="text-lg font-extrabold text-amber-700">{{ certificate.unverified_count ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-[#5A6D65] uppercase font-semibold">CO₂e</div>
                            <div class="text-lg font-extrabold text-[#176C52]">{{ certificate.total_co2e_kg ?? 0 }} kg</div>
                        </div>
                    </div>

                    <div v-if="(certificate.zones_summary || []).length > 0" class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 font-bold text-[#18312B]"><MapPin class="w-3.5 h-3.5 text-[#176C52]" /> Blok:</span>
                        <span v-for="z in certificate.zones_summary" :key="z" class="px-2.5 py-0.5 rounded-full bg-[#EEF4EC] text-[#176C52] font-semibold">{{ z }}</span>
                    </div>

                    <div class="rounded-xl border border-[#D5E2D2] border-l-4 border-l-[#176C52] bg-[#F7FAF6] px-3.5 py-2.5 text-[11px] leading-relaxed text-[#455C52]">
                        <strong class="text-[#163A35]">Catatan Perhitungan &amp; Estimasi Karbon:</strong> Nilai serapan CO₂e merupakan estimasi ilmiah berdasarkan model alometrik pantropis Chave et al. (2014) dan rasio akar-tajuk IPCC (0,24) dari data diameter, tinggi, serta densitas kayu (ketidakpastian ±18%), dan <strong>bukan merupakan kredit karbon tersertifikasi</strong>.
                    </div>

                    <!-- Footer QR Verifikasi BioTag & TTD QR Direktur -->
                    <div class="grid sm:grid-cols-2 gap-4 items-end border-t border-[#DCE5E2] pt-4">
                        <div class="text-xs text-[#5A6D65] space-y-1">
                            <p class="font-bold text-[#163A35]">URL Verifikasi Peta &amp; Piagam (BioTag):</p>
                            <a v-if="certificate.verify_url" :href="certificate.verify_url" target="_blank" rel="noopener noreferrer" class="font-mono text-[11px] text-[#176C52] underline break-all">
                                {{ certificate.verify_url }}
                            </a>
                        </div>
                        <div class="flex sm:justify-end">
                            <div class="text-left sm:text-right">
                                <p class="text-[10px] font-semibold text-[#5A6D65] mb-1">Disahkan oleh:</p>
                                <img src="/images/ttd-direktur-qr.png" alt="TTD QR Direktur YOTA" class="h-20 w-auto object-contain sm:ml-auto rounded-lg border border-[#DCE5E2]" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Adopsi Langsung dari HUB -->
                <UiCard class="print:hidden h-fit">
                    <h2 class="text-[16px] font-bold text-[#18312B] flex items-center gap-2">
                        <Sprout class="w-5 h-5 text-[#176C52]" /> Adopsi Pohon Sekarang
                    </h2>
                    <p class="text-[12px] text-[#5A6D65] mt-1">
                        Adopsi langsung dari YOTA HUB. Piagam, titik peta, dan URL verifikasi BioTag Anda otomatis diperbarui.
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

            <!-- Riwayat Pohon Teradopsi (hanya tampil di layar, tidak ikut tercetak agar Piagam tetap 1 halaman A4) -->
            <UiCard class="print:hidden">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#DCE5E2]">
                    <h3 class="text-[16px] font-bold text-[#18312B] flex items-center gap-2">
                        <Leaf class="w-4 h-4 text-[#176C52]" /> Daftar Pohon &amp; Status Terkini
                    </h3>
                    <span class="text-xs text-[#5A6D65]">Sinkron real-time dengan BioTag</span>
                </div>

                <div v-if="(certificate.items || []).length === 0" class="py-8 text-center text-sm text-[#5A6D65]">
                    Belum ada pohon yang diadopsi pada akun ini. Gunakan form di atas untuk mengadopsi pohon pertama Anda.
                </div>

                <div v-else class="overflow-x-auto mt-3">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-[#5A6D65] bg-[#F8FAF9]">
                            <tr>
                                <th class="px-4 py-2.5">Tgl Adopsi</th>
                                <th class="px-4 py-2.5">Kode Pohon</th>
                                <th class="px-4 py-2.5">Metode BioTag</th>
                                <th class="px-4 py-2.5">Jenis Pohon</th>
                                <th class="px-4 py-2.5">Lokasi Blok</th>
                                <th class="px-4 py-2.5">Perawat Lapangan</th>
                                <th class="px-4 py-2.5">Terakhir Dicek</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">CO₂e</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F0]">
                            <tr v-for="item in paginatedItems" :key="item.id || item.reference_code">
                                <td class="px-4 py-3 text-xs font-medium text-[#18312B] whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1"><Calendar class="w-3.5 h-3.5 text-[#176C52]" /> {{ item.adopted_date }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs font-bold text-[#176C52]">{{ item.tree_code }}</td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="rounded-full bg-[#EEF4EC] px-2 py-0.5 text-[10px] font-bold text-[#176C52]">
                                        {{ item.tagging_method_label || 'Label QR Code' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#18312B]">{{ item.tree_name }}</div>
                                    <div class="text-[11px] italic text-[#5A6D65]">{{ item.scientific_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#5A6D65]">{{ item.zone_name || item.zone || '-' }}</td>
                                <td class="px-4 py-3 text-xs text-[#355148]">{{ item.field_caretaker || 'Tim Konservasi YOTA' }}</td>
                                <td class="px-4 py-3 text-xs text-[#5A6D65] whitespace-nowrap">{{ item.last_checked_at || 'Belum dicek' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full border px-2 py-0.5 text-[10px] font-bold" :class="statusBadge(item.status_key)">
                                        {{ item.status_label || 'Hidup' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#176C52]">
                                    <span class="inline-flex items-center gap-1"><ShieldCheck class="w-3.5 h-3.5" /> {{ item.co2e_kg ?? 0 }} kg</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="totalPages > 1" class="flex items-center justify-between pt-4 mt-3 border-t border-[#EEF2F0] text-xs">
                    <span class="text-[#5A6D65]">Halaman {{ currentPage }} dari {{ totalPages }} ({{ allItems.length }} pohon)</span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="currentPage <= 1"
                            @click="currentPage--"
                            class="px-3 py-1 rounded-lg border border-[#CEDAD6] font-semibold text-[#18312B] disabled:opacity-40"
                        >
                            Sebelumnya
                        </button>
                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            @click="currentPage++"
                            class="px-3 py-1 rounded-lg border border-[#CEDAD6] font-semibold text-[#18312B] disabled:opacity-40"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </UiCard>
        </div>
    </HubLayout>
</template>
