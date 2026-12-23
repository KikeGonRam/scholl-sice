<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { BookOpen, Users, TrendingDown } from 'lucide-vue-next'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: { id: number; name: string } | null
    stats: { groups: number; subjects: number; students: number }
    groupAverages: Array<{ id: number; name: string; grade: string; students_count: number; average: number | null }>
    failingSubjects: Array<{ name: string; code: string; total: number; failed: number; avg_score: number }>
    attendanceByLevel: Array<{ education_level: string | null; avg: number }>
}>()
</script>

<template>
    <Head title="Dashboard - Coordinación Académica" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Coordinación Académica</h1>
                <p class="text-sm text-muted-foreground mt-1">Seguimiento del rendimiento académico</p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Grupos</CardTitle>
                        <BookOpen class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.groups }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Materias</CardTitle>
                        <BookOpen class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.subjects }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Alumnos</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.students }}</div>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader><CardTitle>Promedios por Grupo</CardTitle></CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="group in groupAverages" :key="group.id" class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ group.grade }}° "{{ group.name }}"</div>
                                <div class="text-xs text-muted-foreground">{{ group.students_count }} alumnos</div>
                            </div>
                            <Badge :variant="group.average && group.average >= 8 ? 'default' : 'destructive'">
                                {{ group.average?.toFixed(2) ?? 'N/A' }}
                            </Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Materias con Reprobación</CardTitle></CardHeader>
                <CardContent>
                    <div class="space-y-2">
                        <div v-for="subject in failingSubjects" :key="subject.code" class="flex items-center justify-between p-3 rounded-lg border">
                            <div>
                                <div class="font-medium">{{ subject.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ subject.code }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-bold text-red-600">{{ subject.failed }} reprobados</div>
                                <div class="text-xs text-muted-foreground">Promedio: {{ subject.avg_score }}</div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
