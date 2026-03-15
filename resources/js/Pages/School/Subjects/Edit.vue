<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { ArrowLeft, Save } from 'lucide-vue-next'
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
        { label: props.subject.name, href: route('school.subjects.show', { school: props.school.slug, subject: props.subject.id }) },
        { label: 'Editar' },
    ])
})

const form = useForm({
    name: props.subject.name,
    code: props.subject.code ?? '',
    education_level: props.subject.education_level ?? '',
    weekly_hours: props.subject.weekly_hours,
    status: props.subject.status,
    description: props.subject.description ?? '',
})

function submit() {
    form.put(route('school.subjects.update', { school: props.school.slug, subject: props.subject.id }))
}
</script>

<template>
    <Head :title="`Editar ${subject.name}`" />

    <div class="max-w-3xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.subjects.show', { school: school.slug, subject: subject.id })"><ArrowLeft class="size-4" /></Link>
            </Button>
            <h1 class="text-2xl font-semibold tracking-tight">Editar materia</h1>
        </div>

        <form class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="space-y-1.5 sm:col-span-2"><Label>Nombre *</Label><Input v-model="form.name" /></div>
            <div class="space-y-1.5"><Label>Clave</Label><Input v-model="form.code" /></div>
            <div class="space-y-1.5"><Label>Horas por semana</Label><Input v-model.number="form.weekly_hours" type="number" min="1" max="20" /></div>
            <div class="space-y-1.5">
                <Label>Nivel educativo</Label>
                <Select v-model="form.education_level">
                    <SelectTrigger><SelectValue placeholder="Selecciona nivel" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="preescolar">Preescolar</SelectItem>
                        <SelectItem value="primaria">Primaria</SelectItem>
                        <SelectItem value="secundaria">Secundaria</SelectItem>
                        <SelectItem value="preparatoria">Preparatoria</SelectItem>
                        <SelectItem value="universidad">Universidad</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5">
                <Label>Estado</Label>
                <Select v-model="form.status">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="active">Activa</SelectItem>
                        <SelectItem value="inactive">Inactiva</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5 sm:col-span-2"><Label>Descripcion</Label><Textarea v-model="form.description" rows="4" /></div>

            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                <Button type="button" variant="outline" as-child><Link :href="route('school.subjects.show', { school: school.slug, subject: subject.id })">Cancelar</Link></Button>
                <Button type="submit" :disabled="form.processing"><Save class="size-4 mr-2" /> Guardar cambios</Button>
            </div>
        </form>
    </div>
</template>
