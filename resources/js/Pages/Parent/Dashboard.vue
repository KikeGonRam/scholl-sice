<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { BookOpen, Calendar, DollarSign, TrendingUp, Users, Megaphone } from 'lucide-vue-next'
import { formatDate } from '@/lib/dates'

defineOptions({ layout: ParentLayout })

const props = defineProps<{
    students: Array<{
        student: {
            id: number
            first_name: string
            last_name: string
            enrollment_number?: string
            grade?: string
            group?: string
            education_level?: string
            photo?: string | null
        }
        school: {
            id: number
            name: string
            slug: string
            logo_url?: string | null
        }
        avgScore: number | null
        approvedCount: number
        totalSubjects: number
        attendanceStats: Record<string, number>
        totalDebt: number
    }>
    announcements: Array<{
        id: number
        title: string
        type: string
        published_at: string
    }>
    schoolYear: { id: number; name: string } | null
}>()

function getAttendancePercent(stats: Record<string, number>): number {
    const total = Object.values(stats).reduce((a, b) => a + b, 0)
    if (total === 0) return 100
    return Math.round((stats['present'] || 0) / total * 100)
}

const typeLabels: Record<string, string> = {
    general: 'General',
    academic: 'Académico',
    administrative: 'Administrativo',
    event: 'Evento',
    urgent: 'Urgente',
}

function getTypeBadgeVariant(type: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (type) {
        case 'urgent': return 'destructive'
        case 'event': return 'default'
        case 'academic': return 'outline'
        case 'administrative': return 'secondary'
        default: return 'outline'
    }
}
</script>

<template>
    <Head title="Dashboard Padres" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Panel de Padres</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Supervisa el progreso académico de tus hijos
                </p>
            </div>
            <Badge v-if="schoolYear" variant="outline">
                {{ schoolYear.name }}
            </Badge>
        </div>

        <!-- Lista de hijos -->
        <div>
            <h2 class="text-lg font-semibold mb-4">Mis Hijos</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <Card v-for="item in students" :key="item.student.id" class="group">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <div class="size-12 rounded-full bg-primary/10 flex items-center justify-center overflow-hidden">
                                    <img v-if="item.student.photo" :src="item.student.photo" :alt="item.student.first_name" class="size-full object-cover" />
                                    <Users v-else class="size-6 text-primary" />
                                </div>
                                <div>
                                    <CardTitle class="text-base">
                                        {{ item.student.first_name }} {{ item.student.last_name }}
                                    </CardTitle>
                                    <CardDescription>
                                        {{ item.student.grade }}° "{{ item.student.group }}" - {{ $label(item.student.education_level) }}
                                    </CardDescription>
                                </div>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-3">
                            <!-- Escuela -->
                            <div class="text-sm">
                                <span class="text-muted-foreground">Escuela:</span>
                                <span class="font-medium ml-1">{{ item.school.name }}</span>
                            </div>

                            <!-- Estadísticas -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-lg bg-muted/50 p-3">
                                    <div class="flex items-center gap-2 text-sm text-muted-foreground mb-1">
                                        <BookOpen class="size-4" />
                                        Promedio
                                    </div>
                                    <div class="text-xl font-bold" :class="item.avgScore && item.avgScore >= 8 ? 'text-emerald-600' : item.avgScore && item.avgScore >= 6 ? 'text-yellow-600' : 'text-red-600'">
                                        {{ item.avgScore?.toFixed(2) ?? 'N/A' }}
                                    </div>
                                </div>
                                <div class="rounded-lg bg-muted/50 p-3">
                                    <div class="flex items-center gap-2 text-sm text-muted-foreground mb-1">
                                        <Calendar class="size-4" />
                                        Asistencia
                                    </div>
                                    <div class="text-xl font-bold" :class="getAttendancePercent(item.attendanceStats) >= 90 ? 'text-emerald-600' : getAttendancePercent(item.attendanceStats) >= 80 ? 'text-blue-600' : 'text-orange-600'">
                                        {{ getAttendancePercent(item.attendanceStats) }}%
                                    </div>
                                </div>
                            </div>

                            <!-- Materias aprobadas -->
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground">Materias aprobadas</span>
                                <Badge :variant="item.approvedCount === item.totalSubjects ? 'default' : 'secondary'">
                                    {{ item.approvedCount }} / {{ item.totalSubjects }}
                                </Badge>
                            </div>

                            <!-- Adeudo -->
                            <div v-if="item.totalDebt > 0" class="rounded-lg bg-red-100 dark:bg-red-950 p-3">
                                <div class="flex items-center gap-2 text-sm text-red-600 dark:text-red-400 mb-1">
                                    <DollarSign class="size-4" />
                                    Adeudo pendiente
                                </div>
                                <div class="text-lg font-bold text-red-700 dark:text-red-300">
                                    ${{ Number(item.totalDebt).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="flex gap-2 pt-2">
                                <Button variant="outline" size="sm" as-child class="flex-1">
                                    <Link :href="route('parent.students.grades', item.student.id)">
                                        <BookOpen class="size-3 mr-1" />
                                        Calificaciones
                                    </Link>
                                </Button>
                                <Button variant="outline" size="sm" as-child class="flex-1">
                                    <Link :href="route('parent.students.attendance', item.student.id)">
                                        <Calendar class="size-3 mr-1" />
                                        Asistencias
                                    </Link>
                                </Button>
                                <Button variant="outline" size="sm" as-child class="flex-1">
                                    <Link :href="route('parent.students.finance', item.student.id)">
                                        <DollarSign class="size-3 mr-1" />
                                        Pagos
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Sin hijos registrados -->
            <div v-if="students.length === 0" class="rounded-lg border border-dashed p-8 text-center">
                <Users class="mx-auto size-12 text-muted-foreground" />
                <h3 class="mt-4 text-lg font-semibold">No hay estudiantes vinculados</h3>
                <p class="text-muted-foreground mt-1">
                    Contacta a la escuela para vincular a tus hijos
                </p>
            </div>
        </div>

        <!-- Comunicados recientes -->
        <Card v-if="announcements.length > 0">
            <CardHeader>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Megaphone class="size-5 text-muted-foreground" />
                        <CardTitle>Comunicados Recientes</CardTitle>
                    </div>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="route('parent.announcements')">
                            Ver todos
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <div class="space-y-3">
                    <div
                        v-for="announcement in announcements"
                        :key="announcement.id"
                        class="flex items-center justify-between p-3 rounded-lg hover:bg-muted/50 transition-colors"
                    >
                        <div class="flex items-center gap-3">
                            <div class="rounded-lg bg-primary/10 p-2">
                                <Megaphone class="size-4 text-primary" />
                            </div>
                            <div>
                                <div class="font-medium">{{ announcement.title }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ formatDate(announcement.published_at) }}
                                </div>
                            </div>
                        </div>
                        <Badge :variant="getTypeBadgeVariant(announcement.type)">{{ typeLabels[announcement.type] ?? announcement.type }}</Badge>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
