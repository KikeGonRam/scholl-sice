<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import { ArrowLeft, Save } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{ school: { id: number; name: string; slug: string } }>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Materias', href: route('school.subjects.index', props.school.slug) },
        { label: 'Nueva materia' },
    ])
})

const form = useForm({
    name: '',
    code: '',
    education_level: '',
    weekly_hours: 1,
    description: '',
})

function submit() {
    form.post(route('school.subjects.store', props.school.slug))
}
</script>

<template>
    <Head title="Nueva materia" />

    <div class="max-w-3xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.subjects.index', school.slug)"><ArrowLeft class="size-4" /></Link>
            </Button>
            <h1 class="text-2xl font-semibold tracking-tight">Nueva materia</h1>
        </div>

        <form class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="space-y-1.5 sm:col-span-2"><Label>Nombre *</Label><Input v-model="form.name" /></div>
            <div class="space-y-1.5"><Label>Clave</Label><Input v-model="form.code" /></div>
            <div class="space-y-1.5"><Label>Horas por semana</Label><Input v-model.number="form.weekly_hours" type="number" min="1" max="20" /></div>
            <div class="space-y-1.5 sm:col-span-2">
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
            <div class="space-y-1.5 sm:col-span-2"><Label>Descripcion</Label><Textarea v-model="form.description" rows="4" /></div>

            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                <Button type="button" variant="outline" as-child><Link :href="route('school.subjects.index', school.slug)">Cancelar</Link></Button>
                <Button type="submit" :disabled="form.processing"><Save class="size-4 mr-2" /> Guardar</Button>
            </div>
        </form>
    </div>
</template>
