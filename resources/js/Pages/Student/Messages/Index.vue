<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import InputError from '@/Components/InputError.vue'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Badge } from '@/Components/ui/badge'
import {
    Dialog, DialogContent, DialogFooter,
    DialogHeader, DialogTitle,
} from '@/Components/ui/dialog'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: StudentLayout })

const page = usePage()
const me = computed(() => (page.props.auth as any)?.user)

const props = defineProps<{
    student: any
    threads: { data: any[]; links: any[]; last_page: number }
    teachers: any[]
}>()

const openNew = ref(false)

const form = useForm({
    recipient_user_id: '',
    subject: '',
    body: '',
})

function sendMessage(): void {
    form.post(route('student.messages.send'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
            openNew.value = false
        },
    })
}

function otherParticipantName(thread: any): string {
    const participants = thread.participants ?? []
    const other = participants.find((p: any) => p.id !== me.value?.id)
    return other?.name ?? 'Sin nombre'
}

function otherParticipantPhoto(thread: any): string {
    const participants = thread.participants ?? []
    const other = participants.find((p: any) => p.id !== me.value?.id)
    return other?.profile_photo_url ?? ''
}

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2).map((v) => v[0]).join('').toUpperCase()
}
</script>

<template>
    <Head title="Mensajes" />

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Mensajes</h1>
            <Button @click="openNew = true">Nuevo mensaje</Button>
        </div>

        <Dialog v-model:open="openNew">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Nuevo mensaje</DialogTitle>
                </DialogHeader>

                <div class="space-y-3">
                    <div class="space-y-1.5">
                        <Label for="recipient">Docente</Label>
                        <select
                            id="recipient"
                            v-model="form.recipient_user_id"
                            class="flex h-10 w-full items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>Selecciona docente</option>
                            <option
                                v-for="teacher in teachers"
                                :key="teacher.id"
                                :value="String(teacher.user_id)"
                            >
                                {{ teacher.first_name }} {{ teacher.last_name }} · {{ teacher.specialty ?? 'General' }}
                            </option>
                        </select>
                        <InputError :message="form.errors.recipient_user_id" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="subject">Asunto</Label>
                        <Input id="subject" v-model="form.subject" maxlength="200" />
                        <InputError :message="form.errors.subject" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="body">Mensaje</Label>
                        <Textarea id="body" v-model="form.body" rows="5" maxlength="5000" />
                        <InputError :message="form.errors.body" />
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="openNew = false">Cancelar</Button>
                    <Button :disabled="form.processing" @click="sendMessage">Enviar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <div class="space-y-2">
            <Card v-for="thread in threads.data" :key="thread.id" class="hover:border-indigo-300 transition-colors">
                <CardContent class="pt-4">
                    <Link :href="route('student.messages.show', thread.id)" class="flex items-center gap-3">
                        <!-- Avatar nativo -->
                        <div class="size-10 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                            <img
                                v-if="otherParticipantPhoto(thread)"
                                :src="otherParticipantPhoto(thread)"
                                :alt="otherParticipantName(thread)"
                                class="size-full object-cover"
                            />
                            <div
                                v-else
                                class="size-full rounded-full bg-primary/10 text-primary font-semibold flex items-center justify-center text-xs"
                            >
                                {{ initials(otherParticipantName(thread)) }}
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate">{{ thread.subject }}</p>
                            <p class="text-xs text-muted-foreground truncate">
                                {{ thread.latest_message?.body ?? 'Sin mensajes aún' }}
                            </p>
                        </div>
                        <Badge v-if="thread.unread_count > 0" class="bg-indigo-600 text-white">
                            {{ thread.unread_count }}
                        </Badge>
                    </Link>
                </CardContent>
            </Card>
        </div>
        <Pagination v-if="threads.last_page > 1" :links="threads.links" />
    </div>
</template>
