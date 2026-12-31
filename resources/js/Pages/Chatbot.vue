<template>
    <!-- Main template -->
    <template v-if="chats.length === 0">
        <div class="flex flex-col gap-4 justify-center items-center min-h-[calc(100vh-16rem)]">
            <p class="text-2xl">Start a conversation with our agent here</p>
        </div>
    </template>

    <template v-else>
        <div class="pb-[100px]">
            <div v-for="(chat, index) in chats" :key="index" class="flex w-full mb-2" :class="{ 'justify-end': chat?.source === 'user', }">
                <Card class="border w-fit max-w-[75%]">
                    <template #content>
                        <div class="flex flex-col" :class="{ 'items-end': chat?.source === 'user', }">
                            <p class="font-semibold">{{ chat?.source === 'user' ? 'You' : 'Agent' }}</p>
                            <div v-if="chat?.source === 'agent'" class="chat-response break-words"
                                v-html="renderMarkdown(chat.reply)"></div>
                            <p v-else class="break-words">{{ chat?.reply }}</p>
                        </div>
                    </template>
                </Card>
            </div>

            <!-- Loading for agent response -->
            <Card class="border w-fit max-w-[75%]" v-if="isLoading">
                <template #content>
                    <ProgressSpinner style="width: 10px; height: 10px" strokeWidth="8" />
                </template>
            </Card>
        </div>
    </template>

    <!-- Chat dialog -->
    <Card class="fixed left-1/2 -translate-x-1/2 bottom-5 w-full border max-w-[50%]">
        <template #content>
            <form id="chat-form" @submit.prevent="onSubmit()">
                <Textarea v-model="chatForm.reply" class="w-full" rows="1" autoResize
                    placeholder="Ask something..." />
            </form>
        </template>
        <template #footer>
            <div class="flex flex-row">
                <p class="text-center w-full">AI Chatbot may make mistakes. Powered by OpenAI.</p>
                <Button class="justify-end" type="submit" form="chat-form"
                    :disabled="isLoading || chatForm.reply === null" :loading="isLoading">
                    <Comment />
                </Button>
            </div>
        </template>
    </Card>
</template>

<script setup>
// Libraries
import { ref } from 'vue'
import { useForm, } from '@inertiajs/vue3'
import DOMPurify from 'dompurify'
import { marked } from 'marked'
import '/resources/css/markdown.css'

// Primevue
import Button from 'primevue/button'
import Card from 'primevue/card'
import Textarea from 'primevue/textarea'
import ProgressSpinner from 'primevue/progressspinner'

// Primevue Icons
import Comment from '@primeicons/vue/comment'

const isLoading = ref(false)
const chats = ref([]) // used to hold replies between user and chatbot in order
const props = defineProps({ reply: Object })

const renderMarkdown = (content) => DOMPurify.sanitize(marked.parse(content ?? '', { async: false }))

const chatForm = useForm({
    reply: null,
})

const onSubmit = async () => {
    isLoading.value = true
    const reply = chatForm.reply
    chats.value.push({
        reply,
        source: 'user',
    })
    const messages = chats.value.map((chat) => ({
        role: chat.source === 'user' ? 'user' : 'assistant',
        content: chat.reply,
    }))
    chatForm.reset('reply')
    try {
        const response = await fetch('/chatbot/request', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({ messages })
        })

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`)
        }

        const data = await response.json()
        chats.value.push({
            reply: data.reply,
            source: data.source,
        })
    } catch (error) {
        console.error('Fetch request failed:', error)
    } finally {
        isLoading.value = false
    }
}
</script>