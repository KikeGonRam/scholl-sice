<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { ArrowLeft, Calendar, Download, Printer } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    student: {
        id: number
        first_name: string
        last_name: string
        enrollment_number?: string
        grade?: string
        group?: string
    }
    attendances: Array<{
        id: number
        date: string
        status: string
        notes: string | null
        group?: { name: string }
        groupSubject?: { subject: { name: string } }
        period?: { name: string }
    }>
    periods: Array<{ id: number; name: string; number: number }>
    statsByPeriod: Array<{
        period_id: number
        period_name: string
        total: number
        present: number
        absent: number
        percent: number
    }>
    schoolYear: { id: number; name: string } | null
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Asistencias', href: route('school.attendance.index', props.school.slug) },
        { label: 'Reporte' },
    ])
})

function printReport() {
    window.print()
}

function getStatusBadgeVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (status) {
        case 'present': return 'default'
        case 'absent': return 'destructive'
        case 'late': return 'secondary'
        case 'justified': return 'outline'
        default: return 'secondary'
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

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('es-ES', {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    })
}

function getPercentColor(percent: number): string {
    if (percent >= 90) return 'text-emerald-600 dark:text-emerald-400'
    if (percent >= 80) return 'text-blue-600 dark:text-blue-400'
    if (percent >= 70) return 'text-yellow-600 dark:text-yellow-400'
    return 'text-red-600 dark:text-red-400'
}
</script>

<template>
    <Head :title="`Reporte de Asistencia - ${student.first_name} ${student.last_name}`" />

    <div class="space-y-6 print:p-0">
        <!-- Header con acciones -->
        <div class="flex items-center justify-between print:hidden">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" @click="router.back()">
                    <ArrowLeft class="size-5" />
                </Button>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Reporte de Asistencias</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        {{ student.first_name }} {{ student.last_name }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="printReport">
                    <Printer class="size-4 mr-2" />
                    Imprimir
                </Button>
                <Button variant="outline">
                    <Download class="size-4 mr-2" />
                    Descargar PDF
                </Button>
            </div>
        </div>

        <!-- Información del alumno -->
        <Card class="print:border-0 print:shadow-none">
            <CardHeader>
                <CardTitle>Información del Alumno</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-sm text-muted-foreground">Nombre</div>
                        <div class="font-medium">{{ student.first_name }} {{ student.last_name }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-muted-foreground">Matrícula</div>
                        <div class="font-medium">{{ student.enrollment_number || 'N/A' }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-muted-foreground">Grado y Grupo</div>
                        <div class="font-medium">{{ student.grade }}° "{{ student.group }}"</div>
                    </div>
                    <div>
                        <div class="text-sm text-muted-foreground">Ciclo Escolar</div>
                        <div class="font-medium">{{ schoolYear?.name || 'N/A' }}</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Estadísticas por período -->
        <Card class="print:border-0 print:shadow-none">
            <CardHeader>
                <CardTitle>Estadísticas por Período</CardTitle>
                <CardDescription>
                    Resumen de asistencias por período escolar
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-4">
                    <div v-for="stat in statsByPeriod" :key="stat.period_id" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-medium">{{ stat.period_name }}</span>
                            <span class="text-sm" :class="getPercentColor(stat.percent)">
                                {{ stat.percent }}% asistencia
                            </span>
                        </div>
                        <div class="w-full bg-secondary rounded-full h-2 overflow-hidden">
                            <div class="bg-primary h-full rounded-full" :style="{ width: stat.percent + '%' }"></div>
                        </div>
                        <div class="grid grid-cols-4 gap-2 text-xs">
                            <div class="text-center">
                                <span class="text-muted-foreground">Total días:</span>
                                <span class="font-medium ml-1">{{ stat.total }}</span>
                            </div>
                            <div class="text-center text-emerald-600">
                                <span class="text-muted-foreground">Presentes:</span>
                                <span class="font-medium ml-1">{{ stat.present }}</span>
                            </div>
                            <div class="text-center text-red-600">
                                <span class="text-muted-foreground">Faltas:</span>
                                <span class="font-medium ml-1">{{ stat.absent }}</span>
                            </div>
                            <div class="text-center">
                                <span class="text-muted-foreground">Justificadas:</span>
                                <span class="font-medium ml-1">{{ stat.total - stat.present - stat.absent }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Historial de asistencias -->
        <Card class="print:border-0 print:shadow-none">
            <CardHeader>
                <CardTitle>Historial Detallado</CardTitle>
                <CardDescription>
                    {{ attendances.length }} registro{{ attendances.length !== 1 ? 's' : '' }} de asistencia
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-muted/50">
                                <th class="px-4 py-3 text-left font-medium">Fecha</th>
                                <th class="px-4 py-3 text-left font-medium">Materia/Grupo</th>
                                <th class="px-4 py-3 text-center font-medium">Estado</th>
                                <th class="px-4 py-3 text-left font-medium">Notas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="attendance in attendances" :key="attendance.id" class="border-b">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <Calendar class="size-4 text-muted-foreground" />
                                        {{ formatDate(attendance.date) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ attendance.groupSubject?.subject.name || attendance.group?.name || 'General' }}
                                    </div>
                                    <div v-if="attendance.period" class="text-xs text-muted-foreground">
                                        {{ attendance.period.name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <Badge :variant="getStatusBadgeVariant(attendance.status)">
                                        {{ getStatusLabel(attendance.status) }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ attendance.notes || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Alertas -->
        <Card v-if="statsByPeriod.some(s => s.percent < 70)" class="print:border-0 print:shadow-none">
            <CardHeader>
                <CardTitle class="text-red-600 flex items-center gap-2">
                    ⚠️ Alertas de Asistencia
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div class="space-y-2">
                    <p class="text-sm text-muted-foreground">
                        El siguiente alumno tiene períodos con asistencia crítica:
                    </p>
                    <ul class="list-disc list-inside text-sm">
                        <li v-for="stat in statsByPeriod.filter(s => s.percent < 70)" :key="stat.period_id">
                            <span class="font-medium">{{ stat.period_name }}:</span>
                            {{ stat.percent }}% de asistencia ({{ stat.absent }} faltas)
                        </li>
                    </ul>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<style>
@media print {
    body {
        background: white !important;
    }
    .print\\:hidden {
        display: none !important;
    }
    .print\\:p-0 {
        padding: 0 !important;
    }
    .print\\:border-0 {
        border: 0 !important;
        box-shadow: none !important;
    }
}
</style>
