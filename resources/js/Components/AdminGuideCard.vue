<script setup>
import { ref } from 'vue';
import { ChevronDown, ChevronUp, HelpCircle } from 'lucide-vue-next';

defineProps({
    title: { type: String, required: true },
    summary: { type: String, required: true },
    steps: { type: Array, default: () => [] },
    defaultOpen: { type: Boolean, default: true },
});

const open = ref(true);
</script>

<template>
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-slate-800">
        <button
            type="button"
            @click="open = !open"
            class="flex w-full items-center justify-between gap-3 text-left"
        >
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#0f4734] text-white">
                    <HelpCircle class="h-4 w-4" />
                </div>
                <div>
                    <p class="text-xs font-bold text-[#0f4734]">{{ title }}</p>
                    <p class="text-[11px] text-slate-600">{{ summary }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 rounded-lg bg-white px-2.5 py-1 text-[11px] font-semibold text-[#0f4734] border border-emerald-200">
                <span>{{ open ? 'Tutup Catatan' : 'Lihat Catatan' }}</span>
                <ChevronUp v-if="open" class="h-3.5 w-3.5" />
                <ChevronDown v-else class="h-3.5 w-3.5" />
            </span>
        </button>

        <div v-if="open && steps.length > 0" class="mt-3 grid grid-cols-1 gap-2 border-t border-emerald-200/80 pt-3 md:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="(step, idx) in steps"
                :key="idx"
                class="rounded-xl border border-emerald-200/70 bg-white p-3"
            >
                <p class="text-[11px] font-bold text-[#0f4734]">{{ idx + 1 }}. {{ step.action }}</p>
                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">{{ step.detail }}</p>
            </div>
        </div>
    </div>
</template>
