<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Separator } from '@/Components/ui/separator'
import { ArrowLeft, Pencil, MapPin, Phone, Mail, Globe, Users, GraduationCap, User } from 'lucide-vue-next'
import type { School } from '@/types'
import { useSchools } from '@/composables/useSchools'

defineOptions({ layout: AppLayout })

const props = defineProps<{ school: School }>()

const { isToggling, toggleStatus } = useSchools()

const LEVEL_LABELS: Record<string, string> = {
    preescolar: 'Preescolar', primaria: 'Primaria',
    secundaria: 'Secundaria', preparatoria: 'Preparatoria',
    universidad: 'Universidad',
}

function initials(name: string | null | undefined): string {
    if (!name) return 'ES'
    return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
}
</script>

<template>
    <Head :title="school.name" />

    <div class="max-w-4xl space-y-6">
        <!-- Encabezado -->
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" as="a" :href="route('admin.schools.index')">
                    <ArrowLeft class="size-4" />
                </Button>
                <!-- Avatar nativo -->
                <div class="size-16 rounded-xl overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                    <img
                        v-if="school.logo_url"
                        :src="school.logo_url"
                        :alt="school.name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="size-full rounded-xl bg-primary/10 text-primary flex items-center justify-center text-lg font-bold"
                    >
                        {{ initials(school.name) }}
                    </div>
                </div>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">{{ school.name }}</h1>
                    <div class="flex items-center gap-2 mt-1">
                        <p class="text-sm text-muted-foreground">/s/{{ school.slug }}</p>
                        <Badge :variant="school.active ? 'default' : 'secondary'">
                            {{ school.active ? 'Activa' : 'Inactiva' }}
                        </Badge>
                    </div>
                </div>
            </div>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    :disabled="isToggling"
                    @click="toggleStatus(school.id)"
                >
                    {{ school.active ? 'Desactivar' : 'Activar' }}
                </Button>
                <Button as="a" :href="route('admin.schools.edit', { school: school.slug })">
                    <Pencil class="size-4 mr-2" /> Editar
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <!-- Datos de contacto -->
            <Card>
                <CardHeader><CardTitle class="text-base">Contacto</CardTitle></CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div v-if="school.phone" class="flex items-center gap-2">
                        <Phone class="size-4 text-muted-foreground" />
                        <span>{{ school.phone }}</span>
                    </div>
                    <div v-if="school.email" class="flex items-center gap-2">
                        <Mail class="size-4 text-muted-foreground" />
                        <a :href="`mailto:${school.email}`" class="hover:underline">{{ school.email }}</a>
                    </div>
                    <div v-if="school.website" class="flex items-center gap-2">
                        <Globe class="size-4 text-muted-foreground" />
                        <a :href="school.website" target="_blank" class="hover:underline truncate">{{ school.website }}</a>
                    </div>
                    <div v-if="school.director_name" class="flex items-center gap-2">
                        <User class="size-4 text-muted-foreground" />
                        <span>{{ school.director_name }}</span>
                    </div>
                    <p v-if="!school.phone && !school.email && !school.website"
                       class="text-muted-foreground text-xs">
                        Sin datos de contacto registrados.
                    </p>
                </CardContent>
            </Card>

            <!-- Dirección -->
            <Card>
                <CardHeader><CardTitle class="text-base">Dirección</CardTitle></CardHeader>
                <CardContent class="text-sm">
                    <div class="flex items-start gap-2">
                        <MapPin class="size-4 text-muted-foreground mt-0.5 shrink-0" />
                        <div>
                            <p v-if="school.address">{{ school.address }}</p>
                            <p>{{ [school.city, school.state, school.postal_code].filter(Boolean).join(', ') }}</p>
                        </div>
                    </div>
                    <p v-if="!school.address && !school.city" class="text-muted-foreground text-xs mt-1">
                        Sin dirección registrada.
                    </p>
                </CardContent>
            </Card>

            <!-- Configuración académica -->
            <Card>
                <CardHeader><CardTitle class="text-base">Configuración académica</CardTitle></CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="flex items-center gap-2">
                        <Users class="size-4 text-muted-foreground" />
                        <span>Límite: {{ school.max_students.toLocaleString('es-MX') }} alumnos</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <GraduationCap class="size-4 text-muted-foreground" />
                        <div class="flex flex-wrap gap-1">
                            <Badge
                                v-for="lv in school.education_levels"
                                :key="lv"
                                variant="outline"
                                class="text-xs"
                            >
                                {{ LEVEL_LABELS[lv] ?? lv }}
                            </Badge>
                        </div>
                    </div>
                    <Separator />
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Plan contratado</span>
                        <Badge class="capitalize">{{ $label(school.plan) }}</Badge>
                    </div>
                    <div v-if="school.cct" class="flex items-center justify-between">
                        <span class="text-muted-foreground">Clave CCT</span>
                        <span class="font-mono text-xs">{{ school.cct }}</span>
                    </div>
                </CardContent>
            </Card>

            <!-- Estadísticas -->
            <Card>
                <CardHeader><CardTitle class="text-base">Estadísticas</CardTitle></CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Usuarios registrados</span>
                        <span class="font-medium">{{ school.users_count ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Slug / URL</span>
                        <code class="text-xs bg-muted px-1.5 py-0.5 rounded">/s/{{ school.slug }}</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Registrada el</span>
                        <span>{{ new Date(school.created_at).toLocaleDateString('es-MX') }}</span>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
