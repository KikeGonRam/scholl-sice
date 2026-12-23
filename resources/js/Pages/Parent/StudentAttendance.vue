<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Calendar, CheckCircle2, XCircle, Clock } from 'lucide-vue-next'
import { parseDate } from '@/lib/dates'

defineOptions({ layout: ParentLayout })

const props = defineProps<{
    student: {
        id: number
        first_name: string
        last_name: string
        enrollment_number?: string
    }
    records: any
    stats: Record<string, number>
}>()

function formatDate(dateString: string): string {
    return parseDate(dateString).toLocaleDateString('es-MX', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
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

function getAttendancePercent(): number {
    const total = Object.values(props.stats).reduce((a, b) => a + b, 0)
    if (total === 0) return 100
    return Math.round((props.stats['present'] || 0) / total * 100)
}
</script>

<template>
    <Head :title="`Asistencias - ${student.first_name} ${student.last_name}`" />

    <div class="space-y-6">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Asistencias</h1>
            <p class="text-sm text-muted-foreground mt-1">
                {{ student.first_name }} {{ student.last_name }}
            </p>
        </div>

        <!-- Estadísticas -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold">{{ stats['present'] || 0 }}</div>
                        <div class="text-sm text-muted-foreground flex items-center justify-center gap-1">
                            <CheckCircle2 class="size-3 text-emerald-600" />
                            Presentes
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-red-600">{{ stats['absent'] || 0 }}</div>
                        <div class="text-sm text-muted-foreground flex items-center justify-center gap-1">
                            <XCircle class="size-3 text-red-600" />
                            Faltas
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-orange-600">{{ stats['late'] || 0 }}</div>
                        <div class="text-sm text-muted-foreground flex items-center justify-center gap-1">
                            <Clock class="size-3 text-orange-600" />
                            Retardos
                        </div>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="pt-6">
                    <div class="text-center">
                        <div class="text-2xl font-bold" :class="getAttendancePercent() >= 90 ? 'text-emerald-600' : getAttendancePercent() >= 80 ? 'text-blue-600' : 'text-orange-600'">
                            {{ getAttendancePercent() }}%
                        </div>
                        <div class="text-sm text-muted-foreground">Asistencia</div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Progreso -->
        <Card>
            <CardHeader>
                <CardTitle>Progreso de Asistencia</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="space-y-2">
                    <div class="w-full bg-secondary rounded-full h-3 overflow-hidden">
                        <div
                            class="bg-primary h-full rounded-full transition-all duration-300"
                            :style="{ width: getAttendancePercent() + '%' }"
                        ></div>
                    </div>
                    <div class="text-sm text-muted-foreground text-center">
                        {{ getAttendancePercent() >= 90 ? '¡Excelente asistencia!' : getAttendancePercent() >= 80 ? 'Buena asistencia' : getAttendancePercent() >= 70 ? 'Asistencia regular' : 'Necesita mejorar asistencia' }}
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Historial -->
        <Card>
            <CardHeader>
                <CardTitle>Historial de Asistencias</CardTitle>
                <CardDescription>
                    {{ records.total }} registro{{ records.total !== 1 ? 's' : '' }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-2">
                    <div v-for="record in records.data" :key="record.id"
                         class="flex items-center justify-between p-3 rounded-lg border">
                        <div class="flex items-center gap-3">
                            <Calendar class="size-4 text-muted-foreground" />
                            <div>
                                <div class="font-medium">{{ formatDate(record.date) }}</div>
                                <div v-if="record.group_subject?.subject" class="text-xs text-muted-foreground">
                                    {{ record.group_subject.subject.name }}
                                </div>
                            </div>
                        </div>
                        <Badge :variant="getStatusBadgeVariant(record.status)">
                            {{ getStatusLabel(record.status) }}
                        </Badge>
                    </div>
                </div>

                <!-- Paginación -->
                <div v-if="records.last_page > 1" class="flex justify-center gap-2 mt-4">
                    <Button variant="outline" size="sm" :disabled="!records.prev_page_url" @click="router.get(records.prev_page_url)">
                        Anterior
                    </Button>
                    <span class="flex items-center px-4 text-sm">
                        Página {{ records.current_page }} de {{ records.last_page }}
                    </span>
                    <Button variant="outline" size="sm" :disabled="!records.next_page_url" @click="router.get(records.next_page_url)">
                        Siguiente
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
