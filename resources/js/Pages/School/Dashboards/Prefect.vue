<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: { id: number; name: string } | null
    todayStats: { total: number; present: number; absent: number; late: number }
    studentsWithAbsences: Array<{ id: number; full_name: string; grade: string; group: string; absences: number }>
    attendanceByGroup: Array<{ group_id: number; avg: number }>
}>()
</script>

<template>
    <Head title="Dashboard - Prefectura" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Prefectura</h1>
                <p class="text-sm text-muted-foreground mt-1">Control de asistencias y disciplina</p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Hoy</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ todayStats.total }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Presentes</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-emerald-600">{{ todayStats.present }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Ausentes</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">{{ todayStats.absent }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Retardos</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-amber-600">{{ todayStats.late }}</div>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader><CardTitle>Alumnos con Faltas (Mes)</CardTitle></CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="student in studentsWithAbsences" :key="student.id" class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ student.full_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ student.grade }}° "{{ student.group }}"</div>
                            </div>
                            <Badge variant="destructive">{{ student.absences }} faltas</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Asistencia por Grupo</CardTitle></CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="group in attendanceByGroup" :key="group.group_id" class="p-3 rounded-lg border">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-medium">Grupo #{{ group.group_id }}</span>
                                <Badge :variant="group.avg >= 90 ? 'default' : group.avg >= 80 ? 'secondary' : 'destructive'">
                                    {{ group.avg }}%
                                </Badge>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
