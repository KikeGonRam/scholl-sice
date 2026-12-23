<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { formatScore } from '@/lib/grades'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'

defineOptions({ layout: StudentLayout })

const props = defineProps<{
    student: any
    finals: any[]
    periods: any[]
    grades: Record<string, any[]>
    schoolYear: { id: number; name: string } | null
    schoolYears: Array<{ id: number; name: string }>
    config: any
    rubrics: any[]
}>()

const selectedYearId = computed(() => String(props.schoolYear?.id ?? props.schoolYears?.[0]?.id ?? ''))

const avgFinal = computed(() => {
    const vals = props.finals
        .map((f) => Number(f.average_score))
        .filter((n) => Number.isFinite(n) && n > 0)
    if (!vals.length) return null
    return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(1)
})

const approvedCount = computed(() => props.finals.filter((f) => Boolean(f.is_approved)).length)
</script>

<template>
    <Head title="Calificaciones" />

    <div class="space-y-4">
        <div class="flex items-center gap-2">
            <Select :model-value="selectedYearId">
                <SelectTrigger class="flex-1">
                    <SelectValue placeholder="Ciclo escolar" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="year in schoolYears" :key="year.id" :value="String(year.id)">
                        <Link :href="route('student.grades', { school_year_id: year.id })" class="w-full block">
                            {{ year.name }}
                        </Link>
                    </SelectItem>
                </SelectContent>
            </Select>
            <Button as-child>
                <a :href="route('student.boleta', { school_year_id: selectedYearId })">Descargar boleta</a>
            </Button>
        </div>

        <Card>
            <CardContent class="pt-4">
                <p class="text-xs uppercase text-muted-foreground">Promedio general del ciclo</p>
                <p class="text-4xl font-bold" :class="Number(avgFinal ?? 0) >= 6 ? 'text-emerald-600' : 'text-rose-600'">
                    {{ avgFinal ?? '—' }}
                </p>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ approvedCount }} materias aprobadas de {{ finals.length }} total
                </p>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Calificaciones finales</CardTitle></CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Materia</TableHead>
                            <TableHead class="hidden sm:table-cell">Docente</TableHead>
                            <TableHead>Promedio</TableHead>
                            <TableHead>Resultado</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="finalGrade in finals" :key="finalGrade.id">
                            <TableCell>{{ finalGrade.group_subject?.subject?.name ?? '—' }}</TableCell>
                            <TableCell class="hidden sm:table-cell">{{ finalGrade.group_subject?.teacher ? `${finalGrade.group_subject.teacher.first_name} ${finalGrade.group_subject.teacher.last_name}` : '—' }}</TableCell>
                            <TableCell>{{ formatScore(finalGrade.average_score) }}</TableCell>
                            <TableCell>
                                <Badge :variant="finalGrade.is_approved ? 'default' : 'destructive'">
                                    {{ finalGrade.is_approved ? 'Aprobado' : 'Reprobado' }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Detalle por período</CardTitle></CardHeader>
            <CardContent class="space-y-3">
                <details v-for="period in periods" :key="period.id" class="rounded-lg border p-3">
                    <summary class="cursor-pointer font-medium">{{ period.name }}</summary>

                    <div class="mt-3 overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Materia</TableHead>
                                    <TableHead>Rubros</TableHead>
                                    <TableHead>Calificación</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="grade in (grades?.[String(period.id)] ?? [])"
                                    :key="grade.id"
                                >
                                    <TableCell>{{ grade.group_subject?.subject?.name ?? '—' }}</TableCell>
                                    <TableCell>
                                        <div class="flex flex-wrap gap-1">
                                            <Badge
                                                v-for="rubric in rubrics"
                                                :key="rubric.id"
                                                variant="secondary"
                                                class="text-[10px]"
                                            >
                                                {{ rubric.name }}
                                            </Badge>
                                        </div>
                                    </TableCell>
                                    <TableCell>{{ formatScore(grade.final_score) }}</TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </details>
            </CardContent>
        </Card>
    </div>
</template>
