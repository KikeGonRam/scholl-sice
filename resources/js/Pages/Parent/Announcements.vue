<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Megaphone, Calendar, User } from 'lucide-vue-next'

defineOptions({ layout: ParentLayout })

const props = defineProps<{
    announcements: any
}>()

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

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
</script>

<template>
    <Head title="Avisos y Anuncios" />

    <div class="space-y-6">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Avisos y Anuncios</h1>
            <p class="text-sm text-muted-foreground mt-1">
                Comunicados de las escuelas de tus hijos
            </p>
        </div>

        <!-- Lista de anuncios -->
        <div class="grid grid-cols-1 gap-4">
            <Card v-for="announcement in announcements.data" :key="announcement.id">
                <CardHeader>
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-2">
                            <Megaphone class="size-4 text-muted-foreground" />
                            <CardTitle class="text-lg">
                                {{ announcement.title }}
                            </CardTitle>
                            <Badge :variant="getTypeBadgeVariant(announcement.type)">
                                {{ getTypeLabel(announcement.type) }}
                            </Badge>
                        </div>
                    </div>
                    <CardDescription class="flex items-center gap-4 mt-2">
                        <span class="flex items-center gap-1">
                            <Calendar class="size-3" />
                            {{ formatDate(announcement.published_at) }}
                        </span>
                        <span v-if="announcement.author" class="flex items-center gap-1 text-muted-foreground">
                            <User class="size-3" />
                            {{ announcement.author.name }}
                        </span>
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>

        <!-- Paginación -->
        <div v-if="announcements.last_page > 1" class="flex justify-center gap-2">
            <Button variant="outline" size="sm" :disabled="!announcements.prev_page_url" @click="router.get(announcements.prev_page_url)">
                Anterior
            </Button>
            <span class="flex items-center px-4 text-sm">
                Página {{ announcements.current_page }} de {{ announcements.last_page }}
            </span>
            <Button variant="outline" size="sm" :disabled="!announcements.next_page_url" @click="router.get(announcements.next_page_url)">
                Siguiente
            </Button>
        </div>

        <!-- Sin anuncios -->
        <div v-if="announcements.total === 0" class="rounded-lg border border-dashed p-8 text-center">
            <Megaphone class="mx-auto size-12 text-muted-foreground" />
            <h3 class="mt-4 text-lg font-semibold">No hay anuncios</h3>
            <p class="text-muted-foreground mt-1">
                No hay comunicados disponibles en este momento
            </p>
        </div>
    </div>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3'

export default {
    setup() {
        return { router }
    }
}
</script>
