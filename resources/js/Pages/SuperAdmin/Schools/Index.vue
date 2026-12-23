<script setup lang="ts">
import { ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { useDebounceFn } from '@vueuse/core'
import AppLayout from '@/Layouts/AppLayout.vue'
import SchoolCard from '@/Components/Schools/SchoolCard.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Plus, Search, X } from 'lucide-vue-next'
import type { School, PaginatedData } from '@/types'

defineOptions({ layout: AppLayout })

const props = defineProps<{
    schools: PaginatedData<School>
    filters: {
        search?: string
        plan?: string
        status?: string
        level?: string
    }
}>()

const search = ref(props.filters.search ?? '')
const plan = ref<string | undefined>(props.filters.plan || undefined)
const status = ref<string | undefined>(props.filters.status || undefined)
const level = ref<string | undefined>(props.filters.level || undefined)

function applyFilters() {
    router.get(
        route('admin.schools.index'),
        {
            search: search.value || undefined,
            plan:   plan.value   || undefined,
            status: status.value || undefined,
            level:  level.value  || undefined,
        },
        { preserveState: true, replace: true }
    )
}

const debouncedSearch = useDebounceFn(applyFilters, 350)
watch(search, debouncedSearch)
watch([plan, status, level], applyFilters)

function clearFilters() {
    search.value = ''
    plan.value = undefined
    status.value = undefined
    level.value = undefined
    applyFilters()
}

const hasFilters = () =>
    search.value || plan.value || status.value || level.value
</script>

<template>
    <Head title="Escuelas" />

    <div class="space-y-6">
        <!-- Encabezado -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Escuelas</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ schools.total }} escuela{{ schools.total !== 1 ? 's' : '' }} registrada{{ schools.total !== 1 ? 's' : '' }}
                </p>
            </div>
            <Button :href="route('admin.schools.create')" as="a">
                <Plus class="size-4 mr-2" />
                Nueva escuela
            </Button>
        </div>

        <!-- Filtros -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="absolute left-2.5 top-2.5 size-4 text-muted-foreground" />
                <Input
                    v-model="search"
                    placeholder="Buscar por nombre, CCT o ciudad..."
                    class="pl-8"
                />
            </div>

            <!-- Filtros Select - usando selects nativos para evitar bugs -->
            <select
                v-model="plan"
                class="flex h-10 w-[160px] items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            >
                <option value="" disabled>Plan</option>
                <option value="basic">Basic</option>
                <option value="professional">Professional</option>
                <option value="enterprise">Enterprise</option>
            </select>

            <select
                v-model="status"
                class="flex h-10 w-[140px] items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            >
                <option value="" disabled>Estado</option>
                <option value="true">Activas</option>
                <option value="false">Inactivas</option>
            </select>

            <select
                v-model="level"
                class="flex h-10 w-[160px] items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            >
                <option value="" disabled>Nivel</option>
                <option value="preescolar">Preescolar</option>
                <option value="primaria">Primaria</option>
                <option value="secundaria">Secundaria</option>
                <option value="preparatoria">Preparatoria</option>
                <option value="universidad">Universidad</option>
            </select>

            <Button
                v-if="hasFilters()"
                variant="ghost"
                size="icon"
                @click="clearFilters"
            >
                <X class="size-4" />
            </Button>
        </div>

        <!-- Grid de cards -->
        <div
            v-if="schools.data.length"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <SchoolCard
                v-for="school in schools.data"
                :key="school.id"
                :school="school"
            />
        </div>

        <!-- Estado vacío -->
        <div v-else class="flex flex-col items-center justify-center py-20 text-center">
            <p class="text-muted-foreground text-sm">
                No se encontraron escuelas con los filtros aplicados.
            </p>
            <Button variant="link" @click="clearFilters" class="mt-2">
                Limpiar filtros
            </Button>
        </div>

        <!-- Paginación -->
        <div
            v-if="schools.last_page > 1"
            class="flex items-center justify-center gap-1"
        >
            <template v-for="link in schools.links" :key="link.label">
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
