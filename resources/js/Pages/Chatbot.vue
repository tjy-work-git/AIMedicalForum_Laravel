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
                            <p class="break-words">{{ chat?.description }}</p>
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
                <Textarea v-model="chatForm.description" class="w-full" rows="1" autoResize
                    placeholder="Ask something..." />
            </form>
        </template>
        <template #footer>
            <div class="flex flex-row">
                <p class="text-center w-full">AI Chatbot may make mistakes. Powered by OpenAI.</p>
                <Button class="justify-end" type="submit" form="chat-form"
                    :disabled="isLoading || chatForm.description === null" :loading="isLoading">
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

// Primevue
import Badge from 'primevue/badge'
import Button from 'primevue/button'
import Card from 'primevue/card'
import Textarea from 'primevue/textarea'
import ProgressSpinner from 'primevue/progressspinner'

// Primevue Icons
import Comment from '@primeicons/vue/comment'
import Sparkles from '@primeicons/vue/sparkles'
import { ChartScatter } from '@primeicons/vue'

const isLoading = ref(false)
const chats = ref([]) // used to hold replies between user and chatbot in order
const props = defineProps({ reply: Object })

const chatForm = useForm({
    description: null,
    source: 'user',
})

const onSubmit = async () => {
    isLoading.value = true
    chats.value.push({
        description: chatForm.description,
        source: chatForm.source,
    })
    chatForm.reset('description')
    try {
        const response = await fetch('/chatbot/request', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify(chatForm.data())
        })

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`)
        }

        const data = await response.json()
        chats.value.push({
            description: data.description,
            source: data.source,
        })
    } catch (error) {
        console.error('Fetch request failed:', error)
    } finally {
        isLoading.value = false
    }
}
</script>

<style scoped>
.summary-content :deep(h3) {
    margin: 1rem 0 0.5rem;
    font-size: 1.125rem;
    font-weight: 700;
}

.summary-content :deep(p) {
    margin: 0 0 0.875rem;
    line-height: 1.6;
}

.summary-content :deep(ul),
.summary-content :deep(ol) {
    margin: 0 0 0.875rem;
    padding-left: 1.5rem;
}

.summary-content :deep(li) {
    margin: 0.25rem 0;
    line-height: 1.6;
}
</style>