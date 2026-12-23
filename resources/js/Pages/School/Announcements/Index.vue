<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Input } from '@/Components/ui/input'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu'
import { Plus, Search, MoreVertical, Pin, Megaphone, Calendar, Eye } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import type { PaginatedData } from '@/types'
import { parseDate } from '@/lib/dates'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    announcements: PaginatedData<{
        id: number
        title: string
        content: string
        type: string
        is_pinned: boolean
        is_active: boolean
        published_at: string
        expires_at: string | null
        reads_count: number
        author: { id: number; name: string } | null
    }>
    filters: { type?: string; search?: string }
    types: Record<string, string>
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Comunicados' },
    ])
})

const search = ref(props.filters.search ?? '')
const typeFilter = ref(props.filters.type ?? 'all')

watch([search, typeFilter], () => {
    router.get(
        route('school.announcements.index', props.school.slug),
        {
            search: search.value || undefined,
            type: typeFilter.value === 'all' ? undefined : typeFilter.value,
        },
        { preserveState: true, replace: true }
    )
})

function getTypeBadgeVariant(type: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (type) {
        case 'urgent': return 'destructive'
        case 'event': return 'default'
        case 'academic': return 'outline'
        case 'administrative': return 'secondary'
        default: return 'outline'
    }
}

function getTypeLabel(type: string): string {
    const labels: Record<string, string> = {
        general: 'General',
        academic: 'Académico',
        administrative: 'Administrativo',
        event: 'Evento',
        urgent: 'Urgente',
    }
    return labels[type] || type
}

function getTypeIcon(type: string) {
    return Megaphone
}

function formatDate(dateString: string): string {
    return parseDate(dateString).toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    })
}

function togglePin(announcement: typeof props.announcements.data[0]) {
    router.patch(route('school.announcements.toggle-pin', [props.school.slug, announcement.id]))
}

function deleteAnnouncement(announcement: typeof props.announcements.data[0]) {
    if (confirm(`¿Estás seguro de eliminar el comunicado "${announcement.title}"?`)) {
        router.delete(route('school.announcements.destroy', [props.school.slug, announcement.id]))
    }
}
</script>

<template>
    <Head title="Comunicados" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Comunicados</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Comunica información importante a la comunidad escolar
                </p>
            </div>
            <Button v-if="$can('enrollment')" as-child>
                <Link :href="route('school.announcements.create', school.slug)">
                    <Plus class="size-4 mr-2" />
                    Nuevo Comunicado
                </Link>
            </Button>
        </div>

        <!-- Filtros -->
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Filtros</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground" />
                        <Input 
                            v-model="search"
                            placeholder="Buscar comunicados..."
                            class="pl-9"
                        />
                    </div>
                    <Select v-model="typeFilter">
                        <SelectTrigger>
                            <SelectValue placeholder="Todos los tipos" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Todos los tipos</SelectItem>
                            <SelectItem v-for="(label, key) in types" :key="key" :value="key">
                                {{ label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Lista de comunicados -->
        <div class="grid grid-cols-1 gap-4">
            <Card v-for="announcement in announcements.data" :key="announcement.id" 
                  :class="['transition-all hover:shadow-md', announcement.is_pinned ? 'border-primary/50 bg-primary/5 dark:bg-primary/10' : '']">
                <CardHeader>
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-2 flex-1">
                            <Pin v-if="announcement.is_pinned" class="size-4 text-primary" />
                            <CardTitle class="text-lg flex items-center gap-2">
                                <component :is="getTypeIcon(announcement.type)" class="size-4 text-muted-foreground" />
                                {{ announcement.title }}
                            </CardTitle>
                            <Badge :variant="getTypeBadgeVariant(announcement.type)">
                                {{ getTypeLabel(announcement.type) }}
                            </Badge>
                            <Badge v-if="!announcement.is_active" variant="secondary">
                                Inactivo
                            </Badge>
                        </div>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button variant="ghost" size="icon">
                                    <MoreVertical class="size-4" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem as-child>
                                    <Link :href="route('school.announcements.show', [school.slug, announcement.id])">
                                        <Eye class="size-4 mr-2" />
                                        Ver
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem v-if="$can('enrollment')" as-child>
                                    <Link :href="route('school.announcements.edit', [school.slug, announcement.id])">
                                        Editar
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem v-if="$can('enrollment')" @click="togglePin(announcement)">
                                    <Pin class="size-4 mr-2" />
                                    {{ announcement.is_pinned ? 'Desfijar' : 'Fijar' }}
                                </DropdownMenuItem>
                                <DropdownMenuItem v-if="$can('enrollment')" 
                                    @click="deleteAnnouncement(announcement)"
                                    class="text-destructive"
                                >
                                    Eliminar
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                    <CardDescription class="flex items-center gap-4 mt-2">
                        <span class="flex items-center gap-1">
                            <Calendar class="size-3" />
                            Publicado: {{ formatDate(announcement.published_at) }}
                        </span>
                        <span v-if="announcement.expires_at" class="flex items-center gap-1">
                            <Calendar class="size-3" />
                            Expira: {{ formatDate(announcement.expires_at) }}
                        </span>
                        <span class="flex items-center gap-1">
                            <Eye class="size-3" />
                            {{ announcement.reads_count }} lecturas
                        </span>
                        <span v-if="announcement.author" class="text-muted-foreground">
                            por {{ announcement.author.name }}
                        </span>
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <p class="text-muted-foreground line-clamp-3">
                        {{ announcement.content }}
                    </p>
                    <div class="mt-4">
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="route('school.announcements.show', [school.slug, announcement.id])">
                                Leer más →
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Paginación -->
        <div v-if="announcements.last_page > 1" class="flex justify-center gap-2">
            <Button 
                variant="outline" 
                size="sm"
                :disabled="announcements.current_page === 1"
                @click="router.get(announcements.prev_page_url ?? '')"
            >
                Anterior
            </Button>
            <span class="flex items-center px-4 text-sm">
                Página {{ announcements.current_page }} de {{ announcements.last_page }}
            </span>
            <Button 
                variant="outline" 
                size="sm"
                :disabled="announcements.current_page === announcements.last_page"
                @click="router.get(announcements.next_page_url ?? '')"
            >
                Siguiente
            </Button>
        </div>

        <!-- Sin comunicados -->
        <div v-if="announcements.total === 0" class="rounded-lg border border-dashed p-8 text-center">
            <Megaphone class="mx-auto size-12 text-muted-foreground" />
            <h3 class="mt-4 text-lg font-semibold">No hay comunicados</h3>
            <p class="text-muted-foreground mt-1">
                Crea el primer comunicado para comunicar información importante
            </p>
            <Button v-if="$can('enrollment')" as-child class="mt-4">
                <Link :href="route('school.announcements.create', school.slug)">
                    <Plus class="size-4 mr-2" />
                    Crear primer comunicado
                </Link>
            </Button>
        </div>
    </div>
</template>
