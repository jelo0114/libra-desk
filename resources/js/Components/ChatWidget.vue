<script setup>
import { computed, nextTick, onUnmounted, ref } from 'vue';
import { MessageCircle, Paperclip, Send, X } from 'lucide-vue-next';

const props = defineProps({
    isAdmin: { type: Boolean, default: false },
});

const open = ref(false);
const loading = ref(false);
const sending = ref(false);
const error = ref('');
const conversations = ref([]);
const selectedConversationId = ref(null);
const messages = ref([]);
const draft = ref('');
const attachment = ref(null);
const messageList = ref(null);
let pollTimer = null;

const selectedConversation = computed(() =>
    conversations.value.find((conversation) => conversation.id === selectedConversationId.value) ?? null
);
const csrfToken = () => {
    const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
};

const scrollToLatest = async () => {
    await nextTick();
    if (messageList.value) messageList.value.scrollTop = messageList.value.scrollHeight;
};

const loadConversations = async (keepSelection = true) => {
    if (loading.value && conversations.value.length === 0) return;
    loading.value = conversations.value.length === 0;
    error.value = '';
    try {
        const query = selectedConversationId.value ? `?conversation_id=${selectedConversationId.value}` : '';
        const response = await fetch(`/chat/conversations${query}`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error('Unable to load your conversations.');
        const data = await response.json();
        conversations.value = data.conversations;
        const currentExists = conversations.value.some((conversation) => conversation.id === selectedConversationId.value);
        selectedConversationId.value = keepSelection && currentExists
            ? selectedConversationId.value
            : data.selectedConversationId;
        messages.value = data.messages;
        await scrollToLatest();
    } catch (requestError) {
        error.value = requestError.message || 'Unable to load your conversations.';
    } finally {
        loading.value = false;
    }
};

const selectConversation = async (conversationId) => {
    selectedConversationId.value = conversationId;
    await loadConversations(false);
};

const toggleChat = async () => {
    open.value = !open.value;
    if (!open.value) {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = null;
        return;
    }
    await loadConversations(false);
    if (!pollTimer) pollTimer = setInterval(() => loadConversations(true), 5000);
};

const sendMessage = async () => {
    if (!selectedConversationId.value || !draft.value.trim() || sending.value) return;
    sending.value = true;
    error.value = '';
    const formData = new FormData();
    formData.append('message', draft.value.trim());
    if (attachment.value) formData.append('attachment', attachment.value);

    try {
        const response = await fetch(`/chat/conversations/${selectedConversationId.value}/messages`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: formData,
        });
        const data = await response.json();
        if (!response.ok) {
            const validationError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(validationError || data.message || 'Unable to send your message.');
        }
        draft.value = '';
        attachment.value = null;
        const fileInput = document.querySelector('#chat-attachment');
        if (fileInput) fileInput.value = '';
        await loadConversations(true);
    } catch (requestError) {
        error.value = requestError.message || 'Unable to send your message.';
    } finally {
        sending.value = false;
    }
};

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="relative rounded-xl border border-stone-200 bg-white p-2 text-gray-600 transition-colors hover:border-[#2563EB] hover:text-[#2563EB]"
            aria-label="Open chat"
            :aria-expanded="open"
            @click="toggleChat"
        >
            <MessageCircle class="h-4 w-4" />
        </button>

        <Teleport to="body">
            <section
                v-if="open"
                class="fixed bottom-5 right-5 z-50 flex h-[min(520px,calc(100vh-3rem))] w-[min(380px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl"
                aria-label="Messages"
            >
            <header class="flex items-center justify-between bg-[#0F172A] px-4 py-3 text-white">
                <div>
                    <h2 class="text-sm font-semibold">Messages</h2>
                    <p class="text-[11px] text-slate-300">{{ props.isAdmin ? 'Borrower conversations' : 'Chat with the library' }}</p>
                </div>
                <button type="button" class="rounded-lg p-1.5 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Close chat" @click="toggleChat">
                    <X class="h-4 w-4" />
                </button>
            </header>

            <div v-if="conversations.length > 1" class="flex gap-2 overflow-x-auto border-b border-slate-100 px-3 py-2">
                <button
                    v-for="conversation in conversations"
                    :key="conversation.id"
                    type="button"
                    @click="selectConversation(conversation.id)"
                    :class="['shrink-0 rounded-lg px-2.5 py-1.5 text-left text-[11px]', selectedConversationId === conversation.id ? 'bg-blue-50 font-semibold text-[#2563EB]' : 'bg-slate-50 text-slate-600']"
                >
                    {{ props.isAdmin ? conversation.borrowerName : 'Library chat' }}
                </button>
            </div>

            <div ref="messageList" class="flex-1 space-y-3 overflow-y-auto bg-slate-50/70 p-3">
                <p v-if="loading" class="py-8 text-center text-xs text-slate-500">Loading messages…</p>
                <p v-else-if="!selectedConversation" class="py-10 text-center text-xs text-slate-500">No messages yet.</p>
                <template v-else>
                    <div v-for="message in messages" :key="message.id" class="flex" :class="message.mine ? 'justify-end' : 'justify-start'">
                        <article :class="['max-w-[85%] rounded-2xl px-3 py-2 shadow-xs', message.mine ? 'rounded-br-sm bg-[#2563EB] text-white' : 'rounded-bl-sm border border-slate-200 bg-white text-[#0F172A]']">
                            <p v-if="!message.mine" class="mb-1 text-[10px] font-semibold text-[#2563EB]">{{ message.senderName }}</p>
                            <p class="whitespace-pre-wrap break-words text-xs">{{ message.message }}</p>
                            <a v-if="message.attachmentUrl" :href="message.attachmentUrl" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 text-[11px] underline">
                                <Paperclip class="h-3 w-3" />View attachment
                            </a>
                            <p class="mt-1 text-right text-[9px]" :class="message.mine ? 'text-blue-100' : 'text-slate-400'">{{ message.createdAt }}</p>
                        </article>
                    </div>
                </template>
            </div>

            <p v-if="error" role="alert" class="border-t border-red-100 bg-red-50 px-3 py-2 text-[11px] text-red-700">{{ error }}</p>
            <form v-if="selectedConversation" class="border-t border-slate-200 bg-white p-3" @submit.prevent="sendMessage">
                <label class="sr-only" for="chat-message">Message</label>
                <textarea id="chat-message" v-model="draft" rows="2" maxlength="3000" class="w-full resize-none rounded-xl border border-slate-200 px-3 py-2 text-xs outline-none focus:border-[#2563EB]" placeholder="Type a message…" @keydown.enter.exact.prevent="sendMessage"></textarea>
                <div class="mt-2 flex items-center justify-between">
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-slate-500 hover:text-[#2563EB]">
                        <Paperclip class="h-3.5 w-3.5" />
                        <span>{{ attachment?.name || 'Attach file' }}</span>
                        <input id="chat-attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only" @change="attachment = $event.target.files[0] || null" />
                    </label>
                    <button type="submit" :disabled="sending || !draft.trim()" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                        <Send class="h-3.5 w-3.5" />{{ sending ? 'Sending…' : 'Send' }}
                    </button>
                </div>
            </form>
            </section>
        </Teleport>
    </div>
</template>
