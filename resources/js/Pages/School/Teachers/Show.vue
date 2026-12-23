<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Pencil, Trash2 } from 'lucide-vue-next'
import type { Teacher } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    teacher: Teacher
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Docentes', href: route('school.teachers.index', props.school.slug) },
        { label: props.teacher.full_name },
    ])
})

function removeTeacher() {
    if (!confirm(`Eliminar al docente \"${props.teacher.full_name}\"?`)) return
    router.delete(route('school.teachers.destroy', { school: props.school.slug, teacher: props.teacher.id }))
}

const contractLabel = computed(() => {
    const map: Record<string, string> = {
        base: 'Base',
        interino: 'Interino',
        'hora-clase': 'Hora-clase',
    }

    return map[props.teacher.contract_type] ?? props.teacher.contract_type
})

function initials(name: string | null | undefined): string {
    if (!name) return 'DC'
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map(w => w[0])
        .join('')
        .toUpperCase()
}
</script>

<template>
    <Head :title="teacher.full_name" />

    <div class="space-y-6">
        <div class="flex items-start justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-4">
                <!-- Avatar nativo -->
                <div class="size-16 rounded-xl overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                    <img
                        v-if="teacher.photo_url"
                        :src="teacher.photo_url"
                        :alt="teacher.full_name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="size-full rounded-xl bg-primary/10 text-primary font-semibold flex items-center justify-center"
                    >
                        {{ initials(teacher.full_name) }}
                    </div>
                </div>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">{{ teacher.full_name }}</h1>
                    <p class="text-sm text-muted-foreground">{{ teacher.specialty ?? 'Sin especialidad' }}</p>
                    <div class="flex gap-2 mt-2">
                        <Badge :variant="teacher.status === 'active' ? 'default' : (teacher.status === 'withdrawn' ? 'destructive' : 'secondary')">{{ $label(teacher.status) }}</Badge>
                        <Badge variant="outline">{{ contractLabel }}</Badge>
                    </div>
                </div>
            </div>
            <div class="flex gap-2">
                <Button v-if="$can('enrollment')" variant="outline" as-child>
                    <Link :href="route('school.teachers.edit', { school: school.slug, teacher: teacher.id })"><Pencil class="size-4 mr-2" /> Editar</Link>
                </Button>
                <Button v-if="$can('enrollment')" variant="destructive" @click="removeTeacher"><Trash2 class="size-4 mr-2" /> Eliminar</Button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <Card>
                <CardHeader><CardTitle>Identidad</CardTitle></CardHeader>
                <CardContent class="space-y-2 text-sm">
                    <p><span class="text-muted-foreground">RFC:</span> {{ teacher.rfc ?? '—' }}</p>
                    <p><span class="text-muted-foreground">CURP:</span> {{ teacher.curp ?? '—' }}</p>
                    <p><span class="text-muted-foreground">Niveles:</span> {{ teacher.education_levels?.join(', ') || '—' }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Contacto</CardTitle></CardHeader>
                <CardContent class="space-y-2 text-sm">
                    <p><span class="text-muted-foreground">Email:</span> {{ teacher.email ?? '—' }}</p>
                    <p><span class="text-muted-foreground">Telefono:</span> {{ teacher.phone ?? '—' }}</p>
                    <p><span class="text-muted-foreground">Direccion:</span> {{ teacher.address ?? '—' }}</p>
                    <p><span class="text-muted-foreground">Ciudad/Estado:</span> {{ [teacher.city, teacher.state].filter(Boolean).join(', ') || '—' }}</p>
                </CardContent>
            </Card>

            <Card class="md:col-span-2" v-if="teacher.notes">
                <CardHeader><CardTitle>Notas</CardTitle></CardHeader>
                <CardContent><p class="text-sm whitespace-pre-line">{{ teacher.notes }}</p></CardContent>
            </Card>
        </div>
    </div>
</template>
