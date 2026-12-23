<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select'
import { Calendar, Users, UserCheck, UserX, Clock } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { toDateInput } from '@/lib/dates'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    groups: Array<{ id: number; name: string; grade: string; education_level: string }>
    students: Array<{ id: number; first_name: string; last_name: string }>
    periods: Array<{ id: number; name: string; number: number }>
    attendanceStats: Array<{
        student_id: number
        student_name: string
        total_days: number
        present: number
        absent: number
        percent: number
    }>
    selectedGroup: number | null
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Asistencias' },
    ])
})

const selectedGroup = ref(props.selectedGroup?.toString() ?? '')

watch(selectedGroup, () => {
    router.get(
        route('school.attendance.index', props.school.slug),
        {
            group_id: selectedGroup.value || undefined,
        },
        { preserveState: true, replace: true }
    )
})

const selectedGroupSubject = ref('')
const selectedDate = ref(toDateInput())

function goToAttendance() {
    if (selectedGroupSubject.value) {
        router.get(
            route('school.attendance.edit', props.school.slug),
            {
                group_subject_id: selectedGroupSubject.value,
                date: selectedDate.value,
            }
        )
    }
}

function getAttendanceColor(percent: number): string {
    if (percent >= 90) return 'text-emerald-600 dark:text-emerald-400'
    if (percent >= 80) return 'text-blue-600 dark:text-blue-400'
    if (percent >= 70) return 'text-yellow-600 dark:text-yellow-400'
    return 'text-red-600 dark:text-red-400'
}

function getAttendanceStatus(percent: number): string {
    if (percent >= 90) return 'Excelente'
    if (percent >= 80) return 'Buena'
    if (percent >= 70) return 'Regular'
    return 'Crítica'
}
</script>

<template>
    <Head title="Asistencias" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Asistencias</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Control de asistencias de alumnos
                </p>
            </div>
        </div>

        <!-- Filtros -->
        <Card>
            <CardHeader>
                <CardTitle>Filtros</CardTitle>
                <CardDescription>Selecciona un grupo para ver las asistencias</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="space-y-2">
                        <label class="text-sm font-medium">Grupo</label>
                        <Select v-model="selectedGroup">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar grupo" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="group in groups" :key="group.id" :value="group.id.toString()">
                                    {{ group.grade }}° "{{ group.name }}" - {{ $label(group.education_level) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium">Fecha</label>
                        <div class="relative">
                            <Calendar class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground" />
                            <input 
                                type="date" 
                                v-model="selectedDate"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 pl-9 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                        </div>
                    </div>

                    <div class="flex items-end">
                        <Button v-if="$can('attendanceEdit')" @click="goToAttendance" class="w-full" :disabled="!selectedGroup">
                            <Calendar class="size-4 mr-2" />
                            Registrar Asistencia
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Estadísticas generales -->
        <div v-if="attendanceStats.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total estudiantes</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ students.length }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Asistencia promedio</CardTitle>
                        <UserCheck class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ attendanceStats.length > 0 
                            ? (attendanceStats.reduce((acc, s) => acc + s.percent, 0) / attendanceStats.length).toFixed(1)
                            : 0 
                        }}%
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Con asistencia excelente</CardTitle>
                        <UserCheck class="size-4 text-emerald-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-emerald-600">
                        {{ attendanceStats.filter(s => s.percent >= 90).length }}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Con asistencia crítica</CardTitle>
                        <UserX class="size-4 text-red-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">
                        {{ attendanceStats.filter(s => s.percent < 70).length }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Lista de estudiantes -->
        <Card v-if="attendanceStats.length > 0">
            <CardHeader>
                <CardTitle>Estadísticas por Estudiante</CardTitle>
                <CardDescription>
                    {{ attendanceStats.length }} estudiante{{ attendanceStats.length !== 1 ? 's' : '' }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-muted/50">
                                <th class="px-4 py-3 text-left font-medium">Estudiante</th>
                                <th class="px-4 py-3 text-center font-medium">Días totales</th>
                                <th class="px-4 py-3 text-center font-medium">Presentes</th>
                                <th class="px-4 py-3 text-center font-medium">Faltas</th>
                                <th class="px-4 py-3 text-center font-medium">Asistencia</th>
                                <th class="px-4 py-3 text-center font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="stat in attendanceStats" :key="stat.student_id" class="border-b hover:bg-muted/30">
                                <td class="px-4 py-3 font-medium">{{ stat.student_name }}</td>
                                <td class="px-4 py-3 text-center">{{ stat.total_days }}</td>
                                <td class="px-4 py-3 text-center text-emerald-600">{{ stat.present }}</td>
                                <td class="px-4 py-3 text-center text-red-600">{{ stat.absent }}</td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <div class="w-24 bg-secondary rounded-full h-2 overflow-hidden">
                                            <div class="bg-primary h-full rounded-full" :style="{ width: stat.percent + '%' }"></div>
                                        </div>
                                        <span class="font-medium" :class="getAttendanceColor(stat.percent)">
                                            {{ stat.percent }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <Badge :variant="stat.percent >= 90 ? 'default' : stat.percent >= 80 ? 'secondary' : 'destructive'">
                                        {{ getAttendanceStatus(stat.percent) }}
                                    </Badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Sin datos -->
        <div v-if="groups.length === 0" class="rounded-lg border border-dashed p-8 text-center">
            <Users class="mx-auto size-12 text-muted-foreground" />
            <h3 class="mt-4 text-lg font-semibold">No hay grupos registrados</h3>
            <p class="text-muted-foreground mt-1">
                Crea grupos para poder registrar asistencias
            </p>
            <Button v-if="$can('enrollment')" as-child class="mt-4">
                <Link :href="route('school.groups.create', school.slug)">
                    Crear primer grupo
                </Link>
            </Button>
        </div>
    </div>
</template>
