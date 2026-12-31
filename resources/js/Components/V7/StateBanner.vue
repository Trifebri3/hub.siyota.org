<script setup>
import { computed } from 'vue';
import {
    AlertTriangle,
    CheckCircle2,
    Inbox,
    Loader2,
    Lock,
    WifiOff,
    XCircle,
} from 'lucide-vue-next';

const props = defineProps({
    state: {
        type: String,
        default: 'empty', // loading | empty | error | success | offline | denied | duplicate
    },
    title: { type: String, required: true },
    message: { type: String, default: '' },
});

const cfg = computed(() => {
    switch (props.state) {
        case 'loading':
            return { icon: Loader2, spin: true, box: 'bg-[#E6EFE9] border-[#C9E9CE] text-[#153C34]' };
        case 'success':
            return { icon: CheckCircle2, spin: false, box: 'bg-[#E6EFE9] border-[#C9E9CE] text-[#176C52]' };
        case 'error':
            return { icon: XCircle, spin: false, box: 'bg-[#F6E2DF] border-[#E6C5C0] text-[#903B37]' };
        case 'denied':
            return { icon: Lock, spin: false, box: 'bg-[#F6E2DF] border-[#E6C5C0] text-[#903B37]' };
        case 'duplicate':
            return { icon: AlertTriangle, spin: false, box: 'bg-[#F8EDDB] border-[#E8D5B5] text-[#81591B]' };
        case 'offline':
            return { icon: WifiOff, spin: false, box: 'bg-[#F8EDDB] border-[#E8D5B5] text-[#81591B]' };
        default:
            return { icon: Inbox, spin: false, box: 'bg-white border-[#D7E1DA] text-[#5A6D65]' };
    }
});
</script>

<template>
    <div class="rounded-[12px] border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3" :class="cfg.box">
        <div class="flex items-start gap-3">
            <component :is="cfg.icon" class="h-5 w-5 shrink-0 mt-0.5" :class="cfg.spin ? 'animate-spin' : ''" />
            <div class="min-w-0">
                <p class="text-[13px] font-bold">{{ title }}</p>
                <p v-if="message" class="text-[12px] mt-0.5 opacity-90">{{ message }}</p>
            </div>
        </div>
        <div v-if="$slots.action" class="shrink-0">
            <slot name="action" />
        </div>
    </div>
</template>
