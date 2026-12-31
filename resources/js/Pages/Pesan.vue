<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import HubLayout from '../Layouts/HubLayout.vue';
import { MessageCircle, Pin, Reply, Search, Send, X } from 'lucide-vue-next';

const props = defineProps({
    channel: { type: String, default: 'all' },
    conversations: { type: Array, default: () => [] },
    activeConversation: { type: Object, default: null },
    messages: { type: Array, default: () => [] },
    search: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const searchInput = ref(props.search);
const replyingTo = ref(null);

const messageForm = useForm({
    body: '',
    reply_to_message_id: null,
});

const channels = [
    { key: 'all', label: 'Semua' },
    { key: 'direct', label: 'Pribadi' },
    { key: 'community', label: 'Komunitas' },
    { key: 'event', label: 'Kegiatan' },
    { key: 'project', label: 'Proyek (OS)' },
];

const pinnedMessages = computed(() => props.messages.filter((m) => m.is_pinned));

const selectChannel = (key) => {
    router.get('/pesan', { channel: key }, { preserveState: true, replace: true });
};

const selectConversation = (id) => {
    replyingTo.value = null;
    router.get('/pesan', { channel: props.channel, c: id }, { preserveState: true, replace: true });
};

const runSearch = () => {
    if (!props.activeConversation) return;
    router.get('/pesan', {
        channel: props.channel,
        c: props.activeConversation.id,
        q: searchInput.value,
    }, { preserveState: true, replace: true });
};

const sendMessage = () => {
    if (!props.activeConversation || !messageForm.body.trim()) return;
    messageForm.reply_to_message_id = replyingTo.value?.id ?? null;
    messageForm.post(`/pesan/percakapan/${props.activeConversation.id}/kirim`, {
        preserveScroll: true,
        onSuccess: () => {
            messageForm.reset();
            replyingTo.value = null;
        },
    });
};

const reactMessage = (messageId, emoji) => {
    router.post(`/pesan/pesan/${messageId}/reaksi`, { emoji }, { preserveScroll: true });
};

const togglePin = (messageId) => {
    router.post(`/pesan/pesan/${messageId}/pin`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Pesan" />
    <HubLayout>
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Pesan & Live Chat</h1>
                    <p class="text-sm text-slate-600 mt-0.5">
                        Satu pusat komunikasi untuk pesan pribadi, grup komunitas, kegiatan, dan proyek YOTA OS.
                    </p>
                </div>

                <div class="inline-flex flex-wrap rounded-xl bg-white p-1 border border-slate-200 self-start">
                    <button
                        v-for="ch in channels"
                        :key="ch.key"
                        @click="selectChannel(ch.key)"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition"
                        :class="channel === ch.key ? 'bg-[#17644E] text-white' : 'text-slate-600 hover:text-slate-900'"
                    >
                        {{ ch.label }}
                    </button>
                </div>
            </div>

            <div v-if="!user" class="rounded-2xl bg-white p-8 border border-slate-200/70 text-center space-y-3">
                <MessageCircle class="w-10 h-10 text-[#17644E] mx-auto" />
                <p class="text-sm text-slate-600">Masuk dengan YOTA ID untuk mengakses pesan pribadi, komunitas, kegiatan, dan proyek.</p>
            </div>

            <div v-else class="rounded-2xl bg-white border border-slate-200/70 overflow-hidden grid md:grid-cols-3 min-h-[520px]">
                <!-- Conversation List -->
                <div class="border-b md:border-b-0 md:border-r border-slate-200/70 p-3 space-y-1.5 overflow-y-auto max-h-[520px]">
                    <button
                        v-for="conv in conversations"
                        :key="conv.id"
                        @click="selectConversation(conv.id)"
                        class="w-full text-left px-3.5 py-3 rounded-xl transition"
                        :class="activeConversation?.id === conv.id ? 'bg-[#17644E] text-white' : 'hover:bg-[#F3F5F4] text-slate-800'"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-sm truncate">{{ conv.title }}</p>
                            <span
                                v-if="conv.unread_count > 0"
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                :class="activeConversation?.id === conv.id ? 'bg-white/20 text-white' : 'bg-[#17644E] text-white'"
                            >
                                {{ conv.unread_count }}
                            </span>
                        </div>
                        <p
                            class="text-xs truncate mt-0.5"
                            :class="activeConversation?.id === conv.id ? 'text-emerald-100' : 'text-slate-500'"
                        >
                            {{ conv.last_message || 'Belum ada pesan' }}
                        </p>
                    </button>
                    <p v-if="!conversations.length" class="text-xs text-slate-500 p-3">Belum ada percakapan di kanal ini.</p>
                </div>

                <!-- Active Chat Thread -->
                <div class="md:col-span-2 flex flex-col max-h-[520px]">
                    <template v-if="activeConversation">
                        <!-- Thread Header + Search -->
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="font-semibold text-sm text-slate-900 truncate">{{ activeConversation.title }}</h2>
                                <p class="text-[11px] text-slate-500 uppercase">{{ activeConversation.type }} · {{ activeConversation.context_app }}</p>
                            </div>
                            <form @submit.prevent="runSearch" class="relative w-44 sm:w-56">
                                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="searchInput"
                                    type="text"
                                    placeholder="Cari pesan..."
                                    class="w-full rounded-lg border border-slate-200 pl-8 pr-3 py-1.5 text-xs focus:border-[#17644E] focus:outline-none"
                                />
                            </form>
                        </div>

                        <!-- Pinned Banner -->
                        <div v-if="pinnedMessages.length" class="px-4 py-2 bg-amber-50/80 border-b border-amber-100 flex items-center gap-2 text-xs text-amber-900">
                            <Pin class="w-3.5 h-3.5 shrink-0" />
                            <span class="truncate"><strong>Disematkan:</strong> {{ pinnedMessages[0].body }}</span>
                        </div>

                        <!-- Messages -->
                        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-[#F3F5F4]/50">
                            <div
                                v-for="msg in messages"
                                :key="msg.id"
                                class="flex flex-col"
                                :class="msg.is_mine ? 'items-end' : 'items-start'"
                            >
                                <span class="text-[11px] text-slate-500 mb-1 px-1">
                                    {{ msg.sender_name }} · {{ msg.created_at }}
                                </span>
                                <div
                                    class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-2xs space-y-1.5"
                                    :class="msg.is_mine ? 'bg-[#17644E] text-white' : 'bg-white text-slate-800 border border-slate-200/70'"
                                >
                                    <div
                                        v-if="msg.reply_to"
                                        class="text-xs px-2.5 py-1 rounded-lg border-l-2"
                                        :class="msg.is_mine ? 'bg-white/10 border-emerald-200 text-emerald-100' : 'bg-[#F3F5F4] border-[#17644E] text-slate-600'"
                                    >
                                        {{ msg.reply_to.body }}
                                    </div>
                                    <p class="whitespace-pre-wrap">{{ msg.body }}</p>
                                </div>

                                <!-- Reactions & Quick Actions -->
                                <div class="flex items-center gap-1.5 mt-1 px-1">
                                    <button
                                        v-for="(users, emoji) in msg.reactions"
                                        :key="emoji"
                                        @click="reactMessage(msg.id, emoji)"
                                        class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[11px]"
                                    >
                                        {{ emoji }} {{ users.length }}
                                    </button>
                                    <button @click="reactMessage(msg.id, 'Apresiasi')" class="text-[11px] text-slate-400 hover:text-slate-700">Apresiasi</button>
                                    <button @click="replyingTo = msg" class="text-[11px] text-slate-400 hover:text-[#17644E] inline-flex items-center gap-0.5">
                                        <Reply class="w-3 h-3" /> Balas
                                    </button>
                                    <button @click="togglePin(msg.id)" class="text-[11px] text-slate-400 hover:text-amber-700 inline-flex items-center gap-0.5">
                                        <Pin class="w-3 h-3" /> {{ msg.is_pinned ? 'Lepas' : 'Pin' }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Reply Preview + Composer -->
                        <div class="p-3 border-t border-slate-100 bg-white space-y-2">
                            <div v-if="replyingTo" class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-[#F3F5F4] text-xs text-slate-600">
                                <span class="truncate">Membalas <strong>{{ replyingTo.sender_name }}</strong>: {{ replyingTo.body }}</span>
                                <button @click="replyingTo = null"><X class="w-3.5 h-3.5" /></button>
                            </div>
                            <form @submit.prevent="sendMessage" class="flex gap-2">
                                <input
                                    v-model="messageForm.body"
                                    type="text"
                                    placeholder="Tulis pesan..."
                                    class="flex-1 rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#17644E] focus:outline-none"
                                />
                                <button
                                    type="submit"
                                    :disabled="messageForm.processing"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#17644E] text-white text-sm font-medium hover:bg-[#0F3B1F] transition disabled:opacity-60"
                                >
                                    <Send class="w-4 h-4" />
                                    Kirim
                                </button>
                            </form>
                        </div>
                    </template>

                    <div v-else class="flex-1 flex items-center justify-center text-sm text-slate-500 p-6">
                        Pilih percakapan untuk mulai mengobrol.
                    </div>
                </div>
            </div>
        </div>
    </HubLayout>
</template>
