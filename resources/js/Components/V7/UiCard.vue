<script setup>
defineProps({
    padding: { type: String, default: 'p-5' },
    interactive: { type: Boolean, default: false },
});
</script>

<template>
    <div
        class="rounded-[12px] border border-[#D7E1DA] bg-white"
        :class="[padding, interactive ? 'transition hover:border-[#176C52]' : '']"
    >
        <slot />
    </div>
</template>
