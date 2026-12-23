<script setup lang="ts">
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'
import StatCard from '@/Components/ui/StatCard.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Link } from '@inertiajs/vue3'
import type { DashboardStats } from '@/types/models'

defineOptions({ layout: SuperAdminLayout })

const props = defineProps<{ stats: DashboardStats }>()

const planLabels: Record<string, string> = {
    basic: 'Básico',
    professional: 'Profesional',
    enterprise: 'Empresa',
}

const planColors: Record<string, string> = {
    basic: 'text-blue-600 dark:text-blue-400',
    professional: 'text-purple-600 dark:text-purple-400',
    enterprise: 'text-amber-600 dark:text-amber-400',
}

const levelLabels: Record<string, string> = {
    preescolar: 'Preescolar',
    primaria: 'Primaria',
    secundaria: 'Secundaria',
    preparatoria: 'Preparatoria',
    universidad: 'Universidad',
}
</script>

<template>
    <div class="space-y-8">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold text-foreground">Panel de control</h1>
            <p class="text-muted-foreground mt-1">Resumen general del sistema SICE</p>
        </div>

        <!-- Main stat cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard
                title="Total de escuelas"
                :value="stats.total_schools"
                description="Instituciones registradas"
                icon="🏫"
                color-class="text-primary"
            />
            <StatCard
                title="Escuelas activas"
                :value="stats.active_schools"
                description="Operando actualmente"
                icon="✅"
                color-class="text-green-600 dark:text-green-400"
            />
            <StatCard
                title="Escuelas inactivas"
                :value="stats.inactive_schools"
                description="Suspendidas o pendientes"
                icon="⏸️"
                color-class="text-yellow-600 dark:text-yellow-400"
            />
            <StatCard
                title="Tasa de actividad"
                :value="stats.total_schools > 0
                    ? Math.round((stats.active_schools / stats.total_schools) * 100) + '%'
                    : '0%'"
                description="Escuelas activas vs total"
                icon="📊"
                color-class="text-blue-600 dark:text-blue-400"
            />
        </div>

        <!-- By plan + By level -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- By plan -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Distribución por plan</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="(count, plan) in stats.schools_by_plan"
                        :key="plan"
                        class="flex items-center justify-between"
                    >
                        <span :class="['text-sm font-medium', planColors[plan] ?? 'text-foreground']">
                            {{ planLabels[plan] ?? plan }}
                        </span>
                        <div class="flex items-center gap-3">
                            <div class="w-32 bg-muted rounded-full h-2">
                                <div
                                    class="h-2 rounded-full bg-primary transition-all"
                                    :style="{
                                        width: stats.total_schools > 0
                                            ? (count / stats.total_schools * 100) + '%'
                                            : '0%'
                                    }"
                                />
                            </div>
                            <span class="text-sm text-muted-foreground w-6 text-right">{{ count }}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- By level -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Niveles educativos</CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="Object.keys(stats.schools_by_level).length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Sin datos de niveles aún.
                    </div>
                    <div v-else class="flex flex-wrap gap-2">
                        <div
                            v-for="(count, level) in stats.schools_by_level"
                            :key="level"
                            class="flex items-center gap-1.5"
                        >
                            <Badge variant="secondary">
                                {{ levelLabels[level] ?? level }}
                                <span class="ml-1 font-bold">{{ count }}</span>
                            </Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Recent schools -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between">
                <CardTitle class="text-base">Escuelas recientes</CardTitle>
                <Link
                    :href="route('admin.schools.index')"
                    class="text-xs text-primary hover:underline"
                >
                    Ver todas →
                </Link>
            </CardHeader>
            <CardContent>
                <div v-if="stats.recent_schools.length === 0" class="text-sm text-muted-foreground">
                    No hay escuelas registradas aún.
                </div>
                <div v-else class="divide-y divide-border">
                    <div
                        v-for="school in stats.recent_schools"
                        :key="school.id"
                        class="flex items-center justify-between py-3"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-foreground truncate">{{ school.name }}</p>
                            <p class="text-xs text-muted-foreground">{{ school.city }}, {{ school.state }}</p>
                        </div>
                        <div class="flex items-center gap-2 ml-4 shrink-0">
                            <Badge :variant="school.active ? 'default' : 'secondary'">
                                {{ school.active ? 'Activa' : 'Inactiva' }}
                            </Badge>
                            <Link
                                :href="route('admin.schools.show', { school: school.slug })"
                                class="text-xs text-primary hover:underline"
                            >
                                Ver
                            </Link>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
