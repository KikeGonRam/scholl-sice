<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Users, BookOpen, DollarSign, TrendingUp, AlertTriangle, GraduationCap, Calendar, FileText } from 'lucide-vue-next'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: {
        id: number
        name: string
        slug: string
        logo_url?: string | null
        email?: string
        phone?: string
    }
    schoolYear: {
        id: number
        name: string
        status: string
    } | null
    stats: {
        students: { total: number; active: number }
        teachers: { total: number; active: number }
        groups: number
        subjects: number
    }
    finance: {
        pending: number
        collected: number
    }
    attendanceAvg: number
    alerts: {
        groupsWithoutTutor: number
        teachersWithoutSubjects: number
    }
}>()
</script>

<template>
    <Head title="Dashboard - Director" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Panel de Administración</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ school.name }}
                </p>
            </div>
            <Badge v-if="schoolYear" :variant="schoolYear.status === 'active' ? 'default' : 'secondary'">
                {{ schoolYear.name }}
            </Badge>
        </div>

        <!-- Estadísticas principales -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Alumnos</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.students.total }}</div>
                    <p class="text-xs text-muted-foreground mt-1">
                        {{ stats.students.active }} activos
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Docentes</CardTitle>
                        <BookOpen class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.teachers.total }}</div>
                    <p class="text-xs text-muted-foreground mt-1">
                        {{ stats.teachers.active }} activos
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Grupos</CardTitle>
                        <GraduationCap class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.groups }}</div>
                    <p class="text-xs text-muted-foreground mt-1">
                        Grupos activos
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Asistencia</CardTitle>
                        <Calendar class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ attendanceAvg }}%</div>
                    <p class="text-xs text-muted-foreground mt-1">
                        Promedio mensual
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Finanzas -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <DollarSign class="size-5 text-muted-foreground" />
                            <CardTitle>Estado Financiero</CardTitle>
                        </div>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="route('school.reports.income', school.slug)">
                                Ver reporte
                            </Link>
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-lg bg-orange-100 p-4 dark:bg-orange-950">
                            <div class="text-sm text-orange-600 dark:text-orange-400">Pendiente</div>
                            <div class="text-2xl font-bold text-orange-700 dark:text-orange-300">
                                ${{ finance.pending.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                        <div class="rounded-lg bg-emerald-100 p-4 dark:bg-emerald-950">
                            <div class="text-sm text-emerald-600 dark:text-emerald-400">Recaudado (mes)</div>
                            <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">
                                ${{ finance.collected.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Alertas -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <AlertTriangle class="size-5 text-amber-600" />
                            <CardTitle>Alertas</CardTitle>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div v-if="alerts.groupsWithoutTutor > 0" class="flex items-center justify-between p-3 rounded-lg bg-amber-100 dark:bg-amber-950">
                            <div class="flex items-center gap-2">
                                <Users class="size-4 text-amber-600" />
                                <span class="text-sm font-medium text-amber-800 dark:text-amber-300">
                                    Grupos sin tutor
                                </span>
                            </div>
                            <Badge variant="destructive">{{ alerts.groupsWithoutTutor }}</Badge>
                        </div>
                        <div v-if="alerts.teachersWithoutSubjects > 0" class="flex items-center justify-between p-3 rounded-lg bg-amber-100 dark:bg-amber-950">
                            <div class="flex items-center gap-2">
                                <BookOpen class="size-4 text-amber-600" />
                                <span class="text-sm font-medium text-amber-800 dark:text-amber-300">
                                    Docentes sin materias
                                </span>
                            </div>
                            <Badge variant="destructive">{{ alerts.teachersWithoutSubjects }}</Badge>
                        </div>
                        <div v-if="alerts.groupsWithoutTutor === 0 && alerts.teachersWithoutSubjects === 0" class="text-center py-4 text-muted-foreground">
                            No hay alertas pendientes
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Accesos rápidos -->
        <Card>
            <CardHeader>
                <CardTitle>Accesos Rápidos</CardTitle>
                <CardDescription>Navegación directa a las secciones más utilizadas</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="route('school.students.index', school.slug)">
                            <Users class="size-4 mr-2" />
                            Alumnos
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.teachers.index', school.slug)">
                            <BookOpen class="size-4 mr-2" />
                            Docentes
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.groups.index', school.slug)">
                            <GraduationCap class="size-4 mr-2" />
                            Grupos
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.finance.concepts', school.slug)">
                            <DollarSign class="size-4 mr-2" />
                            Cobranza
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.grades.index', school.slug)">
                            <FileText class="size-4 mr-2" />
                            Calificaciones
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.attendance.index', school.slug)">
                            <Calendar class="size-4 mr-2" />
                            Asistencias
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.announcements.index', school.slug)">
                            <TrendingUp class="size-4 mr-2" />
                            Comunicados
                        </Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('school.settings.index', school.slug)">
                            <FileText class="size-4 mr-2" />
                            Configuración
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
