<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { formatScore, scoreColor } from '@/lib/grades'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { BookOpen, GraduationCap, School, TrendingUp } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { formatDate } from '@/lib/dates'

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
    scores: Record<number, Record<number, string | null>>
    periods: Array<{ id: number; name: string; number: number; start_date: string; end_date: string; status: string; grades_locked: boolean }>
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
                        <label for="filter-group" class="text-sm font-medium">Grupo</label>
                        <Select v-model="selectedGroup">
                            <SelectTrigger id="filter-group">
                                <SelectValue placeholder="Seleccionar grupo" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="group in groups" :key="group.id" :value="group.id.toString()">
                                    {{ group.grade }}° "{{ group.name }}" - {{ $label(group.education_level) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="groupSubjects.length > 0" class="space-y-2">
                        <label for="filter-subject" class="text-sm font-medium">Materia</label>
                        <Select v-model="selectedGroupSubject">
                            <SelectTrigger id="filter-subject">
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
                        <label for="filter-period" class="text-sm font-medium">Período</label>
                        <Select v-model="selectedPeriod">
                            <SelectTrigger id="filter-period">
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
                        <Button v-if="$can('gradesEdit')" @click="goToGrades" class="w-full">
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
            <Button v-if="$can('enrollment')" as-child class="mt-4">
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
                        {{ students.length }} estudiante{{ students.length !== 1 ? 's' : '' }} ·
                        {{ selectedPeriod ? 'calificación del periodo elegido' : 'promedio del ciclo' }}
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
                                        <span
                                            class="inline-block min-w-10 rounded px-2 py-1 font-semibold"
                                            :class="scoreColor(scores[student.id]?.[gs.id], gradingConfig?.max_score ?? 10)"
                                        >
                                            {{ formatScore(scores[student.id]?.[gs.id]) }}
                                        </span>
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
                        {{ formatDate(period.start_date) }} - {{ formatDate(period.end_date) }}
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
