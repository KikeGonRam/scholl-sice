<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'

defineOptions({ layout: ParentLayout })

const props = defineProps<{
    student: {
        id: number
        first_name: string
        last_name: string
        enrollment_number?: string
        grade?: string
        group?: string
        education_level?: string
    }
    finals: Array<{
        id: number
        average_score: number | null
        literal_grade: string | null
        is_approved: boolean
        groupSubject: {
            subject: {
                id: number
                name: string
                code?: string
            }
        }
    }>
    schoolYear: { id: number; name: string } | null
}>()

function getGradeColor(score: number | null): string {
    if (!score) return 'bg-muted'
    if (score >= 90) return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
    if (score >= 80) return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'
    if (score >= 70) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950 dark:text-yellow-300'
    if (score >= 60) return 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300'
    return 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
}
</script>

<template>
    <Head :title="`Calificaciones - ${student.first_name} ${student.last_name}`" />

    <div class="space-y-6">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Calificaciones</h1>
            <p class="text-sm text-muted-foreground mt-1">
                {{ student.first_name }} {{ student.last_name }}
                <span v-if="student.grade || student.group">
                    - {{ student.grade }}° "{{ student.group }}"
                </span>
            </p>
        </div>

        <!-- School Year -->
        <Badge v-if="schoolYear" variant="outline" class="text-sm">
            {{ schoolYear.name }}
        </Badge>

        <!-- Tabla de calificaciones -->
        <Card>
            <CardHeader>
                <CardTitle>Materias y Calificaciones</CardTitle>
                <CardDescription>
                    {{ finals.length }} materia{{ finals.length !== 1 ? 's' : '' }} registrada{{ finals.length !== 1 ? 's' : '' }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-muted/50">
                                <th class="px-4 py-3 text-left font-medium">Materia</th>
                                <th class="px-4 py-3 text-center font-medium">Promedio</th>
                                <th class="px-4 py-3 text-center font-medium">Calificación</th>
                                <th class="px-4 py-3 text-center font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="final in finals" :key="final.id" class="border-b">
                                <td class="px-4 py-3 font-medium">
                                    {{ final.groupSubject.subject.name }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span 
                                        class="inline-flex items-center justify-center px-3 py-1 rounded text-sm font-bold"
                                        :class="getGradeColor(final.average_score)"
                                    >
                                        {{ final.average_score?.toFixed(2) ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span v-if="final.literal_grade" class="text-muted-foreground">
                                        {{ final.literal_grade }}
                                    </span>
                                    <span v-else class="text-muted-foreground">-</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <Badge :variant="final.is_approved ? 'default' : 'destructive'">
                                        {{ final.is_approved ? 'Aprobada' : 'Reprobada' }}
                                    </Badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Resumen -->
        <div class="grid grid-cols-3 gap-4">
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold">{{ finals.length }}</div>
                        <div class="text-sm text-muted-foreground">Materias</div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-emerald-600">
                            {{ finals.filter(f => f.is_approved).length }}
                        </div>
                        <div class="text-sm text-muted-foreground">Aprobadas</div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-red-600">
                            {{ finals.filter(f => !f.is_approved).length }}
                        </div>
                        <div class="text-sm text-muted-foreground">Reprobadas</div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
