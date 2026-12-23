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
import { Plus, Search, X, UsersRound, Eye, Pencil, Trash2 } from 'lucide-vue-next'
import type { Group, PaginatedData } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    groups: PaginatedData<Group>
    filters: { search?: string; status?: string; level?: string }
    stats: { total: number; active: number }
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Grupos' },
    ])
})

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? 'all')
const level = ref(props.filters.level ?? 'all')

function applyFilters() {
    router.get(route('school.groups.index', props.school.slug), {
        search: search.value || undefined,
        status: status.value !== 'all' ? status.value : undefined,
        level: level.value !== 'all' ? level.value : undefined,
    }, { preserveState: true, replace: true })
}

const debouncedSearch = useDebounceFn(applyFilters, 350)
watch(search, debouncedSearch)
watch([status, level], applyFilters)

function clearFilters() {
    search.value = ''
    status.value = 'all'
    level.value = 'all'
    applyFilters()
}

function removeGroup(id: number, name: string) {
    if (!confirm(`Eliminar el grupo \"${name}\"?`)) return
    router.delete(route('school.groups.destroy', { school: props.school.slug, group: id }))
}
</script>

<template>
    <Head title="Grupos" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Grupos</h1>
                <p class="text-sm text-muted-foreground mt-1">{{ groups.total }} grupos registrados</p>
            </div>
            <Button v-if="$can('enrollment')" as-child>
                <Link :href="route('school.groups.create', school.slug)"><Plus class="size-4 mr-2" /> Nuevo grupo</Link>
            </Button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <StatCard title="Total" :value="stats.total" :icon-component="UsersRound" />
            <StatCard title="Activos" :value="stats.active" :icon-component="UsersRound" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                <Input v-model="search" placeholder="Buscar por grado o nombre..." class="pl-8" />
            </div>

            <Select v-model="status">
                <SelectTrigger class="w-[140px]"><SelectValue placeholder="Estado" /></SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos</SelectItem>
                        <SelectItem value="active">Activos</SelectItem>
                        <SelectItem value="inactive">Inactivos</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Select v-model="level">
                <SelectTrigger class="w-[180px]"><SelectValue placeholder="Nivel" /></SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos los niveles</SelectItem>
                        <SelectItem value="preescolar">Preescolar</SelectItem>
                        <SelectItem value="primaria">Primaria</SelectItem>
                        <SelectItem value="secundaria">Secundaria</SelectItem>
                        <SelectItem value="preparatoria">Preparatoria</SelectItem>
                        <SelectItem value="universidad">Universidad</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Button v-if="search || status !== 'all' || level !== 'all'" variant="ghost" size="icon" @click="clearFilters"><X class="size-4" /></Button>
        </div>

        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Grupo</TableHead>
                        <TableHead>Ciclo</TableHead>
                        <TableHead>Tutor</TableHead>
                        <TableHead>Capacidad</TableHead>
                        <TableHead>Estado</TableHead>
                        <TableHead class="text-right">Acciones</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="group in groups.data" :key="group.id">
                        <TableCell class="font-medium">{{ group.display_name }}</TableCell>
                        <TableCell>{{ group.school_year_name ?? '—' }}</TableCell>
                        <TableCell>{{ group.tutor_name ?? '—' }}</TableCell>
                        <TableCell>{{ group.capacity ?? '—' }}</TableCell>
                        <TableCell><Badge :variant="group.status === 'active' ? 'default' : 'secondary'">{{ $label(group.status) }}</Badge></TableCell>
                        <TableCell class="text-right">
                            <div class="inline-flex gap-1">
                                <Button variant="ghost" size="icon" as-child><Link :href="route('school.groups.show', { school: school.slug, group: group.id })"><Eye class="size-4" /></Link></Button>
                                <Button v-if="$can('enrollment')" variant="ghost" size="icon" as-child><Link :href="route('school.groups.edit', { school: school.slug, group: group.id })"><Pencil class="size-4" /></Link></Button>
                                <Button v-if="$can('enrollment')" variant="ghost" size="icon" class="text-destructive" @click="removeGroup(group.id, group.display_name)"><Trash2 class="size-4" /></Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!groups.data.length">
                        <TableCell colspan="6" class="text-center py-10 text-sm text-muted-foreground">Sin grupos registrados.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
        <Pagination v-if="groups.last_page > 1" :links="groups.links" />
    </div>
</template>
