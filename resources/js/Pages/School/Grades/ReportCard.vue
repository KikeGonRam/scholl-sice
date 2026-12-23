<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { formatScore, scoreColor } from '@/lib/grades'
import { ArrowLeft, Download, Printer } from 'lucide-vue-next'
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
        education_level?: string
    }
    finalGrades: Array<{
        id: number
        group_subject_id: number
        group_subject: {
            id: number
            subject: { id: number; name: string; code?: string }
            group: { id: number; name: string; grade: string }
        }
        average_score: number | null
        literal_grade: string | null
        is_approved: boolean
    }>
    periods: Array<{ id: number; name: string; number: number }>
    periodGrades: Record<number, Array<{
        id: number
        group_subject_id: number
        final_score: number | null
        literal_grade: string | null
        is_approved: boolean
    }>>
    gradingConfig: { scale_type: string; min_score: number; max_score: number } | null
    schoolYear: { id: number; name: string; start_date: string; end_date: string } | null
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Calificaciones', href: route('school.grades.index', props.school.slug) },
        { label: 'Boleta' },
    ])
})

function printReport() {
    window.print()
}

const maxScore = Number(props.gradingConfig?.max_score ?? 10)

const average = computed(() => {
    const scores = props.finalGrades
        .filter((grade) => grade.average_score !== null)
        .map((grade) => Number(grade.average_score))

    return scores.length ? scores.reduce((sum, score) => sum + score, 0) / scores.length : null
})

function periodScore(periodId: number, groupSubjectId: number): number | null {
    return props.periodGrades[periodId]
        ?.find((grade) => grade.group_subject_id === groupSubjectId)?.final_score ?? null
}
</script>

<template>
    <Head :title="`Boleta - ${student.first_name} ${student.last_name}`" />

    <div class="space-y-6 print:p-0">
        <!-- Header con acciones -->
        <div class="flex items-center justify-between print:hidden">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" @click="router.get(route('school.grades.index', school.slug))">
                    <ArrowLeft class="size-5" />
                </Button>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Boleta de Calificaciones</h1>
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
                <Button variant="outline" as-child>
                    <a :href="route('school.reports.report-card.pdf', [school.slug, student.id])">
                        <Download class="size-4 mr-2" />
                        Descargar PDF
                    </a>
                </Button>
            </div>
        </div>

        <!-- Información del alumno -->
        <Card class="print:border-0 print:shadow-none">
            <CardHeader>
                <div class="flex items-start justify-between">
                    <div>
                        <CardTitle>Información del Alumno</CardTitle>
                        <CardDescription>Datos generales</CardDescription>
                    </div>
                    <div class="text-right print:hidden">
                        <Badge variant="outline">{{ schoolYear?.name }}</Badge>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-sm text-muted-foreground">Nombre completo</div>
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
                        <div class="text-sm text-muted-foreground">Nivel educativo</div>
                        <div class="font-medium capitalize">{{ student.education_level || 'N/A' }}</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Períodos -->
        <Card v-if="periods.length > 0" class="print:border-0 print:shadow-none">
            <CardHeader>
                <CardTitle>Calificaciones por Período</CardTitle>
                <CardDescription>
                    Detalle de calificaciones obtenidas en cada período
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-muted/50">
                                <th class="px-4 py-3 text-left font-medium">Materia</th>
                                <th v-for="period in periods" :key="period.id" class="px-4 py-3 text-center font-medium">
                                    {{ period.name }}
                                </th>
                                <th class="px-4 py-3 text-center font-medium">Final</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="finalGrade in finalGrades" :key="finalGrade.id" class="border-b">
                                <td class="px-4 py-3 font-medium">
                                    {{ finalGrade.group_subject.subject.name }}
                                </td>
                                <td v-for="period in periods" :key="period.id" class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex items-center justify-center px-2 py-1 rounded text-xs font-medium"
                                        :class="scoreColor(periodScore(period.id, finalGrade.group_subject_id), maxScore)"
                                    >
                                        {{ formatScore(periodScore(period.id, finalGrade.group_subject_id)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span 
                                        class="inline-flex items-center justify-center px-3 py-1 rounded text-sm font-bold"
                                        :class="scoreColor(finalGrade.average_score, maxScore)"
                                    >
                                        {{ formatScore(finalGrade.average_score) }}
                                        <span v-if="finalGrade.literal_grade" class="ml-1 text-xs">
                                            ({{ finalGrade.literal_grade }})
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Resumen final -->
        <Card class="print:border-0 print:shadow-none print:break-inside-avoid">
            <CardHeader>
                <CardTitle>Resumen Final</CardTitle>
                <CardDescription>
                    Estado académico del período
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="text-center p-4 rounded-lg bg-muted/50">
                        <div class="text-2xl font-bold">{{ finalGrades.length }}</div>
                        <div class="text-sm text-muted-foreground">Materias</div>
                    </div>
                    <div class="text-center p-4 rounded-lg bg-emerald-100 dark:bg-emerald-900">
                        <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">
                            {{ finalGrades.filter(g => g.is_approved).length }}
                        </div>
                        <div class="text-sm text-emerald-600 dark:text-emerald-400">Aprobadas</div>
                    </div>
                    <div class="text-center p-4 rounded-lg bg-red-100 dark:bg-red-900">
                        <div class="text-2xl font-bold text-red-700 dark:text-red-300">
                            {{ finalGrades.filter(g => !g.is_approved).length }}
                        </div>
                        <div class="text-sm text-red-600 dark:text-red-400">Reprobadas</div>
                    </div>
                    <div class="text-center p-4 rounded-lg bg-blue-100 dark:bg-blue-900">
                        <div class="text-2xl font-bold text-blue-700 dark:text-blue-300">
                            {{ formatScore(average) }}
                        </div>
                        <div class="text-sm text-blue-600 dark:text-blue-400">Promedio General</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Firmas -->
        <Card class="print:border-0 print:shadow-none print:break-inside-avoid">
            <CardContent class="pt-6">
                <div class="grid grid-cols-3 gap-8 mt-8 print:mt-16">
                    <div class="text-center">
                        <div class="border-t border-muted-foreground/50 w-full pt-2"></div>
                        <div class="text-sm font-medium mt-2">Director(a)</div>
                    </div>
                    <div class="text-center">
                        <div class="border-t border-muted-foreground/50 w-full pt-2"></div>
                        <div class="text-sm font-medium mt-2">Docente</div>
                    </div>
                    <div class="text-center">
                        <div class="border-t border-muted-foreground/50 w-full pt-2"></div>
                        <div class="text-sm font-medium mt-2">Padre/Tutor</div>
                    </div>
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
    .print\\:break-inside-avoid {
        break-inside: avoid;
    }
}
</style>
