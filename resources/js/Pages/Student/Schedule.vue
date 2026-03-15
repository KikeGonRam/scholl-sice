<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs'

defineOptions({ layout: StudentLayout })

const props = defineProps<{
    student: any
    group: any
}>()

const dayLabels: Record<number, string> = {
    1: 'Lunes',
    2: 'Martes',
    3: 'Miércoles',
    4: 'Jueves',
    5: 'Viernes',
    6: 'Sábado',
}

const shortDayLabels: Record<number, string> = {
    1: 'L',
    2: 'M',
    3: 'M',
    4: 'J',
    5: 'V',
    6: 'S',
}

const activeDay = ref(String(new Date().getDay() === 0 ? 1 : Math.min(new Date().getDay(), 6)))

const allSchedules = computed(() => {
    const groupSubjects = props.group?.group_subjects ?? props.group?.groupSubjects ?? []
    return groupSubjects.flatMap((gs: any) => {
        const schedules = gs.schedules ?? []
        return schedules.map((s: any) => ({
            id: s.id,
            day_of_week: Number(s.day_of_week),
            start_time: s.start_time,
            end_time: s.end_time,
            classroom: s.classroom,
            subject: gs.subject?.name ?? 'Materia',
            color: gs.subject?.color ?? '#6366f1',
            teacher: gs.teacher?.full_name ?? 'Docente',
        }))
    })
})

const weekDays = computed(() => [1, 2, 3, 4, 5])

function byDay(day: number) {
    return allSchedules.value
        .filter((item: any) => Number(item.day_of_week) === day)
        .sort((a: any, b: any) => String(a.start_time).localeCompare(String(b.start_time)))
}
</script>

<template>
    <Head title="Horario" />

    <div class="space-y-4">
        <Card>
            <CardHeader>
                <CardTitle>
                    {{ group?.display_name ?? group?.name ?? 'Sin grupo asignado' }}
                </CardTitle>
                <p class="text-xs text-muted-foreground">Turno: {{ group?.shift ?? '—' }}</p>
            </CardHeader>
        </Card>

        <Card class="hidden md:block">
            <CardHeader><CardTitle>Horario semanal</CardTitle></CardHeader>
            <CardContent>
                <div class="grid grid-cols-5 gap-3">
                    <div
                        v-for="day in weekDays"
                        :key="day"
                        class="rounded-lg border p-2"
                        :class="new Date().getDay() === day ? 'bg-indigo-50 dark:bg-indigo-950/20 border-indigo-200' : ''"
                    >
                        <p class="text-xs font-semibold mb-2">{{ dayLabels[day] }}</p>
                        <div class="space-y-2">
                            <div
                                v-for="item in byDay(day)"
                                :key="item.id"
                                class="rounded-md border-l-4 bg-background p-2"
                                :style="{ borderLeftColor: item.color }"
                            >
                                <p class="text-xs font-medium">{{ item.subject }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ item.teacher }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ item.classroom ?? 'Aula —' }}</p>
                                <p class="text-[11px]">{{ item.start_time }} - {{ item.end_time }}</p>
                            </div>
                            <p v-if="!byDay(day).length" class="text-[11px] text-muted-foreground">Sin clases</p>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card class="md:hidden">
            <CardHeader><CardTitle>Horario por día</CardTitle></CardHeader>
            <CardContent>
                <Tabs v-model="activeDay" class="w-full">
                    <TabsList class="grid grid-cols-6 w-full">
                        <TabsTrigger v-for="day in [1,2,3,4,5,6]" :key="day" :value="String(day)">
                            {{ shortDayLabels[day] }}
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent v-for="day in [1,2,3,4,5,6]" :key="`content-${day}`" :value="String(day)" class="mt-3">
                        <div class="space-y-2">
                            <div
                                v-for="item in byDay(day)"
                                :key="item.id"
                                class="rounded-md border p-3"
                            >
                                <p class="font-medium text-sm">{{ item.subject }}</p>
                                <p class="text-xs text-muted-foreground">{{ item.teacher }}</p>
                                <p class="text-xs text-muted-foreground">Aula {{ item.classroom ?? '—' }}</p>
                                <p class="text-xs">{{ item.start_time }} - {{ item.end_time }}</p>
                            </div>
                            <p v-if="!byDay(day).length" class="text-sm text-muted-foreground">No hay clases ese día</p>
                        </div>
                    </TabsContent>
                </Tabs>
            </CardContent>
        </Card>
    </div>
</template>
