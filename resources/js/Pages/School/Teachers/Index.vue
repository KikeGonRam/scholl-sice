<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { useDebounceFn } from '@vueuse/core'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import StatCard from '@/Components/ui/StatCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Badge } from '@/Components/ui/badge'
import {
    Select, SelectContent, SelectGroup, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'
import { Plus, Search, X, Users, UserCheck, UserX, Eye, Pencil, Trash2 } from 'lucide-vue-next'
import type { PaginatedData, Teacher } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    teachers: PaginatedData<Teacher>
    filters: { search?: string; status?: string; contract_type?: string }
    stats: { total: number; active: number; withdrawn: number }
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Docentes' },
    ])
})

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? 'all')
const contractType = ref(props.filters.contract_type ?? 'all')

function applyFilters() {
    router.get(route('school.teachers.index', props.school.slug), {
        search: search.value || undefined,
        status: status.value !== 'all' ? status.value : undefined,
        contract_type: contractType.value !== 'all' ? contractType.value : undefined,
    }, { preserveState: true, replace: true })
}

const debouncedSearch = useDebounceFn(applyFilters, 350)
watch(search, debouncedSearch)
watch([status, contractType], applyFilters)

function clearFilters() {
    search.value = ''
    status.value = 'all'
    contractType.value = 'all'
    applyFilters()
}

function removeTeacher(id: number, name: string) {
    if (!confirm(`Eliminar al docente \"${name}\"?`)) return

    router.delete(route('school.teachers.destroy', { school: props.school.slug, teacher: id }))
}
</script>

<template>
    <Head title="Docentes" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Docentes</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ teachers.total }} docente{{ teachers.total !== 1 ? 's' : '' }}
                </p>
            </div>
            <Button v-if="$can('enrollment')" as-child>
                <Link :href="route('school.teachers.create', school.slug)">
                    <Plus class="size-4 mr-2" /> Nuevo docente
                </Link>
            </Button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <StatCard title="Total" :value="stats.total" :icon-component="Users" />
            <StatCard title="Activos" :value="stats.active" :icon-component="UserCheck" />
            <StatCard title="Bajas" :value="stats.withdrawn" :icon-component="UserX" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                <Input v-model="search" placeholder="Buscar por nombre, RFC o CURP..." class="pl-8" />
            </div>

            <Select v-model="status">
                <SelectTrigger class="w-[140px]"><SelectValue placeholder="Estado" /></SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos los estados</SelectItem>
                        <SelectItem value="active">Activos</SelectItem>
                        <SelectItem value="inactive">Inactivos</SelectItem>
                        <SelectItem value="withdrawn">Bajas</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Select v-model="contractType">
                <SelectTrigger class="w-[160px]"><SelectValue placeholder="Contrato" /></SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos los tipos</SelectItem>
                        <SelectItem value="base">Base</SelectItem>
                        <SelectItem value="interino">Interino</SelectItem>
                        <SelectItem value="hora-clase">Hora-clase</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Button v-if="search || (status && status !== 'all') || (contractType && contractType !== 'all')" variant="ghost" size="icon" @click="clearFilters">
                <X class="size-4" />
            </Button>
        </div>

        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Docente</TableHead>
                        <TableHead>Contacto</TableHead>
                        <TableHead>Especialidad</TableHead>
                        <TableHead>Contrato</TableHead>
                        <TableHead>Estado</TableHead>
                        <TableHead class="text-right">Acciones</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="teacher in teachers.data" :key="teacher.id">
                        <TableCell class="font-medium">{{ teacher.full_name }}</TableCell>
                        <TableCell>{{ teacher.email ?? teacher.phone ?? '—' }}</TableCell>
                        <TableCell>{{ teacher.specialty ?? '—' }}</TableCell>
                        <TableCell class="capitalize">{{ $label(teacher.contract_type) }}</TableCell>
                        <TableCell>
                            <Badge :variant="teacher.status === 'active' ? 'default' : (teacher.status === 'withdrawn' ? 'destructive' : 'secondary')">
                                {{ $label(teacher.status) }}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-right">
                            <div class="inline-flex gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('school.teachers.show', { school: school.slug, teacher: teacher.id })"><Eye class="size-4" /></Link>
                                </Button>
                                <Button v-if="$can('enrollment')" variant="ghost" size="icon" as-child>
                                    <Link :href="route('school.teachers.edit', { school: school.slug, teacher: teacher.id })"><Pencil class="size-4" /></Link>
                                </Button>
                                <Button v-if="$can('enrollment')" variant="ghost" size="icon" class="text-destructive" @click="removeTeacher(teacher.id, teacher.full_name)">
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!teachers.data.length">
                        <TableCell colspan="6" class="text-center py-10 text-sm text-muted-foreground">
                            Sin docentes registrados.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <Pagination v-if="teachers.last_page > 1" :links="teachers.links" />
    </div>
</template>
