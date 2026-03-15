<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { ArrowLeft, Calendar, Clock, Eye, Pin, User, Tag, Users } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    announcement: {
        id: number
        title: string
        content: string
        type: string
        target_audience: string[] | null
        education_levels: string[] | null
        group_ids: string[] | null
        is_pinned: boolean
        is_active: boolean
        published_at: string
        expires_at: string | null
        views_count: number
        author: {
            first_name: string
            last_name: string
            email?: string
        } | null
    }
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Anuncios', href: route('school.announcements.index', props.school.slug) },
        { label: props.announcement.title },
    ])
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

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    })
}

function goBack() {
    router.get(route('school.announcements.index', props.school.slug))
}
</script>

<template>
    <Head :title="announcement.title" />

    <div class="space-y-6">
        <!-- Header con navegación -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" @click="goBack">
                    <ArrowLeft class="size-5" />
                </Button>
                <div class="flex items-center gap-2">
                    <Pin v-if="announcement.is_pinned" class="size-5 text-primary" />
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ announcement.title }}
                    </h1>
                    <Badge :variant="getTypeBadgeVariant(announcement.type)">
                        {{ getTypeLabel(announcement.type) }}
                    </Badge>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" as-child>
                    <Link :href="route('school.announcements.edit', [school.slug, announcement.id])">
                        Editar
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Metadatos -->
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Información</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="flex items-center gap-2">
                        <Calendar class="size-4 text-muted-foreground" />
                        <div>
                            <div class="text-xs text-muted-foreground">Publicado</div>
                            <div class="text-sm font-medium">{{ formatDate(announcement.published_at) }}</div>
                        </div>
                    </div>
                    <div v-if="announcement.expires_at" class="flex items-center gap-2">
                        <Clock class="size-4 text-muted-foreground" />
                        <div>
                            <div class="text-xs text-muted-foreground">Expira</div>
                            <div class="text-sm font-medium">{{ formatDate(announcement.expires_at) }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Eye class="size-4 text-muted-foreground" />
                        <div>
                            <div class="text-xs text-muted-foreground">Vistas</div>
                            <div class="text-sm font-medium">{{ announcement.views_count }}</div>
                        </div>
                    </div>
                    <div v-if="announcement.author" class="flex items-center gap-2">
                        <User class="size-4 text-muted-foreground" />
                        <div>
                            <div class="text-xs text-muted-foreground">Autor</div>
                            <div class="text-sm font-medium">
                                {{ announcement.author.first_name }} {{ announcement.author.last_name }}
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Contenido -->
        <Card>
            <CardHeader>
                <CardTitle>Contenido</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="prose prose-sm dark:prose-invert max-w-none">
                    <p class="whitespace-pre-wrap text-muted-foreground leading-relaxed">
                        {{ announcement.content }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- Audiencia y filtros -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <!-- Audiencia objetivo -->
            <Card v-if="announcement.target_audience && announcement.target_audience.length > 0">
                <CardHeader class="pb-3">
                    <div class="flex items-center gap-2">
                        <Users class="size-4 text-muted-foreground" />
                        <CardTitle class="text-base">Audiencia</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap gap-2">
                        <Badge v-for="audience in announcement.target_audience" :key="audience" variant="secondary">
                            {{ audience }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>

            <!-- Niveles educativos -->
            <Card v-if="announcement.education_levels && announcement.education_levels.length > 0">
                <CardHeader class="pb-3">
                    <div class="flex items-center gap-2">
                        <Tag class="size-4 text-muted-foreground" />
                        <CardTitle class="text-base">Niveles</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap gap-2">
                        <Badge v-for="level in announcement.education_levels" :key="level" variant="outline">
                            {{ level }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>

            <!-- Grupos -->
            <Card v-if="announcement.group_ids && announcement.group_ids.length > 0">
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Grupos</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-sm text-muted-foreground">
                        {{ announcement.group_ids.length }} grupo{{ announcement.group_ids.length !== 1 ? 's' : '' }} seleccionado{{ announcement.group_ids.length !== 1 ? 's' : '' }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Estado -->
        <Card :class="!announcement.is_active ? 'border-destructive/50' : ''">
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Estado</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="flex items-center gap-4">
                    <Badge :variant="announcement.is_active ? 'default' : 'secondary'">
                        {{ announcement.is_active ? 'Activo' : 'Inactivo' }}
                    </Badge>
                    <Badge v-if="announcement.is_pinned" variant="outline">
                        <Pin class="size-3 mr-1" />
                        Fijado
                    </Badge>
                    <Badge v-if="announcement.expires_at" variant="outline">
                        Expira: {{ formatDate(announcement.expires_at) }}
                    </Badge>
                </div>
            </CardContent>
        </Card>

        <!-- Acciones -->
        <div class="flex justify-end gap-2">
            <Button variant="outline" as-child>
                <Link :href="route('school.announcements.index', school.slug)">
                    Volver a la lista
                </Link>
            </Button>
            <Button as-child>
                <Link :href="route('school.announcements.edit', [school.slug, announcement.id])">
                    Editar Anuncio
                </Link>
            </Button>
        </div>
    </div>
</template>
