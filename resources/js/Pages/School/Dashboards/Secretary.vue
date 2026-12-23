<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import { Users, FileText } from 'lucide-vue-next'
import { parseDate } from '@/lib/dates'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: { id: number; name: string } | null
    stats: { newStudents: number; pendingProcedures: number; studentsWithoutGrades: number; activeGroups: number }
    recentStudents: Array<{ id: number; full_name: string; enrollment_number: string; grade: string; group: string; created_at: string }>
}>()

function formatDate(dateString: string): string {
    return parseDate(dateString).toLocaleDateString('es-MX', { month: 'short', day: 'numeric' })
}
</script>

<template>
    <Head title="Dashboard - Secretaría Escolar" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Secretaría Escolar</h1>
                <p class="text-sm text-muted-foreground mt-1">Gestión de trámites y documentación</p>
            </div>
            <Badge v-if="schoolYear" variant="outline">{{ schoolYear.name }}</Badge>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Nuevos Alumnos</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.newStudents }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Trámites Pendientes</CardTitle>
                        <FileText class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.pendingProcedures }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Boletas Pendientes</CardTitle>
                        <FileText class="size-4 text-amber-600" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-amber-600">{{ stats.studentsWithoutGrades }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Grupos Activos</CardTitle>
                        <Users class="size-4 text-muted-foreground" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.activeGroups }}</div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader><CardTitle>Alumnos Recientes</CardTitle></CardHeader>
            <CardContent>
                <div class="space-y-2">
                    <div v-for="student in recentStudents" :key="student.id" class="flex items-center justify-between p-3 rounded-lg border">
                        <div>
                            <div class="font-medium">{{ student.full_name }}</div>
                            <div class="text-xs text-muted-foreground">{{ student.enrollment_number }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-medium">{{ student.grade }}° "{{ student.group }}"</div>
                            <div class="text-xs text-muted-foreground">{{ formatDate(student.created_at) }}</div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
