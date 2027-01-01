<script setup>
import { onMounted, ref, watch } from 'vue';
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    Bold,
    Image as ImageIcon,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Quote,
    Redo2,
    RemoveFormatting,
    Table,
    Underline,
    Undo2,
} from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Tulis atau paste langsung dari Microsoft Word...' },
    minHeight: { type: String, default: '220px' },
});

const emit = defineEmits(['update:modelValue']);
const editorRef = ref(null);
const fileInputRef = ref(null);
const uploading = ref(false);
const selectedImg = ref(null);
const imgWidthPercent = ref(100);

const handleEditorClick = (e) => {
    const target = e.target;
    if (target && target.tagName === 'IMG') {
        selectedImg.value = target;
        const w = target.style.width || '';
        const parsed = parseInt(w, 10);
        imgWidthPercent.value = !Number.isNaN(parsed) && parsed >= 10 && parsed <= 100 ? parsed : 100;
    } else {
        selectedImg.value = null;
    }
};

const setImageWidth = (pct) => {
    if (!selectedImg.value) return;
    const clamped = Math.max(15, Math.min(100, Number(pct)));
    imgWidthPercent.value = clamped;
    selectedImg.value.style.width = `${clamped}%`;
    selectedImg.value.style.height = 'auto';
    syncModel();
};

const setImageAlign = (align) => {
    if (!selectedImg.value) return;
    if (align === 'left') {
        selectedImg.value.style.margin = '10px auto 10px 0';
    } else if (align === 'right') {
        selectedImg.value.style.margin = '10px 0 10px auto';
    } else {
        selectedImg.value.style.margin = '12px auto';
    }
    syncModel();
};

const removeSelectedImage = () => {
    if (!selectedImg.value) return;
    selectedImg.value.remove();
    selectedImg.value = null;
    syncModel();
};

onMounted(() => {
    if (editorRef.value && props.modelValue) {
        editorRef.value.innerHTML = props.modelValue;
    }
});

watch(
    () => props.modelValue,
    (newVal) => {
        if (!editorRef.value) return;
        const current = editorRef.value.innerHTML;
        if ((newVal || '') !== current) {
            editorRef.value.innerHTML = newVal || '';
        }
    }
);

const syncModel = () => {
    if (!editorRef.value) return;
    emit('update:modelValue', editorRef.value.innerHTML);
};

const exec = (cmd, value = null) => {
    editorRef.value?.focus();
    document.execCommand(cmd, false, value);
    syncModel();
};

const insertHeading = (tag) => {
    editorRef.value?.focus();
    document.execCommand('formatBlock', false, tag);
    syncModel();
};

const insertLink = () => {
    const url = window.prompt('Masukkan URL tautan (https://...):');
    if (url) {
        exec('createLink', url);
    }
};

const insertTable = () => {
    const html = '<table style="width:100%;border-collapse:collapse;margin:12px 0;"><thead><tr><th style="border:1px solid #cbd5e1;padding:6px 10px;background:#f1f5f9;">Kolom 1</th><th style="border:1px solid #cbd5e1;padding:6px 10px;background:#f1f5f9;">Kolom 2</th></tr></thead><tbody><tr><td style="border:1px solid #cbd5e1;padding:6px 10px;">Data 1</td><td style="border:1px solid #cbd5e1;padding:6px 10px;">Data 2</td></tr></tbody></table><p><br></p>';
    exec('insertHTML', html);
};

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const uploadImageFile = async (file) => {
    if (!file) return;
    uploading.value = true;
    try {
        const formData = new FormData();
        formData.append('image', file);
        const resp = await fetch('/publikasi-saya/upload-image', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        });
        const data = await resp.json();
        if (data?.url) {
            exec('insertHTML', `<img src="${data.url}" alt="Gambar Naskah" style="max-width:100%;height:auto;border-radius:10px;margin:10px 0;" />`);
        }
    } catch {
        window.alert('Gagal mengunggah gambar (maksimal 4MB).');
    } finally {
        uploading.value = false;
    }
};

const handleFileInput = (e) => {
    const file = e.target?.files?.[0];
    if (file) uploadImageFile(file);
    e.target.value = '';
};

const handlePaste = (e) => {
    const items = e.clipboardData?.items;
    if (items) {
        for (const item of items) {
            if (item.type.startsWith('image/')) {
                e.preventDefault();
                uploadImageFile(item.getAsFile());
                return;
            }
        }
    }
    setTimeout(syncModel, 10);
};
</script>

<template>
    <div class="rounded-2xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#144D29] focus-within:ring-2 focus-within:ring-[#BEF264]/60 transition">
        <!-- Toolbar ala Microsoft Word -->
        <div class="flex flex-wrap items-center gap-1 px-3 py-2 bg-slate-50 border-b border-slate-200 text-slate-700">
            <button type="button" @click="exec('undo')" title="Undo" class="p-1.5 rounded hover:bg-slate-200"><Undo2 class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('redo')" title="Redo" class="p-1.5 rounded hover:bg-slate-200"><Redo2 class="w-3.5 h-3.5" /></button>
            <span class="w-px h-4 bg-slate-300 mx-1"></span>

            <button type="button" @click="insertHeading('p')" class="px-2 py-1 rounded text-[11px] font-bold hover:bg-slate-200">Normal</button>
            <button type="button" @click="insertHeading('h2')" class="px-2 py-1 rounded text-[11px] font-extrabold hover:bg-slate-200">H2</button>
            <button type="button" @click="insertHeading('h3')" class="px-2 py-1 rounded text-[11px] font-extrabold hover:bg-slate-200">H3</button>
            <span class="w-px h-4 bg-slate-300 mx-1"></span>

            <button type="button" @click="exec('bold')" title="Bold" class="p-1.5 rounded hover:bg-slate-200"><Bold class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('italic')" title="Italic" class="p-1.5 rounded hover:bg-slate-200"><Italic class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('underline')" title="Underline" class="p-1.5 rounded hover:bg-slate-200"><Underline class="w-3.5 h-3.5" /></button>
            <span class="w-px h-4 bg-slate-300 mx-1"></span>

            <button type="button" @click="exec('justifyLeft')" title="Rata Kiri" class="p-1.5 rounded hover:bg-slate-200"><AlignLeft class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('justifyCenter')" title="Rata Tengah" class="p-1.5 rounded hover:bg-slate-200"><AlignCenter class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('justifyRight')" title="Rata Kanan" class="p-1.5 rounded hover:bg-slate-200"><AlignRight class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('justifyFull')" title="Rata Kiri-Kanan" class="p-1.5 rounded hover:bg-slate-200"><AlignJustify class="w-3.5 h-3.5" /></button>
            <span class="w-px h-4 bg-slate-300 mx-1"></span>

            <button type="button" @click="exec('insertUnorderedList')" title="Bullet List" class="p-1.5 rounded hover:bg-slate-200"><List class="w-3.5 h-3.5" /></button>
            <button type="button" @click="exec('insertOrderedList')" title="Numbered List" class="p-1.5 rounded hover:bg-slate-200"><ListOrdered class="w-3.5 h-3.5" /></button>
            <button type="button" @click="insertHeading('blockquote')" title="Kutipan" class="p-1.5 rounded hover:bg-slate-200"><Quote class="w-3.5 h-3.5" /></button>
            <span class="w-px h-4 bg-slate-300 mx-1"></span>

            <button type="button" @click="insertTable" title="Sisipkan Tabel" class="p-1.5 rounded hover:bg-slate-200"><Table class="w-3.5 h-3.5" /></button>
            <button type="button" @click="insertLink" title="Sisipkan Link" class="p-1.5 rounded hover:bg-slate-200"><LinkIcon class="w-3.5 h-3.5" /></button>
            <button type="button" @click="fileInputRef?.click()" :disabled="uploading" title="Sisipkan Gambar"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded bg-[#144D29] text-[#BEF264] text-[10px] font-bold hover:bg-[#0D381E]">
                <ImageIcon class="w-3.5 h-3.5" />
                <span>{{ uploading ? 'Mengunggah...' : 'Gambar' }}</span>
            </button>
            <button type="button" @click="exec('removeFormat')" title="Bersihkan Format" class="p-1.5 rounded hover:bg-slate-200"><RemoveFormatting class="w-3.5 h-3.5" /></button>
            <input ref="fileInputRef" type="file" accept="image/*" class="hidden" @change="handleFileInput" />
        </div>

        <!-- Bar Ukuran & Posisi Gambar (muncul saat gambar diklik) -->
        <div v-if="selectedImg" class="flex flex-wrap items-center gap-2 px-3 py-2 bg-emerald-50 border-b border-emerald-200 text-[11px] font-bold text-[#0D381E]">
            <span>Ukuran Gambar ({{ imgWidthPercent }}%):</span>
            <button type="button" @click="setImageWidth(25)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">25%</button>
            <button type="button" @click="setImageWidth(50)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">50%</button>
            <button type="button" @click="setImageWidth(75)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">75%</button>
            <button type="button" @click="setImageWidth(100)" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">100%</button>
            <input type="range" min="15" max="100" :value="imgWidthPercent" @input="setImageWidth($event.target.value)" class="w-24 accent-[#144D29]" />
            <span class="w-px h-4 bg-emerald-300 mx-1"></span>
            <button type="button" @click="setImageAlign('left')" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">Kiri</button>
            <button type="button" @click="setImageAlign('center')" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">Tengah</button>
            <button type="button" @click="setImageAlign('right')" class="px-2 py-0.5 rounded bg-white border border-emerald-300 hover:bg-emerald-100">Kanan</button>
            <button type="button" @click="removeSelectedImage" class="ml-auto px-2 py-0.5 rounded bg-rose-100 text-rose-700 hover:bg-rose-200">Hapus</button>
        </div>

        <!-- Editable Area -->
        <div ref="editorRef"
             contenteditable="true"
             :data-placeholder="placeholder"
             :style="{ minHeight }"
             @click="handleEditorClick"
             @input="syncModel"
             @blur="syncModel"
             @paste="handlePaste"
             class="yota-word-surface px-4 py-3.5 text-sm text-slate-800 leading-relaxed outline-none prose prose-sm max-w-none">
        </div>
    </div>
</template>

<style scoped>
.yota-word-surface:empty::before {
    content: attr(data-placeholder);
    color: #94a3b8;
    pointer-events: none;
}
.yota-word-surface :deep(h2) { font-size: 1.2rem; font-weight: 800; color: #0d381e; margin: 0.75rem 0 0.4rem; }
.yota-word-surface :deep(h3) { font-size: 1.05rem; font-weight: 700; color: #0d381e; margin: 0.6rem 0 0.35rem; }
.yota-word-surface :deep(blockquote) { border-left: 4px solid #bef264; background: #f8fafc; padding: 0.6rem 1rem; font-style: italic; margin: 0.75rem 0; }
.yota-word-surface :deep(ul) { list-style-type: disc; margin-left: 1.25rem; }
.yota-word-surface :deep(ol) { list-style-type: decimal; margin-left: 1.25rem; }
</style>
