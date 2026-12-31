<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'neutral', // published | pending | rejected | os | edu | info | warning | neutral
    },
});

const cls = computed(() => {
    switch (props.variant) {
        case 'published':
        case 'terbit':
        case 'success':
            return 'bg-[#E6EFE9] text-[#176C52] border-[#C9E9CE]';
        case 'pending':
        case 'menunggu':
        case 'warning':
            return 'bg-[#F8EDDB] text-[#81591B] border-[#E8D5B5]';
        case 'rejected':
        case 'ditolak':
        case 'danger':
            return 'bg-[#F6E2DF] text-[#903B37] border-[#E6C5C0]';
        case 'os':
        case 'edu':
        case 'info':
            return 'bg-[#E4EEF6] text-[#345C79] border-[#C8DCEB]';
        case 'forest':
            return 'bg-[#153C34] text-white border-[#153C34]';
        default:
            return 'bg-[#F4F6F4] text-[#5A6D65] border-[#D7E1DA]';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-[8px] border px-2.5 py-1 text-[11px] font-semibold leading-none whitespace-nowrap"
        :class="cls"
    >
        <slot />
    </span>
</template>
