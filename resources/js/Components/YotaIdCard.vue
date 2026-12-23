<script setup>
import { onMounted, ref, watch } from 'vue';
import QRCode from 'qrcode';

const props = defineProps({
    user: { type: Object, required: true },
});

const qrDataUrl = ref('');

const generateQr = async () => {
    if (!props.user?.qr_token) return;
    // Security rule: QR only encodes opaque qr_token, never raw PII
    qrDataUrl.value = await QRCode.toDataURL(`yota://connect/${props.user.qr_token}`, {
        width: 180,
        margin: 1,
        color: {
            dark: '#144D29',
            light: '#FFFFFF',
        },
    });
};

onMounted(generateQr);
watch(() => props.user?.qr_token, generateQr);
</script>

<template>
    <div class="rounded-2xl bg-[#144D29] text-white p-6 shadow-md relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs uppercase tracking-widest text-emerald-200 font-semibold">YOTA Digital Identity</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-100 text-[11px] font-medium">
                        {{ user.account_status === 'active' ? 'Aktif' : user.account_status }}
                    </span>
                </div>

                <div>
                    <h2 class="text-2xl font-bold tracking-tight">{{ user.full_name }}</h2>
                    <p class="font-mono text-lg text-emerald-200 mt-0.5">{{ user.yota_id }}</p>
                </div>

                <div class="flex flex-wrap gap-1.5 pt-1">
                    <span
                        v-for="badge in user.membership_summary"
                        :key="badge"
                        class="px-2.5 py-1 rounded-full bg-white/15 text-xs font-medium text-white"
                    >
                        {{ badge }}
                    </span>
                </div>

                <p class="text-[11px] text-emerald-100/80 pt-1">
                    Kartu identitas digital ekosistem YOTA · Pindai QR untuk terhubung atau presensi kegiatan.
                </p>
            </div>

            <div class="bg-white p-3 rounded-2xl self-start sm:self-center shrink-0 shadow-sm">
                <img v-if="qrDataUrl" :src="qrDataUrl" alt="QR YOTA ID" class="w-32 h-32 block" />
                <div v-else class="w-32 h-32 bg-slate-100 rounded-lg animate-pulse" />
            </div>
        </div>
    </div>
</template>
