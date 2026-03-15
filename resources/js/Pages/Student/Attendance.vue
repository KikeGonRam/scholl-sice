<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/components/ui/table'

defineOptions({ layout: StudentLayout })

const props = defineProps<{
    student: any
    records: { data: any[]; links?: any[] }
    stats: Record<string, number>
    periods: any[]
    filters: { period_id?: string }
}>()

const total = computed(() => Object.values(props.stats ?? {}).reduce((sum, value) => sum + Number(value), 0))
const present = computed(() => Number(props.stats?.present ?? 0))
const pct = computed(() => (total.value ? Math.round((present.value / total.value) * 100) : 0))
</script>

<template>
    <Head title="Asistencia" />

    <div class="space-y-4">
        <Card>
            <CardContent class="pt-4 flex items-end gap-2">
                <div class="flex-1">
                    <p class="text-xs text-muted-foreground">Período</p>
                    <Select :model-value="filters.period_id ?? ''">
                        <SelectTrigger>
                            <SelectValue placeholder="Todos" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">
                                <Link :href="route('student.attendance')" class="w-full block">Todos</Link>
                            </SelectItem>
                            <SelectItem v-for="period in periods" :key="period.id" :value="String(period.id)">
                                <Link :href="route('student.attendance', { period_id: period.id })" class="w-full block">
                                    {{ period.name }}
                                </Link>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <Badge class="bg-indigo-100 text-indigo-700 border-indigo-200">{{ pct }}% asistencia</Badge>
            </CardContent>
        </Card>

        <div class="grid grid-cols-3 gap-3">
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Presentes</p><p class="text-2xl font-bold text-emerald-600">{{ stats.present ?? 0 }}</p></CardContent></Card>
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Retardos</p><p class="text-2xl font-bold text-amber-600">{{ stats.late ?? 0 }}</p></CardContent></Card>
            <Card><CardContent class="pt-4"><p class="text-xs text-muted-foreground">Faltas</p><p class="text-2xl font-bold text-rose-600">{{ stats.absent ?? 0 }}</p></CardContent></Card>
        </div>

        <Card>
            <CardHeader><CardTitle>Historial</CardTitle></CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Fecha</TableHead>
                            <TableHead>Materia</TableHead>
                            <TableHead>Estatus</TableHead>
                            <TableHead>Observaciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="record in records.data" :key="record.id">
                            <TableCell>{{ record.date }}</TableCell>
                            <TableCell>{{ record.group_subject?.subject?.name ?? 'General' }}</TableCell>
                            <TableCell>
                                <Badge
                                    :class="record.status === 'present'
                                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                                        : record.status === 'late'
                                            ? 'bg-amber-100 text-amber-700 border-amber-200'
                                            : 'bg-rose-100 text-rose-700 border-rose-200'"
                                >
                                    {{ record.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>{{ record.notes ?? '—' }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="records.links?.length" class="flex items-center justify-center gap-1">
            <template v-for="link in records.links" :key="link.label">
                <Button v-if="link.url" as-child size="sm" :variant="link.active ? 'default' : 'outline'">
                    <Link :href="link.url" v-html="link.label" />
                </Button>
                <Button v-else size="sm" variant="outline" disabled v-html="link.label" />
            </template>
        </div>
    </div>
</template>
