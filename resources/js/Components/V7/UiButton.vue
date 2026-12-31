<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger | mint
    size: { type: String, default: 'md' }, // sm | md | lg
    href: { type: String, default: null },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
});

const cls = computed(() => {
    const base =
        'v7-touch inline-flex items-center justify-center gap-2 rounded-[10px] font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#176C52] focus-visible:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap';
    const sizes = {
        sm: 'px-3 py-2 text-[12px] min-h-[36px]',
        md: 'px-4 py-2.5 text-[13px] min-h-[42px]',
        lg: 'px-5 py-3 text-[14px] min-h-[46px]',
    };
    const variants = {
        primary: 'bg-[#153C34] text-white hover:bg-[#176C52]',
        secondary: 'bg-white text-[#18312B] border border-[#D7E1DA] hover:bg-[#E6EFE9] hover:border-[#176C52]',
        mint: 'bg-[#C9E9CE] text-[#153C34] hover:bg-[#b5dfc0]',
        danger: 'bg-[#F6E2DF] text-[#903B37] border border-[#E6C5C0] hover:bg-[#edd1cd]',
        ghost: 'text-[#5A6D65] hover:bg-[#E6EFE9] hover:text-[#18312B]',
    };

    return `${base} ${sizes[props.size] || sizes.md} ${variants[props.variant] || variants.primary}`;
});
</script>

<template>
    <Link v-if="href" :href="href" :class="cls">
        <slot />
    </Link>
    <button v-else :type="type" :disabled="disabled" :class="cls">
        <slot />
    </button>
</template>
