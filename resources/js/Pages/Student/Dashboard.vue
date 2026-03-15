<script setup lang="ts">
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'

defineOptions({ layout: StudentLayout })

interface TodayClass {
    subject: string | null
    color: string | null
    start_time: string
    end_time: string
    classroom: string | null
}

const props = defineProps<{
    student: {
        id: number
        full_name: string
        enrollment_number: string | null
        education_level: string | null
        grade: string | null
        group: string | null
        photo_url: string | null
    }
    schoolYear: { id: number; name: string } | null
    avgScore: number | null
    finalsCount: number
    approvedCount: number
    attendanceStats: Record<string, number>
    totalDebt: number
    unreadCount: number
    todaySchedule: TodayClass[]
}>()

const firstName = computed(() => props.student.full_name?.split(' ')[0] ?? 'Alumno')

const attendancePct = computed(() => {
    const total = Object.values(props.attendanceStats ?? {}).reduce((sum, val) => sum + Number(val), 0)
    if (!total) return 0
    const present = Number(props.attendanceStats?.present ?? 0)
    return Math.round((present / total) * 100)
})

const absences = computed(() => Number(props.attendanceStats?.absent ?? 0))

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2).map((p) => p[0]).join('').toUpperCase()
}

function attendanceColor(value: number): string {
    if (value >= 90) return 'text-emerald-600'
    if (value >= 75) return 'text-amber-600'
    return 'text-rose-600'
}
</script>

<template>
    <Head title="Portal del estudiante" />

    <div class="space-y-4">
        <Card>
            <CardContent class="pt-4 flex items-center gap-3">
                <!-- Avatar nativo -->
                <div class="size-14 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                    <img
                        v-if="student.photo_url"
                        :src="student.photo_url"
                        :alt="student.full_name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="size-full rounded-full bg-primary/10 text-primary font-semibold flex items-center justify-center text-sm"
                    >
                        {{ initials(student.full_name) }}
                    </div>
                </div>
                <div>
                    <p class="text-sm text-muted-foreground">Hola,</p>
                    <h1 class="text-xl font-semibold">{{ firstName }}</h1>
                    <p class="text-xs text-muted-foreground">
                        {{ student.grade ?? '—' }} {{ student.group ?? '' }} · {{ schoolYear?.name ?? 'Sin ciclo' }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <Card class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white border-0">
            <CardContent class="pt-5 pb-5">
                <p class="text-xs uppercase tracking-wide text-white/80">Promedio general</p>
                <p class="text-4xl font-bold leading-none mt-1">{{ avgScore ?? '—' }}</p>
                <div class="mt-3 flex items-center gap-2">
                    <p class="text-sm">Materias aprobadas {{ approvedCount }} / {{ finalsCount }}</p>
                    <Badge v-if="schoolYear" class="bg-white/20 text-white border-white/30">En curso</Badge>
                </div>
            </CardContent>
        </Card>

        <div class="grid grid-cols-2 gap-3">
            <Card>
                <CardHeader class="pb-2"><CardTitle class="text-xs">Asistencia del mes</CardTitle></CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold" :class="attendanceColor(attendancePct)">{{ attendancePct }}%</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2"><CardTitle class="text-xs">Faltas acumuladas</CardTitle></CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold" :class="absences > 3 ? 'text-rose-600' : 'text-foreground'">{{ absences }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2"><CardTitle class="text-xs">Saldo pendiente</CardTitle></CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold" :class="Number(totalDebt) > 0 ? 'text-amber-600' : 'text-foreground'">${{ Number(totalDebt).toFixed(2) }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2"><CardTitle class="text-xs">Comunicados sin leer</CardTitle></CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold" :class="unreadCount > 0 ? 'text-blue-600' : 'text-foreground'">{{ unreadCount }}</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Tu horario de hoy</CardTitle>
            </CardHeader>
            <CardContent>
                <div v-if="todaySchedule?.length" class="space-y-2">
                    <div
                        v-for="(item, idx) in todaySchedule"
                        :key="`${item.subject}-${idx}`"
                        class="rounded-lg border p-3 flex items-center gap-3"
                    >
                        <span
                            class="size-3 rounded-full shrink-0"
                            :style="{ backgroundColor: item.color || '#6366f1' }"
                        />
                        <div class="flex-1">
                            <p class="text-sm font-medium">{{ item.subject ?? 'Materia' }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ item.start_time }} - {{ item.end_time }} · Aula {{ item.classroom ?? '—' }}
                            </p>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">No tienes clases hoy</p>
            </CardContent>
        </Card>
    </div>
</template>
