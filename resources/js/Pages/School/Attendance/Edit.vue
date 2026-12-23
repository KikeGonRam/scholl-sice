<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select'
import { ArrowLeft, Save, Calendar, UserCheck, UserX, Clock, FileCheck } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import type { Student } from '@/types'
import { parseDate } from '@/lib/dates'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    groupSubject: {
        id: number
        group: { id: number; name: string; grade: string }
        subject: { id: number; name: string }
        teacher: { id: number; first_name: string; last_name: string } | null
    }
    students: Student[]
    periods: Array<{ id: number; name: string; number: number }>
    existingAttendance: Record<number, {
        id: number
        status: string
        notes: string | null
    }>
    selectedDate: string
    selectedPeriod: number | null
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Asistencias', href: route('school.attendance.index', props.school.slug) },
        { label: props.groupSubject.subject.name },
    ])
})

const selectedPeriod = ref(props.selectedPeriod?.toString() ?? '')
const selectedDate = ref(props.selectedDate)
const attendance = ref<Record<number, {
    status: string
    notes: string
}>>({})

// Inicializar asistencias
props.students.forEach(student => {
    const existing = props.existingAttendance[student.id]
    attendance.value[student.id] = {
        status: existing?.status ?? 'present',
        notes: existing?.notes ?? '',
    }
})

const attendanceDate = computed(() => {
    return parseDate(selectedDate.value).toLocaleDateString('es-MX', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
})

function getStatusIcon(status: string) {
    switch (status) {
        case 'present': return UserCheck
        case 'absent': return UserX
        case 'late': return Clock
        case 'justified': return FileCheck
        default: return UserCheck
    }
}

function getStatusColor(status: string): string {
    switch (status) {
        case 'present': return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200'
        case 'absent': return 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
        case 'late': return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'
        case 'justified': return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
        default: return 'bg-muted'
    }
}

function getStatusLabel(status: string): string {
    switch (status) {
        case 'present': return 'Presente'
        case 'absent': return 'Ausente'
        case 'late': return 'Retardo'
        case 'justified': return 'Justificado'
        default: return status
    }
}

function toggleStatus(studentId: number) {
    const statuses = ['present', 'absent', 'late', 'justified']
    const currentIndex = statuses.indexOf(attendance.value[studentId].status)
    const nextIndex = (currentIndex + 1) % statuses.length
    attendance.value[studentId].status = statuses[nextIndex]
}

function setSpecificStatus(studentId: number, status: string) {
    attendance.value[studentId].status = status
}

function saveAttendance() {
    const attendanceData = props.students.map(student => ({
        student_id: student.id,
        status: attendance.value[student.id].status,
        notes: attendance.value[student.id].notes || null,
    }))

    router.put(
        route('school.attendance.update', props.school.slug),
        {
            group_subject_id: props.groupSubject.id,
            period_id: selectedPeriod.value ? parseInt(selectedPeriod.value) : null,
            date: selectedDate.value,
            attendance: attendanceData,
        },
        {
            preserveScroll: true,
        }
    )
}

// Cada día tiene su propia captura: al cambiar se carga la que corresponde,
// para no guardar la asistencia en el día equivocado.
watch(selectedDate, (value) => {
    router.get(route('school.attendance.edit', props.school.slug), {
        group_subject_id: props.groupSubject.id,
        date: value,
        period_id: props.selectedPeriod ?? undefined,
    }, { preserveScroll: true, preserveState: false })
})

function goBack() {
    router.get(route('school.attendance.index', props.school.slug))
}

function getStats() {
    const stats = { present: 0, absent: 0, late: 0, justified: 0 }
    Object.values(attendance.value).forEach(a => {
        stats[a.status as keyof typeof stats]++
    })
    return stats
}

const stats = computed(getStats)
</script>

<template>
    <Head :title="`Asistencia - ${groupSubject.subject.name}`" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" @click="goBack">
                    <ArrowLeft class="size-5" />
                </Button>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ groupSubject.subject.name }}
                    </h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        {{ groupSubject.group.grade }}° "{{ groupSubject.group.name }}"
                    </p>
                </div>
            </div>
            <Button @click="saveAttendance">
                <Save class="size-4 mr-2" />
                Guardar Asistencia
            </Button>
        </div>

        <!-- Fecha y período -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base flex items-center gap-2">
                        <Calendar class="size-4" />
                        Fecha
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <input 
                        type="date" 
                        v-model="selectedDate"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    />
                    <p class="text-xs text-muted-foreground mt-2 first-letter:uppercase">{{ attendanceDate }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Período</CardTitle>
                </CardHeader>
                <CardContent>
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
                </CardContent>
            </Card>
        </div>

        <!-- Estadísticas rápidas -->
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Resumen del día</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-4 gap-4">
                    <div class="text-center p-3 rounded-lg bg-emerald-100 dark:bg-emerald-900">
                        <UserCheck class="mx-auto size-5 text-emerald-600 dark:text-emerald-400 mb-1" />
                        <div class="text-xl font-bold text-emerald-700 dark:text-emerald-300">
                            {{ stats.present }}
                        </div>
                        <div class="text-xs text-emerald-600 dark:text-emerald-400">Presentes</div>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-red-100 dark:bg-red-900">
                        <UserX class="mx-auto size-5 text-red-600 dark:text-red-400 mb-1" />
                        <div class="text-xl font-bold text-red-700 dark:text-red-300">
                            {{ stats.absent }}
                        </div>
                        <div class="text-xs text-red-600 dark:text-red-400">Ausentes</div>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-yellow-100 dark:bg-yellow-900">
                        <Clock class="mx-auto size-5 text-yellow-600 dark:text-yellow-400 mb-1" />
                        <div class="text-xl font-bold text-yellow-700 dark:text-yellow-300">
                            {{ stats.late }}
                        </div>
                        <div class="text-xs text-yellow-600 dark:text-yellow-400">Retardos</div>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-blue-100 dark:bg-blue-900">
                        <FileCheck class="mx-auto size-5 text-blue-600 dark:text-blue-400 mb-1" />
                        <div class="text-xl font-bold text-blue-700 dark:text-blue-300">
                            {{ stats.justified }}
                        </div>
                        <div class="text-xs text-blue-600 dark:text-blue-400">Justificados</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Lista de estudiantes -->
        <Card>
            <CardHeader>
                <div class="flex items-center justify-between">
                    <div>
                        <CardTitle>Estudiantes ({{ students.length }})</CardTitle>
                        <CardDescription>
                            Registra la asistencia de cada estudiante
                        </CardDescription>
                    </div>
                    <div class="flex gap-2">
                        <Button variant="outline" size="sm" @click="students.forEach(s => setSpecificStatus(s.id, 'present'))">
                            Marcar todos presentes
                        </Button>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <div class="space-y-3">
                    <div v-for="student in students" :key="student.id" 
                         class="flex items-center justify-between p-3 rounded-lg border hover:bg-muted/30">
                        <div class="flex-1">
                            <div class="font-medium">
                                {{ student.first_name }} {{ student.last_name }}
                            </div>
                            <div v-if="student.enrollment_number" class="text-xs text-muted-foreground">
                                {{ student.enrollment_number }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <!-- Botones de estado -->
                            <div class="flex gap-1">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :class="attendance[student.id].status === 'present' ? 'bg-emerald-100 border-emerald-300' : ''"
                                    @click="setSpecificStatus(student.id, 'present')"
                                    title="Presente"
                                >
                                    <UserCheck class="size-4 text-emerald-600" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :class="attendance[student.id].status === 'absent' ? 'bg-red-100 border-red-300' : ''"
                                    @click="setSpecificStatus(student.id, 'absent')"
                                    title="Ausente"
                                >
                                    <UserX class="size-4 text-red-600" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :class="attendance[student.id].status === 'late' ? 'bg-yellow-100 border-yellow-300' : ''"
                                    @click="setSpecificStatus(student.id, 'late')"
                                    title="Retardo"
                                >
                                    <Clock class="size-4 text-yellow-600" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :class="attendance[student.id].status === 'justified' ? 'bg-blue-100 border-blue-300' : ''"
                                    @click="setSpecificStatus(student.id, 'justified')"
                                    title="Justificado"
                                >
                                    <FileCheck class="size-4 text-blue-600" />
                                </Button>
                            </div>

                            <!-- Badge de estado -->
                            <Badge :class="getStatusColor(attendance[student.id].status)">
                                {{ getStatusLabel(attendance[student.id].status) }}
                            </Badge>
                        </div>

                        <!-- Notas -->
                        <div class="w-48">
                            <Textarea 
                                v-model="attendance[student.id].notes"
                                placeholder="Notas opcionales..."
                                rows="1"
                                class="min-h-[38px] text-xs"
                            />
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
