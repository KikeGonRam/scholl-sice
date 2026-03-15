<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import Pagination from '@/Components/UI/Pagination.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Textarea } from '@/components/ui/textarea'

defineOptions({ layout: StudentLayout })

const page = usePage()
const me = computed(() => (page.props.auth as any)?.user)

const props = defineProps<{
    thread: any
    messages: {
        data: any[]
        prev_page_url?: string | null
        next_page_url?: string | null
    }
    participants: any[]
}>()

const form = useForm({ body: '' })

function sendReply(): void {
    form.post(route('student.messages.reply', props.thread.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    })
}

function senderName(senderId: number): string {
    return props.participants.find((p) => p.id === senderId)?.name ?? 'Usuario'
}
</script>

<template>
    <Head :title="`Mensaje - ${thread.subject}`" />

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold">{{ thread.subject }}</h1>
            <Button variant="outline" as-child>
                <Link :href="route('student.messages.index')">Volver</Link>
            </Button>
        </div>

        <Card>
            <CardHeader><CardTitle>Conversación</CardTitle></CardHeader>
            <CardContent class="space-y-3 max-h-[60vh] overflow-y-auto">
                <div
                    v-for="message in messages.data"
                    :key="message.id"
                    class="flex"
                    :class="message.sender_id === me?.id ? 'justify-end' : 'justify-start'"
                >
                    <div
                        class="max-w-[85%] rounded-2xl px-3 py-2 text-sm"
                        :class="message.sender_id === me?.id
                            ? 'bg-indigo-600 text-white'
                            : 'bg-muted text-foreground'"
                    >
                        <p class="text-[11px] opacity-75 mb-1">{{ senderName(message.sender_id) }}</p>
                        <p class="whitespace-pre-line">{{ message.body }}</p>
                        <p class="text-[10px] opacity-70 mt-1">{{ message.created_at }}</p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Pagination
            :previous-page-url="messages.prev_page_url"
            :next-page-url="messages.next_page_url"
        />

        <Card>
            <CardContent class="pt-4 space-y-2">
                <Textarea v-model="form.body" rows="4" maxlength="5000" placeholder="Escribe tu respuesta..." />
                <div class="flex justify-end">
                    <Button :disabled="form.processing" @click="sendReply">Enviar</Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
