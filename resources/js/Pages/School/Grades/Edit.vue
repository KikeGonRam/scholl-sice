<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Badge } from '@/components/ui/badge'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import { ArrowLeft, Save, Lock, Unlock } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import type { Student, Period } from '@/types'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    groupSubject: {
        id: number
        group: { id: number; name: string; grade: string; schoolYear: { id: number; name: string } }
        subject: { id: number; name: string; code?: string }
        teacher: { id: number; first_name: string; last_name: string } | null
    }
    students: Array<Student & { user?: { email?: string } }>
    periods: Period[]
    gradingConfig: { scale_type: string; min_score: number; max_score: number; min_passing?: number }
    rubrics: Array<{ id: number; name: string; weight: number; description?: string }>
    existingGrades: Record<number, {
        id: number
        final_score: number | null
        literal_grade: string | null
        rubric_scores: Record<string, number> | null
        is_approved: boolean
        is_locked: boolean
    }>
    selectedPeriod: number
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Calificaciones', href: route('school.grades.index', props.school.slug) },
        { label: props.groupSubject.subject.name },
    ])
})

const selectedPeriod = ref(props.selectedPeriod.toString())
const grades = ref<Record<number, {
    final_score: string
    literal_grade: string
    rubric_scores: Record<string, number>
    notes: string
}>>({})

// Inicializar calificaciones
props.students.forEach(student => {
    const existing = props.existingGrades[student.id]
    grades.value[student.id] = {
        final_score: existing?.final_score?.toString() ?? '',
        literal_grade: existing?.literal_grade ?? '',
        rubric_scores: existing?.rubric_scores ?? {},
        notes: '',
    }
})

const periodLocked = computed(() => {
    const period = props.periods.find(p => p.id === parseInt(selectedPeriod.value))
    return period?.grades_locked ?? false
})

const selectedPeriodData = computed(() => {
    return props.periods.find(p => p.id === parseInt(selectedPeriod.value))
})

function calculateLiteralGrade(score: number): string {
    if (score >= 90) return 'A'
    if (score >= 80) return 'B'
    if (score >= 70) return 'C'
    if (score >= 60) return 'D'
    return 'F'
}

function onScoreChange(studentId: number, value: string) {
    const numValue = parseFloat(value) || 0
    grades.value[studentId].final_score = value
    if (props.gradingConfig.scale_type === 'numeric_10') {
        grades.value[studentId].literal_grade = calculateLiteralGrade(numValue * 10)
    }
}

function saveGrades() {
    const period = parseInt(selectedPeriod.value)
    
    const gradesData = props.students.map(student => ({
        student_id: student.id,
        final_score: grades.value[student.id].final_score ? parseFloat(grades.value[student.id].final_score) : null,
        literal_grade: grades.value[student.id].literal_grade || null,
        rubric_scores: grades.value[student.id].rubric_scores,
    }))

    router.put(
        route('school.grades.update', props.school.slug),
        {
            group_subject_id: props.groupSubject.id,
            period_id: period,
            teacher_id: props.groupSubject.teacher?.id ?? null,
            grades: gradesData,
        },
        {
            preserveScroll: true,
        }
    )
}

function toggleLock() {
    router.patch(route('school.grades.lock-period', [props.school.slug, selectedPeriodData.value!.id]))
}

function goBack() {
    router.get(route('school.grades.index', props.school.slug))
}
</script>

<template>
    <Head :title="`Calificar - ${groupSubject.subject.name}`" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" @click="goBack">
                    <ArrowLeft class="size-5" />
                </Button>
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ groupSubject.subject.name }}
                    </h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        {{ groupSubject.group.grade }}° "{{ groupSubject.group.name }}" - 
                        {{ groupSubject.group.schoolYear.name }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="toggleLock" :disabled="!selectedPeriodData">
                    <Lock v-if="!periodLocked" class="size-4 mr-2" />
                    <Unlock v-else class="size-4 mr-2" />
                    {{ periodLocked ? 'Desbloquear' : 'Bloquear' }} período
                </Button>
                <Button @click="saveGrades" :disabled="periodLocked">
                    <Save class="size-4 mr-2" />
                    Guardar Calificaciones
                </Button>
            </div>
        </div>

        <!-- Selector de período -->
        <Card>
            <CardHeader>
                <CardTitle>Período</CardTitle>
                <CardDescription>Selecciona el período para calificar</CardDescription>
            </CardHeader>
            <CardContent>
                <Select v-model="selectedPeriod">
                    <SelectTrigger class="w-full md:w-[300px]">
                        <SelectValue placeholder="Seleccionar período" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="period in periods" :key="period.id" :value="period.id.toString()">
                            {{ period.name }}
                            <span v-if="period.id === selectedPeriodData?.id" class="ml-2 text-xs text-muted-foreground">
                                (Actual)
                            </span>
                        </SelectItem>
                    </SelectContent>
                </Select>
                <div v-if="selectedPeriodData" class="mt-2 text-sm text-muted-foreground">
                    {{ new Date(selectedPeriodData.start_date).toLocaleDateString() }} - 
                    {{ new Date(selectedPeriodData.end_date).toLocaleDateString() }}
                    <Badge v-if="periodLocked" variant="destructive" class="ml-2">
                        Cerrado
                    </Badge>
                </div>
            </CardContent>
        </Card>

        <!-- Rúbricas -->
        <Card v-if="rubrics.length > 0">
            <CardHeader>
                <CardTitle>Rúbricas de evaluación</CardTitle>
                <CardDescription>
                    Los siguientes criterios se utilizan para evaluar a los estudiantes
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="rubric in rubrics" :key="rubric.id" 
                         class="rounded-lg border p-3 bg-muted/30">
                        <div class="flex items-center justify-between">
                            <span class="font-medium">{{ rubric.name }}</span>
                            <Badge variant="secondary">{{ rubric.weight }}%</Badge>
                        </div>
                        <p v-if="rubric.description" class="text-xs text-muted-foreground mt-1">
                            {{ rubric.description }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Lista de estudiantes -->
        <Card>
            <CardHeader>
                <CardTitle>Estudiantes ({{ students.length }})</CardTitle>
                <CardDescription>
                    Ingresa las calificaciones de cada estudiante
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-4">
                    <div v-for="student in students" :key="student.id" 
                         class="rounded-lg border p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium">
                                    {{ student.first_name }} {{ student.last_name }}
                                </h4>
                                <p v-if="student.enrollment_number" class="text-xs text-muted-foreground">
                                    {{ student.enrollment_number }}
                                </p>
                            </div>
                            <Badge v-if="grades[student.id].final_score" 
                                   :variant="parseFloat(grades[student.id].final_score) >= 6 ? 'default' : 'destructive'">
                                {{ grades[student.id].literal_grade || '-' }}
                            </Badge>
                        </div>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="space-y-2">
                                <Label>Calificación final</Label>
                                <Input 
                                    type="number" 
                                    min="0" 
                                    max="10" 
                                    step="0.1"
                                    v-model="grades[student.id].final_score"
                                    @input="onScoreChange(student.id, ($event.target as HTMLInputElement).value)"
                                    :disabled="periodLocked"
                                    placeholder="0-10"
                                />
                            </div>
                            
                            <div class="space-y-2">
                                <Label>Calificación literal</Label>
                                <Input 
                                    v-model="grades[student.id].literal_grade"
                                    :disabled="periodLocked"
                                    placeholder="A, B, C..."
                                    maxlength="5"
                                />
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <Label>Notas</Label>
                                <Textarea 
                                    v-model="grades[student.id].notes"
                                    :disabled="periodLocked"
                                    placeholder="Observaciones..."
                                    rows="1"
                                />
                            </div>
                        </div>

                        <!-- Rúbricas -->
                        <div v-if="rubrics.length > 0" class="space-y-2 pt-3 border-t">
                            <Label class="text-xs">Puntajes por rúbrica</Label>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                <div v-for="rubric in rubrics" :key="rubric.id" class="space-y-1">
                                    <Label class="text-xs font-normal">{{ rubric.name }}</Label>
                                    <Input 
                                        type="number"
                                        min="0"
                                        max="100"
                                        v-model.number="grades[student.id].rubric_scores[rubric.id]"
                                        :disabled="periodLocked"
                                        placeholder="0-100"
                                        class="h-8 text-xs"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
