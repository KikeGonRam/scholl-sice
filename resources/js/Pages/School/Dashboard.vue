<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import {
    BookOpen,
    Users,
    GraduationCap,
    DollarSign,
    Calendar,
    TrendingUp,
    UserCheck,
    FileText,
    Plus,
    ChevronRight,
} from 'lucide-vue-next'
import { formatDate } from '@/lib/dates'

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
    stats: {
        students: { total: number; active: number }
        teachers: { total: number; active: number }
        groups: { total: number; active: number }
        subjects: { total: number }
        finance: { pending: number; collected: number }
        attendance: { average: number }
    }
    schoolYear: { id: number; name: string; status: string } | null
    recentAnnouncements: Array<{
        id: number
        title: string
        type: string
        published_at: string
    }>
}>()

const quickActions = [
    {
        title: 'Nuevo Alumno',
        description: 'Registrar nuevo estudiante',
        icon: UserCheck,
        href: (slug: string) => route('school.students.create', slug),
        color: 'bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-400',
    },
    {
        title: 'Nuevo Grupo',
        description: 'Crear grupo escolar',
        icon: Users,
        href: (slug: string) => route('school.groups.create', slug),
        color: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400',
    },
    {
        title: 'Calificaciones',
        description: 'Gestionar calificaciones',
        icon: GraduationCap,
        href: (slug: string) => route('school.grades.index', slug),
        color: 'bg-purple-100 text-purple-600 dark:bg-purple-950 dark:text-purple-400',
    },
    {
        title: 'Asistencias',
        description: 'Control de asistencias',
        icon: Calendar,
        href: (slug: string) => route('school.attendance.index', slug),
        color: 'bg-orange-100 text-orange-600 dark:bg-orange-950 dark:text-orange-400',
    },
    {
        title: 'Cobranza',
        description: 'Gestionar pagos',
        icon: DollarSign,
        href: (slug: string) => route('school.finance.concepts', slug),
        color: 'bg-green-100 text-green-600 dark:bg-green-950 dark:text-green-400',
    },
    {
        title: 'Comunicado',
        description: 'Crear nuevo comunicado',
        icon: Plus,
        href: (slug: string) => route('school.announcements.create', slug),
        color: 'bg-pink-100 text-pink-600 dark:bg-pink-950 dark:text-pink-400',
    },
]

const statCards = [
    {
        title: 'Alumnos',
        value: props.stats.students.total,
        subtitle: `${props.stats.students.active} activos`,
        icon: Users,
        color: 'bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-400',
        href: (slug: string) => route('school.students.index', slug),
    },
    {
        title: 'Docentes',
        value: props.stats.teachers.total,
        subtitle: `${props.stats.teachers.active} activos`,
        icon: BookOpen,
        color: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400',
        href: (slug: string) => route('school.teachers.index', slug),
    },
    {
        title: 'Grupos',
        value: props.stats.groups.total,
        subtitle: `${props.stats.groups.active} activos`,
        icon: Users,
        color: 'bg-purple-100 text-purple-600 dark:bg-purple-950 dark:text-purple-400',
        href: (slug: string) => route('school.groups.index', slug),
    },
    {
        title: 'Materias',
        value: props.stats.subjects.total,
        subtitle: 'Registradas',
        icon: FileText,
        color: 'bg-orange-100 text-orange-600 dark:bg-orange-950 dark:text-orange-400',
        href: (slug: string) => route('school.subjects.index', slug),
    },
]
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Panel de Control
                </h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ school.name }}
                </p>
            </div>
            <Badge v-if="schoolYear" :variant="schoolYear.status === 'active' ? 'default' : 'secondary'">
                {{ schoolYear.name }}
            </Badge>
        </div>

        <!-- Acciones rápidas -->
        <div>
            <h2 class="text-lg font-semibold mb-4">Acciones Rápidas</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                <a
                    v-for="action in quickActions"
                    :key="action.title"
                    :href="action.href(school.slug)"
                    class="group flex items-start gap-4 rounded-lg border p-4 transition-all hover:shadow-md hover:border-primary/50"
                >
                    <div :class="['rounded-lg p-2', action.color]">
                        <component :is="action.icon" class="size-5" />
                    </div>
                    <div class="flex-1">
                        <div class="font-medium group-hover:text-primary transition-colors">
                            {{ action.title }}
                        </div>
                        <div class="text-sm text-muted-foreground">
                            {{ action.description }}
                        </div>
                    </div>
                    <ChevronRight class="size-4 text-muted-foreground group-hover:translate-x-1 transition-transform" />
                </a>
            </div>
        </div>

        <!-- Estadísticas -->
        <div>
            <h2 class="text-lg font-semibold mb-4">Estadísticas Generales</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card v-for="stat in statCards" :key="stat.title" class="group cursor-pointer">
                    <a :href="stat.href(school.slug)" class="block">
                        <CardHeader class="pb-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <CardTitle class="text-sm font-medium text-muted-foreground">
                                        {{ stat.title }}
                                    </CardTitle>
                                    <div class="mt-1">
                                        <span class="text-2xl font-bold">{{ stat.value }}</span>
                                    </div>
                                </div>
                                <div :class="['rounded-lg p-2', stat.color]">
                                    <component :is="stat.icon" class="size-5" />
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-sm text-muted-foreground">
                                {{ stat.subtitle }}
                            </div>
                        </CardContent>
                    </a>
                </Card>
            </div>
        </div>

        <!-- Finanzas y Asistencias -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <DollarSign class="size-5 text-muted-foreground" />
                            <CardTitle>Estado de Cobranza</CardTitle>
                        </div>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="route('school.finance.reports.income', school.slug)">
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
                                ${{ stats.finance.pending.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                        <div class="rounded-lg bg-emerald-100 p-4 dark:bg-emerald-950">
                            <div class="text-sm text-emerald-600 dark:text-emerald-400">Recaudado</div>
                            <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">
                                ${{ stats.finance.collected.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <TrendingUp class="size-5 text-muted-foreground" />
                            <CardTitle>Asistencia General</CardTitle>
                        </div>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="route('school.attendance.index', school.slug)">
                                Ver detalle
                            </Link>
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="flex items-center justify-center py-4">
                        <div class="text-center">
                            <div class="text-4xl font-bold" :class="stats.attendance.average >= 90 ? 'text-emerald-600' : stats.attendance.average >= 80 ? 'text-blue-600' : 'text-orange-600'">
                                {{ stats.attendance.average }}%
                            </div>
                            <div class="text-sm text-muted-foreground mt-1">
                                Asistencia promedio general
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Comunicados recientes -->
        <Card v-if="recentAnnouncements.length > 0">
            <CardHeader>
                <div class="flex items-center justify-between">
                    <CardTitle>Comunicados Recientes</CardTitle>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="route('school.announcements.index', school.slug)">
                            Ver todos
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <div class="space-y-3">
                    <div
                        v-for="announcement in recentAnnouncements"
                        :key="announcement.id"
                        class="flex items-center justify-between p-3 rounded-lg hover:bg-muted/50 transition-colors"
                    >
                        <div class="flex items-center gap-3">
                            <div class="rounded-lg bg-primary/10 p-2">
                                <FileText class="size-4 text-primary" />
                            </div>
                            <div>
                                <div class="font-medium">{{ announcement.title }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ formatDate(announcement.published_at) }}
                                </div>
                            </div>
                        </div>
                        <Badge variant="outline">{{ $label(announcement.type) }}</Badge>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
