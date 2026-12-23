<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Pencil, Trash2 } from 'lucide-vue-next'
import type { Subject } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    subject: Subject
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Materias', href: route('school.subjects.index', props.school.slug) },
        { label: props.subject.name },
    ])
})

function removeSubject() {
    if (!confirm(`Eliminar la materia \"${props.subject.name}\"?`)) return
    router.delete(route('school.subjects.destroy', { school: props.school.slug, subject: props.subject.id }))
}
</script>

<template>
    <Head :title="subject.name" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ subject.name }}</h1>
                <p class="text-sm text-muted-foreground">Clave: {{ subject.code ?? '—' }}</p>
            </div>
            <div class="flex gap-2">
                <Button v-if="$can('planning')" variant="outline" as-child>
                    <Link :href="route('school.subjects.edit', { school: school.slug, subject: subject.id })"><Pencil class="size-4 mr-2" /> Editar</Link>
                </Button>
                <Button v-if="$can('planning')" variant="destructive" @click="removeSubject"><Trash2 class="size-4 mr-2" /> Eliminar</Button>
            </div>
        </div>

        <Card>
            <CardHeader><CardTitle>Informacion de la materia</CardTitle></CardHeader>
            <CardContent class="space-y-2 text-sm">
                <p><span class="text-muted-foreground">Estado:</span> <Badge :variant="subject.status === 'active' ? 'default' : 'secondary'">{{ $label(subject.status) }}</Badge></p>
                <p><span class="text-muted-foreground">Nivel:</span> {{ subject.education_level ?? '—' }}</p>
                <p><span class="text-muted-foreground">Horas por semana:</span> {{ subject.weekly_hours }}</p>
                <p><span class="text-muted-foreground">Docentes asignados:</span> {{ subject.teachers_count ?? 0 }}</p>
                <p><span class="text-muted-foreground">Grupos asignados:</span> {{ subject.groups_count ?? 0 }}</p>
                <p><span class="text-muted-foreground">Descripcion:</span> {{ subject.description ?? '—' }}</p>
            </CardContent>
        </Card>
    </div>
</template>
