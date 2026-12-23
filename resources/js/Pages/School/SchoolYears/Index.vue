<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { onMounted } from 'vue'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem,
    DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu'
import {
    Plus, MoreVertical, Eye, Pencil, Play,
    X, Copy, Trash2, CalendarDays,
} from 'lucide-vue-next'
import type { SchoolYear, PaginatedData } from '@/types'
import { useSchoolYears } from '@/composables/useSchoolYears'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYears: PaginatedData<SchoolYear>
    current: SchoolYear | null
}>()

const { isProcessing, activate, close, cloneYear, deleteYear } =
    useSchoolYears(props.school.slug)

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name, href: route('school.dashboard', props.school.slug) },
        { label: 'Ciclos escolares' },
    ])
})

const STATUS_LABELS: Record<string, string> = {
    draft : 'Borrador',
    active: 'Activo',
    closed: 'Cerrado',
}

const STATUS_VARIANTS: Record<string, 'default' | 'secondary' | 'outline' | 'destructive'> = {
    draft : 'outline',
    active: 'default',
    closed: 'secondary',
}

const PERIOD_LABELS: Record<string, string> = {
    bimestral    : 'Bimestral',
    trimestral   : 'Trimestral',
    cuatrimestral: 'Cuatrimestral',
    semestral    : 'Semestral',
}

const LEVEL_LABELS: Record<string, string> = {
    preescolar  : 'Preescolar',
    primaria    : 'Primaria',
    secundaria  : 'Secundaria',
    preparatoria: 'Preparatoria',
    universidad : 'Universidad',
    general     : 'General',
}

function fmt(date: string): string {
    return new Date(date + 'T12:00:00').toLocaleDateString('es-MX', {
        day: '2-digit', month: 'short', year: 'numeric',
    })
}
</script>

<template>
    <Head title="Ciclos escolares" />

    <div class="space-y-6">
        <!-- Encabezado -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Ciclos escolares</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ schoolYears.total }} ciclo{{ schoolYears.total !== 1 ? 's' : '' }} registrado{{ schoolYears.total !== 1 ? 's' : '' }}
                </p>
            </div>
            <Button v-if="$can('planning')" as-child>
                <Link :href="route('school.school-years.create', school.slug)">
                    <Plus class="size-4 mr-2" /> Nuevo ciclo
                </Link>
            </Button>
        </div>

        <!-- Ciclo actual -->
        <Card v-if="current" class="border-primary/40 bg-primary/5">
            <CardHeader class="pb-2">
                <CardTitle class="text-sm font-medium text-primary flex items-center gap-2">
                    <CalendarDays class="size-4" />
                    Ciclo activo actual
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <p class="text-xl font-bold">{{ current.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ fmt(current.start_date) }} — {{ fmt(current.end_date) }}
                            · {{ PERIOD_LABELS[current.period_type] }}
                            · {{ current.periods_count }} períodos
                        </p>
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="route('school.school-years.show',
                            { school: school.slug, school_year: current.id })">
                            <Eye class="size-4 mr-2" /> Ver detalle
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Tabla -->
        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Ciclo</TableHead>
                        <TableHead>Nivel</TableHead>
                        <TableHead>Período</TableHead>
                        <TableHead>Fechas</TableHead>
                        <TableHead>Períodos</TableHead>
                        <TableHead>Estado</TableHead>
                        <TableHead class="w-12" />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="year in schoolYears.data"
                        :key="year.id"
                        :class="{ 'bg-primary/5': year.is_current }"
                    >
                        <TableCell class="font-medium">
                            {{ year.name }}
                            <span v-if="year.is_current"
                                  class="ml-2 text-[10px] text-primary font-semibold uppercase">
                                actual
                            </span>
                        </TableCell>
                        <TableCell>{{ LEVEL_LABELS[year.education_level] ?? year.education_level }}</TableCell>
                        <TableCell>{{ PERIOD_LABELS[year.period_type] ?? year.period_type }}</TableCell>
                        <TableCell class="text-sm text-muted-foreground">
                            {{ fmt(year.start_date) }} — {{ fmt(year.end_date) }}
                        </TableCell>
                        <TableCell>{{ year.periods_count }}</TableCell>
                        <TableCell>
                            <Badge :variant="STATUS_VARIANTS[year.status]">
                                {{ STATUS_LABELS[year.status] ?? year.status }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button variant="ghost" size="icon" class="size-7">
                                        <MoreVertical class="size-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44">
                                    <DropdownMenuItem as-child>
                                        <Link :href="route('school.school-years.show',
                                            { school: school.slug, school_year: year.id })">
                                            <Eye class="size-4 mr-2" /> Ver detalle
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="$can('planning') && (year.is_editable)"
                                        as-child
                                    >
                                        <Link :href="route('school.school-years.edit',
                                            { school: school.slug, school_year: year.id })">
                                            <Pencil class="size-4 mr-2" /> Editar
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        v-if="$can('planning') && (year.can_activate)"
                                        :disabled="isProcessing"
                                        @click="activate(year.id)"
                                    >
                                        <Play class="size-4 mr-2" /> Activar
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="$can('planning') && (year.can_close)"
                                        :disabled="isProcessing"
                                        @click="close(year.id, year.name)"
                                    >
                                        <X class="size-4 mr-2" /> Cerrar ciclo
                                    </DropdownMenuItem>
                                    <DropdownMenuItem v-if="$can('planning')"
                                        :disabled="isProcessing"
                                        @click="cloneYear(year.id)"
                                    >
                                        <Copy class="size-4 mr-2" /> Clonar
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator v-if="year.is_editable" />
                                    <DropdownMenuItem
                                        v-if="$can('planning') && (year.is_editable)"
                                        class="text-destructive focus:text-destructive"
                                        :disabled="isProcessing"
                                        @click="deleteYear(year.id)"
                                    >
                                        <Trash2 class="size-4 mr-2" /> Eliminar
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="!schoolYears.data.length">
                        <TableCell colspan="7" class="text-center py-12 text-muted-foreground text-sm">
                            No hay ciclos registrados.
                            <Link
                                :href="route('school.school-years.create', school.slug)"
                                class="text-primary hover:underline ml-1"
                            >
                                Crear el primero
                            </Link>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <Pagination v-if="schoolYears.last_page > 1" :links="schoolYears.links" />
    </div>
</template>
