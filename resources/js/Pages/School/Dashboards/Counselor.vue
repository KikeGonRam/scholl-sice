<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { TrendingDown, Calendar } from 'lucide-vue-next'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: { id: number; name: string } | null
    stats: { totalStudents: number; avgAttendance: number }
    lowPerformers: Array<{ id: number; full_name: string; grade: string; group: string; avg_score: number; subjects: number }>
    attendanceIssues: Array<{ id: number; full_name: string; grade: string; group: string; absences: number; total_days: number }>
}>()
</script>

<template>
    <Head title="Dashboard - Orientación" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Orientación Educativa</h1>
                <p class="text-sm text-muted-foreground mt-1">Seguimiento de estudiantes en riesgo</p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Alumnos</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.totalStudents }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Asistencia Promedio</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="stats.avgAttendance >= 90 ? 'text-emerald-600' : 'text-amber-600'">
                        {{ stats.avgAttendance }}%
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <div class="flex items-center gap-2">
                        <TrendingDown class="size-5 text-red-600" />
                        <CardTitle>Bajo Rendimiento Académico</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="student in lowPerformers" :key="student.id" class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ student.full_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ student.grade }}° "{{ student.group }}"</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-bold text-red-600">{{ student.avg_score }}</div>
                                <div class="text-xs text-muted-foreground">{{ student.subjects }} materias</div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <div class="flex items-center gap-2">
                        <Calendar class="size-5 text-amber-600" />
                        <CardTitle>Problemas de Asistencia</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="student in attendanceIssues" :key="student.id" class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ student.full_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ student.grade }}° "{{ student.group }}"</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-bold text-amber-600">{{ student.absences }} faltas</div>
                                <div class="text-xs text-muted-foreground">de {{ student.total_days }} días</div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
