<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { useDebounceFn } from '@vueuse/core'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import StudentCard from '@/Components/Students/StudentCard.vue'
import StatCard from '@/Components/ui/StatCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import {
    Select, SelectContent, SelectGroup, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import { Plus, Search, X, Users, UserCheck, UserX } from 'lucide-vue-next'
import type { Student, PaginatedData } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school   : { id: number; name: string; slug: string; logo_url?: string | null }
    students : PaginatedData<Student>
    filters  : { search?: string; status?: string; level?: string; grade?: string }
    stats    : { total: number; active: number; withdrawn: number }
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Alumnos' },
    ])
})

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? 'all')
const level  = ref(props.filters.level  ?? 'all')
const grade  = ref(props.filters.grade  ?? 'all')

function applyFilters() {
    router.get(
        route('school.students.index', props.school.slug),
        {
            search: search.value || undefined,
            status: status.value !== 'all' ? status.value : undefined,
            level:  level.value !== 'all' ? level.value : undefined,
            grade:  grade.value !== 'all' ? grade.value : undefined,
        },
        { preserveState: true, replace: true }
    )
}

const debouncedSearch = useDebounceFn(applyFilters, 350)
watch(search, debouncedSearch)
watch([status, level, grade], applyFilters)

function clearFilters() {
    search.value = ''
    status.value = 'all'
    level.value  = 'all'
    grade.value  = 'all'
    applyFilters()
}

const hasFilters = () => search.value || status.value !== 'all' || level.value !== 'all' || grade.value !== 'all'
</script>

<template>
    <Head title="Alumnos" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Alumnos</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ students.total }} alumno{{ students.total !== 1 ? 's' : '' }} registrado{{ students.total !== 1 ? 's' : '' }}
                </p>
            </div>
            <Button v-if="$can('enrollment')" as-child>
                <Link :href="route('school.students.create', school.slug)">
                    <Plus class="size-4 mr-2" /> Nuevo alumno
                </Link>
            </Button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <StatCard
                title="Total alumnos"
                :value="stats.total"
                :icon-component="Users"
                icon-class="bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-400"
            />
            <StatCard
                title="Activos"
                :value="stats.active"
                :icon-component="UserCheck"
                icon-class="bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400"
            />
            <StatCard
                title="Bajas"
                :value="stats.withdrawn"
                :icon-component="UserX"
                icon-class="bg-red-100 text-red-600 dark:bg-red-950 dark:text-red-400"
            />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                <Input
                    v-model="search"
                    placeholder="Buscar por nombre, matrícula o CURP..."
                    class="pl-8"
                />
            </div>

            <Select v-model="status">
                <SelectTrigger class="w-[140px]">
                    <SelectValue placeholder="Estado" />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos</SelectItem>
                        <SelectItem value="active">Activos</SelectItem>
                        <SelectItem value="withdrawn">Bajas</SelectItem>
                        <SelectItem value="inactive">Inactivos</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Select v-model="level">
                <SelectTrigger class="w-[150px]">
                    <SelectValue placeholder="Nivel" />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="all">Todos</SelectItem>
                        <SelectItem value="preescolar">Preescolar</SelectItem>
                        <SelectItem value="primaria">Primaria</SelectItem>
                        <SelectItem value="secundaria">Secundaria</SelectItem>
                        <SelectItem value="preparatoria">Preparatoria</SelectItem>
                        <SelectItem value="universidad">Universidad</SelectItem>
                    </SelectGroup>
                </SelectContent>
            </Select>

            <Button v-if="hasFilters()" variant="ghost" size="icon" @click="clearFilters">
                <X class="size-4" />
            </Button>
        </div>

        <div
            v-if="students.data.length"
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
        >
            <StudentCard
                v-for="student in students.data"
                :key="student.id"
                :student="student"
                :school-slug="school.slug"
            />
        </div>

        <div v-else class="flex flex-col items-center justify-center py-20 text-center">
            <Users class="size-10 text-muted-foreground/30 mb-3" />
            <p class="text-muted-foreground text-sm">
                No se encontraron alumnos con los filtros aplicados.
            </p>
            <Button variant="link" @click="clearFilters" class="mt-2">
                Limpiar filtros
            </Button>
        </div>

        <div
            v-if="students.last_page > 1"
            class="flex items-center justify-center gap-1"
        >
            <template v-for="link in students.links" :key="link.label">
                <Button
                    v-if="link.url"
                    :variant="link.active ? 'default' : 'outline'"
                    size="sm"
                    @click="router.visit(link.url)"
                    v-html="link.label"
                />
                <Button
                    v-else
                    variant="outline"
                    size="sm"
                    disabled
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>