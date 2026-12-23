<script setup lang="ts">
import { computed, onMounted } from 'vue'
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
import type { Group } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

interface SchoolYearOption { id: number; name: string }
interface TeacherOption { id: number; first_name: string; last_name: string }

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    group: Group
    school_years: SchoolYearOption[]
    teachers: TeacherOption[]
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Grupos', href: route('school.groups.index', props.school.slug) },
        { label: props.group.display_name, href: route('school.groups.show', { school: props.school.slug, group: props.group.id }) },
        { label: 'Editar' },
    ])
})

const form = useForm({
    school_year_id: String(props.group.school_year_id),
    tutor_teacher_id: props.group.tutor_teacher_id ? String(props.group.tutor_teacher_id) : 'none',
    name: props.group.name,
    grade: props.group.grade ?? '',
    education_level: props.group.education_level ?? '',
    shift: props.group.shift,
    capacity: props.group.capacity ?? '' as number | '',
    status: props.group.status,
    notes: props.group.notes ?? '',
})

const teacherOptions = computed(() =>
    props.teachers.map((teacher) => ({
        value: String(teacher.id),
        label: `${teacher.first_name} ${teacher.last_name}`,
    }))
)

function submit() {
    form.transform((data) => ({
        ...data,
        tutor_teacher_id: data.tutor_teacher_id === 'none' ? null : data.tutor_teacher_id,
    })).put(route('school.groups.update', { school: props.school.slug, group: props.group.id }))
}
</script>

<template>
    <Head :title="`Editar ${group.display_name}`" />

    <div class="max-w-3xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.groups.show', { school: school.slug, group: group.id })"><ArrowLeft class="size-4" /></Link>
            </Button>
            <h1 class="text-2xl font-semibold tracking-tight">Editar grupo</h1>
        </div>

        <form class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="space-y-1.5 sm:col-span-2">
                <Label>Ciclo escolar *</Label>
                <Select v-model="form.school_year_id">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="year in school_years" :key="year.id" :value="String(year.id)">{{ year.name }}</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5"><Label>Grado</Label><Input v-model="form.grade" /></div>
            <div class="space-y-1.5"><Label>Grupo *</Label><Input v-model="form.name" /></div>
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
                <Label>Turno *</Label>
                <Select v-model="form.shift">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="morning">Matutino</SelectItem>
                        <SelectItem value="afternoon">Vespertino</SelectItem>
                        <SelectItem value="evening">Nocturno</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5"><Label>Capacidad</Label><Input v-model.number="form.capacity" type="number" min="1" max="100" /></div>
            <div class="space-y-1.5">
                <Label>Estado</Label>
                <Select v-model="form.status">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="active">Activo</SelectItem>
                        <SelectItem value="inactive">Inactivo</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5 sm:col-span-2">
                <Label>Docente tutor</Label>
                <Select v-model="form.tutor_teacher_id">
                    <SelectTrigger><SelectValue placeholder="Selecciona docente" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="none">Sin tutor</SelectItem>
                        <SelectItem v-for="teacher in teacherOptions" :key="teacher.value" :value="teacher.value">{{ teacher.label }}</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5 sm:col-span-2"><Label>Notas</Label><Textarea v-model="form.notes" rows="4" /></div>

            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                <Button type="button" variant="outline" as-child><Link :href="route('school.groups.show', { school: school.slug, group: group.id })">Cancelar</Link></Button>
                <Button type="submit" :disabled="form.processing"><Save class="size-4 mr-2" /> Guardar cambios</Button>
            </div>
        </form>
    </div>
</template>
