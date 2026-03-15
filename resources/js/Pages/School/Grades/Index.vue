<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { BookOpen, GraduationCap, School, TrendingUp } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    groups: Array<{ id: number; name: string; grade: string; education_level: string }>
    groupSubjects: Array<{
        id: number
        subject: { id: number; name: string; code?: string }
        teacher: { id: number; first_name: string; last_name: string } | null
    }>
    students: Array<{ id: number; first_name: string; last_name: string; enrollment_number?: string }>
    periods: Array<{ id: number; name: string; number: number; start_date: string; end_date: string }>
    gradingConfig: { scale_type: string; min_score: number; max_score: number } | null
    selectedGroup: number | null
    selectedSubject: number | null
    selectedPeriod: number | null
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Calificaciones' },
    ])
})

const selectedGroup = ref(props.selectedGroup?.toString() ?? '')
const selectedSubject = ref(props.selectedSubject?.toString() ?? '')
const selectedPeriod = ref(props.selectedPeriod?.toString() ?? '')

watch([selectedGroup, selectedSubject, selectedPeriod], () => {
    router.get(
        route('school.grades.index', props.school.slug),
        {
            group_id: selectedGroup.value || undefined,
            subject_id: selectedSubject.value || undefined,
            period_id: selectedPeriod.value || undefined,
        },
        { preserveState: true, replace: true }
    )
})

const selectedGroupSubject = ref('')

function goToGrades() {
    if (selectedGroupSubject.value) {
        router.get(
            route('school.grades.edit', props.school.slug),
            {
                group_subject_id: selectedGroupSubject.value,
                period_id: selectedPeriod.value || undefined,
            }
        )
    }
}
</script>

<template>
    <Head title="Calificaciones" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Calificaciones</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Gestiona las calificaciones de tus alumnos
                </p>
            </div>
        </div>

        <!-- Filtros -->
        <Card>
            <CardHeader>
                <CardTitle>Filtros</CardTitle>
                <CardDescription>Selecciona un grupo para comenzar</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div class="space-y-2">
                        <label class="text-sm font-medium">Grupo</label>
                        <Select v-model="selectedGroup">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar grupo" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="group in groups" :key="group.id" :value="group.id.toString()">
                                    {{ group.grade }}° "{{ group.name }}" - {{ group.education_level }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="groupSubjects.length > 0" class="space-y-2">
                        <label class="text-sm font-medium">Materia</label>
                        <Select v-model="selectedGroupSubject">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar materia" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="gs in groupSubjects" :key="gs.id" :value="gs.id.toString()">
                                    {{ gs.subject.name }} ({{ gs.teacher?.first_name }} {{ gs.teacher?.last_name }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="periods.length > 0" class="space-y-2">
                        <label class="text-sm font-medium">Período</label>
                        <Select v-model="selectedPeriod">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar período" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="period in periods" :key="period.id" :value="period.id.toString()">
                                    {{ period.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="selectedGroupSubject" class="flex items-end">
                        <Button @click="goToGrades" class="w-full">
                            <GraduationCap class="size-4 mr-2" />
                            Gestionar Calificaciones
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Información -->
        <div v-if="groups.length === 0" class="rounded-lg border border-dashed p-8 text-center">
            <BookOpen class="mx-auto size-12 text-muted-foreground" />
            <h3 class="mt-4 text-lg font-semibold">No hay grupos registrados</h3>
            <p class="text-muted-foreground mt-1">
                Crea grupos para poder gestionar las calificaciones
            </p>
            <Button as-child class="mt-4">
                <Link :href="route('school.groups.create', school.slug)">
                    Crear primer grupo
                </Link>
            </Button>
        </div>

        <!-- Lista de estudiantes con calificaciones -->
        <div v-if="students.length > 0 && groupSubjects.length > 0">
            <Card>
                <CardHeader>
                    <CardTitle>Estudiantes del grupo</CardTitle>
                    <CardDescription>
                        {{ students.length }} estudiante{{ students.length !== 1 ? 's' : '' }}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="relative overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs uppercase bg-muted/50">
                                <tr>
                                    <th class="px-4 py-3">Estudiante</th>
                                    <th v-for="gs in groupSubjects" :key="gs.id" class="px-4 py-3 text-center">
                                        {{ gs.subject.name }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="student in students" :key="student.id" class="border-b hover:bg-muted/30">
                                    <td class="px-4 py-3 font-medium">
                                        {{ student.first_name }} {{ student.last_name }}
                                        <span v-if="student.enrollment_number" class="text-xs text-muted-foreground block">
                                            {{ student.enrollment_number }}
                                        </span>
                                    </td>
                                    <td v-for="gs in groupSubjects" :key="gs.id" class="px-4 py-3 text-center">
                                        <Badge variant="secondary">-</Badge>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Períodos -->
        <div v-if="periods.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Card v-for="period in periods" :key="period.id">
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">{{ period.name }}</CardTitle>
                    <CardDescription>
                        {{ new Date(period.start_date).toLocaleDateString() }} - {{ new Date(period.end_date).toLocaleDateString() }}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="flex items-center justify-between">
                        <Badge :variant="period.status === 'active' ? 'default' : 'secondary'">
                            {{ period.status === 'active' ? 'Activo' : 'Inactivo' }}
                        </Badge>
                        <Badge v-if="period.grades_locked" variant="destructive">
                            Cerrado
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
