<script setup lang="ts">
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardFooter, CardHeader } from '@/Components/ui/card'
import { Pencil, Eye, Trash2, ToggleLeft, ToggleRight, MapPin, Phone, Users } from 'lucide-vue-next'
import type { School } from '@/types'
import { useSchools } from '@/composables/useSchools'

const props = defineProps<{ school: School }>()

const { isToggling, deleteSchool, toggleStatus } = useSchools()

const LEVEL_LABELS: Record<string, string> = {
    preescolar  : 'Preescolar',
    primaria    : 'Primaria',
    secundaria  : 'Secundaria',
    preparatoria: 'Preparatoria',
    universidad : 'Universidad',
}

const PLAN_VARIANTS: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    basic       : 'secondary',
    professional: 'default',
    enterprise  : 'destructive',
}

function initials(name: string | null | undefined): string {
    if (!name) return 'ES'
    return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
}
</script>

<template>
    <Card
        class="group relative flex flex-col overflow-hidden transition-shadow hover:shadow-md"
        :class="{ 'opacity-60': !school.active }"
    >
        <!-- Header -->
        <CardHeader class="flex flex-row items-start gap-3 pb-2">
            <!-- Avatar nativo en lugar de componente reka-ui -->
            <div class="size-12 rounded-lg bg-secondary overflow-hidden shrink-0 flex items-center justify-center">
                <img
                    v-if="school.logo_url"
                    :src="school.logo_url"
                    :alt="school.name"
                    class="size-full object-cover"
                />
                <div
                    v-else
                    class="size-full rounded-lg bg-primary/10 text-primary font-semibold flex items-center justify-center text-sm"
                >
                    {{ initials(school.name) }}
                </div>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-sm leading-tight truncate">
                            {{ school.name }}
                        </h3>
                        <p v-if="school.cct" class="text-xs text-muted-foreground mt-0.5">
                            CCT: {{ school.cct }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <Button variant="ghost" size="icon" as="a" :href="route('admin.schools.show', { school: school.slug })" class="size-7">
                            <Eye class="size-4" />
                        </Button>
                        <Button variant="ghost" size="icon" as="a" :href="route('admin.schools.edit', { school: school.slug })" class="size-7">
                            <Pencil class="size-4" />
                        </Button>
                    </div>
                </div>
            </div>
        </CardHeader>

        <!-- Contenido -->
        <CardContent class="flex-1 space-y-2 pb-3">
            <!-- Ubicación -->
            <div v-if="school.city || school.state" class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <MapPin class="size-3.5 shrink-0" />
                <span class="truncate">{{ [school.city, school.state].filter(Boolean).join(', ') }}</span>
            </div>

            <!-- Teléfono -->
            <div v-if="school.phone" class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Phone class="size-3.5 shrink-0" />
                <span>{{ school.phone }}</span>
            </div>

            <!-- Alumnos -->
            <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Users class="size-3.5 shrink-0" />
                <span>Máx. {{ school.max_students.toLocaleString('es-MX') }} alumnos</span>
            </div>

            <!-- Niveles educativos -->
            <div v-if="school.education_levels?.length" class="flex flex-wrap gap-1 pt-1">
                <Badge
                    v-for="level in school.education_levels"
                    :key="level"
                    variant="outline"
                    class="text-[10px] h-4 px-1.5"
                >
                    {{ LEVEL_LABELS[level] ?? level }}
                </Badge>
            </div>
        </CardContent>

        <!-- Footer -->
        <CardFooter class="flex items-center justify-between border-t pt-3">
            <div class="flex items-center gap-2">
                <Badge :variant="PLAN_VARIANTS[school.plan] ?? 'secondary'" class="capitalize">
                    {{ $label(school.plan) }}
                </Badge>
                <Badge :variant="school.active ? 'default' : 'secondary'">
                    {{ school.active ? 'Activa' : 'Inactiva' }}
                </Badge>
            </div>

            <div class="flex items-center gap-1.5">
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-7"
                    :disabled="isToggling"
                    @click="toggleStatus(school.id)"
                >
                    <component :is="school.active ? ToggleLeft : ToggleRight" class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-7 text-destructive hover:text-destructive"
                    @click="deleteSchool(school.id, school.name)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </CardFooter>
    </Card>
</template>
