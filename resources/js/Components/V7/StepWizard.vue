<script setup>
defineProps({
    steps: { type: Array, required: true }, // [{ key, label }]
    current: { type: Number, default: 1 }, // 1-based
});
defineEmits(['select']);
</script>

<template>
    <ol class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        <li
            v-for="(step, idx) in steps"
            :key="step.key"
        >
            <button
                type="button"
                @click="$emit('select', idx + 1)"
                class="w-full v7-touch flex items-center gap-2 rounded-[10px] border px-3 py-2 text-left transition"
                :class="
                    idx + 1 === current
                        ? 'bg-[#153C34] border-[#153C34] text-white'
                        : idx + 1 < current
                          ? 'bg-[#E6EFE9] border-[#C9E9CE] text-[#176C52]'
                          : 'bg-white border-[#D7E1DA] text-[#5A6D65] hover:bg-[#F4F6F4]'
                "
            >
                <span
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                    :class="
                        idx + 1 === current
                            ? 'bg-[#176C52] text-white'
                            : idx + 1 < current
                              ? 'bg-[#176C52] text-white'
                              : 'bg-[#F4F6F4] text-[#5A6D65]'
                    "
                >
                    {{ idx + 1 }}
                </span>
                <span class="text-[12px] font-semibold truncate">{{ step.label }}</span>
            </button>
        </li>
    </ol>
</template>
