<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Pencil, Trash2 } from 'lucide-vue-next'
import type { Group } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    group: Group
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Grupos', href: route('school.groups.index', props.school.slug) },
        { label: props.group.display_name },
    ])
})

function removeGroup() {
    if (!confirm(`Eliminar el grupo \"${props.group.display_name}\"?`)) return
    router.delete(route('school.groups.destroy', { school: props.school.slug, group: props.group.id }))
}
</script>

<template>
    <Head :title="group.display_name" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ group.display_name }}</h1>
                <p class="text-sm text-muted-foreground">{{ group.school_year_name ?? 'Sin ciclo asignado' }}</p>
            </div>
            <div class="flex gap-2">
                <Button v-if="$can('enrollment')" variant="outline" as-child>
                    <Link :href="route('school.groups.edit', { school: school.slug, group: group.id })"><Pencil class="size-4 mr-2" /> Editar</Link>
                </Button>
                <Button v-if="$can('enrollment')" variant="destructive" @click="removeGroup"><Trash2 class="size-4 mr-2" /> Eliminar</Button>
            </div>
        </div>

        <Card>
            <CardHeader><CardTitle>Informacion del grupo</CardTitle></CardHeader>
            <CardContent class="space-y-2 text-sm">
                <p><span class="text-muted-foreground">Estado:</span> <Badge :variant="group.status === 'active' ? 'default' : 'secondary'">{{ $label(group.status) }}</Badge></p>
                <p><span class="text-muted-foreground">Nivel:</span> {{ group.education_level ?? '—' }}</p>
                <p><span class="text-muted-foreground">Turno:</span> {{ $label(group.shift) }}</p>
                <p><span class="text-muted-foreground">Capacidad:</span> {{ group.capacity ?? '—' }}</p>
                <p><span class="text-muted-foreground">Tutor:</span> {{ group.tutor_name ?? '—' }}</p>
                <p><span class="text-muted-foreground">Alumnos:</span> {{ group.students_count ?? 0 }}</p>
                <p><span class="text-muted-foreground">Materias:</span> {{ group.subjects_count ?? 0 }}</p>
                <p><span class="text-muted-foreground">Notas:</span> {{ group.notes ?? '—' }}</p>
            </CardContent>
        </Card>
    </div>
</template>
