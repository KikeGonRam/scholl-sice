<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { BookOpen, Users, Calendar, FileText, CheckSquare } from 'lucide-vue-next'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    teacher: { id: number; first_name: string; last_name: string; specialty?: string }
    schoolYear: { id: number; name: string } | null
    groups: Array<{ id: number; name: string; grade: string; students_count: number }>
    subjects: Array<{ id: number; name: string; code?: string }>
    todaySchedule: Array<{ subject: string; group: string; start_time: string; end_time: string; classroom?: string }>
    pendingGrades: number
    todayAttendance: number
}>()

function formatTime(time: string): string {
    return time.substring(0, 5)
}
</script>

<template>
    <Head title="Dashboard - Docente" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Panel del Docente</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ teacher.first_name }} {{ teacher.last_name }}
                    <span v-if="teacher.specialty" class="text-muted-foreground">- {{ teacher.specialty }}</span>
                </p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <!-- Estadísticas -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Grupos</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ groups.length }}</div>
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
                    <div class="text-2xl font-bold">{{ subjects.length }}</div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Calificaciones pendientes</CardTitle>
                        <FileText class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="pendingGrades > 0 ? 'text-amber-600' : 'text-emerald-600'">
                        {{ pendingGrades }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Asistencias hoy</CardTitle>
                        <CheckSquare class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ todayAttendance }}</div>
                </CardContent>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Horario de hoy -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Calendar class="size-5 text-muted-foreground" />
                            <CardTitle>Clases de Hoy</CardTitle>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <div v-if="todaySchedule.length > 0" class="space-y-2">
                        <div v-for="(cls, idx) in todaySchedule" :key="idx" 
                             class="flex items-center justify-between p-3 rounded-lg border">
                            <div class="flex items-center gap-3">
                                <div class="rounded-lg bg-primary/10 p-2">
                                    <BookOpen class="size-4 text-primary" />
                                </div>
                                <div>
                                    <div class="font-medium">{{ cls.subject }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ cls.group }}
                                        <span v-if="cls.classroom">• Aula {{ cls.classroom }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-sm font-medium">
                                {{ formatTime(cls.start_time) }} - {{ formatTime(cls.end_time) }}
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-8 text-muted-foreground">
                        <Calendar class="mx-auto size-12 text-muted-foreground mb-2" />
                        <p>No hay clases programadas para hoy</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Grupos y Materias -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <CardTitle>Mis Grupos y Materias</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div v-for="group in groups" :key="group.id" 
                             class="flex items-center justify-between p-3 rounded-lg bg-muted/50">
                            <div>
                                <div class="font-medium">{{ group.grade }}° "{{ group.name }}"</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ group.students_count }} alumnos
                                </div>
                            </div>
                            <Button variant="outline" size="sm" as-child>
                                <Link :href="route('school.grades.index', school.slug)">
                                    <FileText class="size-3 mr-1" />
                                    Calificaciones
                                </Link>
                            </Button>
                        </div>
                        <div v-if="groups.length === 0" class="text-center py-4 text-muted-foreground">
                            No tienes grupos asignados
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Accesos rápidos -->
        <Card>
            <CardHeader>
                <CardTitle>Accesos Rápidos</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="route('school.grades.index', school.slug)">
                            <FileText class="size-4 mr-2" />
                            Calificaciones
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.attendance.index', school.slug)">
                            <CheckSquare class="size-4 mr-2" />
                            Asistencias
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.groups.index', school.slug)">
                            <Users class="size-4 mr-2" />
                            Grupos
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.subjects.index', school.slug)">
                            <BookOpen class="size-4 mr-2" />
                            Materias
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
