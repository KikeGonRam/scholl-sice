<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { onMounted } from 'vue'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/Components/ui/table'
import { Separator } from '@/Components/ui/separator'
import { ArrowLeft, Pencil, Play, X, Copy, Lock } from 'lucide-vue-next'
import type { SchoolYear } from '@/types'
import { useSchoolYears } from '@/composables/useSchoolYears'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school     : { id: number; name: string; slug: string }
    schoolYear : SchoolYear
}>()

const { isProcessing, activate, close, cloneYear } =
    useSchoolYears(props.school.slug)

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Ciclos escolares',
          href: route('school.school-years.index', props.school.slug) },
        { label: props.schoolYear.name },
    ])
})

const PERIOD_STATUS: Record<string, string> = {
    pending: 'Pendiente',
    active : 'Activo',
    closed : 'Cerrado',
}

const PERIOD_STATUS_VARIANTS: Record<string,
    'default' | 'secondary' | 'outline'> = {
    pending: 'outline',
    active : 'default',
    closed : 'secondary',
}

function fmt(date: string | null): string {
    if (!date) return '—'
    return new Date(date + 'T12:00:00').toLocaleDateString('es-MX', {
        day: '2-digit', month: 'long', year: 'numeric',
    })
}
</script>

<template>
    <Head :title="`Ciclo ${schoolYear.name}`" />

    <div class="max-w-4xl space-y-6">
        <!-- Encabezado -->
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" as-child>
                    <Link :href="route('school.school-years.index', school.slug)">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-semibold tracking-tight">
                            Ciclo {{ schoolYear.name }}
                        </h1>
                        <Badge v-if="schoolYear.is_current" variant="default">
                            Actual
                        </Badge>
                    </div>
                    <p class="text-sm text-muted-foreground mt-0.5">
                        {{ school.name }}
                    </p>
                </div>
            </div>

            <!-- Acciones -->
            <div class="flex gap-2 flex-wrap justify-end">
                <Button
                    v-if="$can('planning') && (schoolYear.is_editable)"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="route('school.school-years.edit',
                        { school: school.slug, school_year: schoolYear.id })">
                        <Pencil class="size-4 mr-1.5" /> Editar
                    </Link>
                </Button>
                <Button
                    v-if="$can('planning') && (schoolYear.can_activate)"
                    variant="outline"
                    size="sm"
                    :disabled="isProcessing"
                    @click="activate(schoolYear.id)"
                >
                    <Play class="size-4 mr-1.5" /> Activar
                </Button>
                <Button
                    v-if="$can('planning') && (schoolYear.can_close)"
                    variant="outline"
                    size="sm"
                    :disabled="isProcessing"
                    @click="close(schoolYear.id, schoolYear.name)"
                >
                    <X class="size-4 mr-1.5" /> Cerrar ciclo
                </Button>
                <Button v-if="$can('planning')"
                    variant="ghost"
                    size="sm"
                    :disabled="isProcessing"
                    @click="cloneYear(schoolYear.id)"
                >
                    <Copy class="size-4 mr-1.5" /> Clonar
                </Button>
            </div>
        </div>

        <!-- Info general -->
        <Card>
            <CardContent class="pt-6">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                    <div>
                        <p class="text-muted-foreground">Inicio</p>
                        <p class="font-medium">{{ fmt(schoolYear.start_date) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Fin</p>
                        <p class="font-medium">{{ fmt(schoolYear.end_date) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Tipo de período</p>
                        <p class="font-medium capitalize">{{ $label(schoolYear.period_type) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Total períodos</p>
                        <p class="font-medium">{{ schoolYear.periods_count }}</p>
                    </div>
                </div>
                <div v-if="schoolYear.notes" class="mt-4 pt-4 border-t text-sm">
                    <p class="text-muted-foreground">Notas</p>
                    <p class="mt-1">{{ schoolYear.notes }}</p>
                </div>
            </CardContent>
        </Card>

        <!-- Períodos -->
        <section class="space-y-3">
            <h2 class="font-medium">Períodos del ciclo</h2>
            <Separator />
            <div class="rounded-lg border overflow-hidden">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>#</TableHead>
                            <TableHead>Período</TableHead>
                            <TableHead>Inicio</TableHead>
                            <TableHead>Fin</TableHead>
                            <TableHead>Límite calificaciones</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="w-8" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="period in schoolYear.periods"
                            :key="period.id"
                        >
                            <TableCell class="text-muted-foreground">
                                {{ period.number }}
                            </TableCell>
                            <TableCell class="font-medium">{{ period.name }}</TableCell>
                            <TableCell class="text-sm">{{ fmt(period.start_date) }}</TableCell>
                            <TableCell class="text-sm">{{ fmt(period.end_date) }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ fmt(period.grades_deadline) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="PERIOD_STATUS_VARIANTS[period.status]">
                                    {{ PERIOD_STATUS[period.status] ?? period.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Lock
                                    v-if="period.grades_locked"
                                    class="size-3.5 text-muted-foreground"
                                />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
        </section>
    </div>
</template>
