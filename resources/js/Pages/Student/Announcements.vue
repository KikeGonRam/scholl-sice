<script setup lang="ts">
import { ref } from 'vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

defineOptions({ layout: StudentLayout })

const page = usePage()

const props = defineProps<{
    student: any
    announcements: { data: any[]; links?: any[] }
}>()

const expanded = ref<number[]>([])

function toggle(id: number): void {
    expanded.value = expanded.value.includes(id)
        ? expanded.value.filter((item) => item !== id)
        : [...expanded.value, id]
}

function acknowledged(announcement: any): void {
    const school = (page.props.currentSchool as any)?.slug
    if (!school) return

    useForm({}).post(route('school.announcements.acknowledge', {
        school,
        announcement: announcement.id,
    }))
}
</script>

<template>
    <Head title="Comunicados" />

    <div class="space-y-3">
        <Card v-for="announcement in announcements.data" :key="announcement.id">
            <CardHeader>
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            v-if="!announcement.read_at"
                            class="size-2.5 rounded-full bg-blue-500"
                        />
                        <CardTitle class="text-base">{{ announcement.title }}</CardTitle>
                    </div>
                    <Badge variant="secondary">{{ announcement.audience_label ?? announcement.audience }}</Badge>
                </div>
                <p class="text-xs text-muted-foreground">{{ announcement.published_at ?? announcement.created_at }}</p>
            </CardHeader>

            <CardContent class="space-y-3">
                <p class="text-sm whitespace-pre-line" :class="expanded.includes(announcement.id) ? '' : 'line-clamp-3'">
                    {{ announcement.body }}
                </p>

                <Button variant="ghost" size="sm" @click="toggle(announcement.id)">
                    {{ expanded.includes(announcement.id) ? 'Ver menos' : 'Ver más' }}
                </Button>

                <div v-if="announcement.attachments?.length" class="space-y-1">
                    <p class="text-xs text-muted-foreground">Adjuntos</p>
                    <a
                        v-for="file in announcement.attachments"
                        :key="file.id"
                        :href="file.url"
                        class="block text-sm text-indigo-600 hover:underline"
                        target="_blank"
                    >
                        {{ file.original_name ?? file.name ?? 'Descargar archivo' }}
                    </a>
                </div>

                <Button
                    v-if="announcement.requires_acknowledgment"
                    variant="outline"
                    size="sm"
                    @click="acknowledged(announcement)"
                >
                    Confirmar lectura
                </Button>
            </CardContent>
        </Card>
    </div>
</template>
