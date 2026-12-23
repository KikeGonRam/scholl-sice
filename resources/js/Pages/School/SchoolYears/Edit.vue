<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { onMounted } from 'vue'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Separator } from '@/Components/ui/separator'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import { Card, CardContent } from '@/Components/ui/card'
import { ArrowLeft, Save, CalendarDays } from 'lucide-vue-next'
import type { SchoolYear } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    schoolYear: SchoolYear
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Ciclos escolares',
          href: route('school.school-years.index', props.school.slug) },
        { label: props.schoolYear.name,
          href: route('school.school-years.show',
              { school: props.school.slug, school_year: props.schoolYear.id }) },
        { label: 'Editar ciclo' },
    ])
})

const PERIOD_COUNTS: Record<string, number> = {
    bimestral: 6, trimestral: 3, cuatrimestral: 3, semestral: 2,
}

const form = useForm({
    name            : props.schoolYear.name,
    start_date      : props.schoolYear.start_date,
    end_date        : props.schoolYear.end_date,
    period_type     : props.schoolYear.period_type,
    education_level : props.schoolYear.education_level,
    notes           : props.schoolYear.notes ?? '',
    _method         : 'PUT',
})

function submit() {
    form.post(route('school.school-years.update',
        { school: props.school.slug, school_year: props.schoolYear.id }))
}
</script>

<template>
    <Head title="Editar ciclo escolar" />

    <div class="max-w-2xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.school-years.index', school.slug)">
                    <ArrowLeft class="size-4" />
                </Link>
            </Button>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Editar ciclo escolar</h1>
                <p class="text-sm text-muted-foreground">{{ school.name + ' · ' + schoolYear.name }}</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-8">

            <!-- Datos del ciclo -->
            <section class="space-y-4">
                <h2 class="font-medium">Datos del ciclo</h2>
                <Separator />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="name">Nombre del ciclo *</Label>
                        <Input id="name" v-model="form.name"
                               placeholder="2024-2025" maxlength="20" />
                        <p class="text-xs text-muted-foreground">Formato: YYYY-YYYY</p>
                        <p v-if="form.errors.name" class="text-xs text-destructive">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="education_level">Nivel educativo *</Label>
                        <Select v-model="form.education_level">
                            <SelectTrigger id="education_level">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="general">General (todos)</SelectItem>
                                <SelectItem value="preescolar">Preescolar</SelectItem>
                                <SelectItem value="primaria">Primaria</SelectItem>
                                <SelectItem value="secundaria">Secundaria</SelectItem>
                                <SelectItem value="preparatoria">Preparatoria</SelectItem>
                                <SelectItem value="universidad">Universidad</SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.education_level" class="text-xs text-destructive">
                            {{ form.errors.education_level }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="start_date">Fecha de inicio *</Label>
                        <Input id="start_date" v-model="form.start_date" type="date" />
                        <p v-if="form.errors.start_date" class="text-xs text-destructive">
                            {{ form.errors.start_date }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="end_date">Fecha de fin *</Label>
                        <Input id="end_date" v-model="form.end_date" type="date" />
                        <p v-if="form.errors.end_date" class="text-xs text-destructive">
                            {{ form.errors.end_date }}
                        </p>
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <Label for="period_type">Tipo de período *</Label>
                        <Select v-model="form.period_type">
                            <SelectTrigger id="period_type">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="bimestral">Bimestral (6 períodos)</SelectItem>
                                <SelectItem value="trimestral">Trimestral (3 períodos)</SelectItem>
                                <SelectItem value="cuatrimestral">Cuatrimestral (3 períodos)</SelectItem>
                                <SelectItem value="semestral">Semestral (2 períodos)</SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.period_type" class="text-xs text-destructive">
                            {{ form.errors.period_type }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Vista previa de períodos -->
            <Card class="bg-muted/40">
                <CardContent class="pt-4">
                    <div class="flex items-center gap-2 text-sm font-medium mb-2">
                        <CalendarDays class="size-4" />
                        Se generarán automáticamente
                        <strong>{{ PERIOD_COUNTS[form.period_type] }} períodos</strong>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Si modificas fechas o tipo de período, los períodos se regenerarán automáticamente.
                    </p>
                </CardContent>
            </Card>

            <!-- Notas -->
            <section class="space-y-4">
                <h2 class="font-medium">Notas adicionales</h2>
                <Separator />
                <div class="space-y-1.5">
                    <Label for="notes">Observaciones</Label>
                    <Textarea
                        id="notes"
                        v-model="form.notes"
                        placeholder="Información adicional del ciclo..."
                        rows="3"
                    />
                    <p v-if="form.errors.notes" class="text-xs text-destructive">
                        {{ form.errors.notes }}
                    </p>
                </div>
            </section>

            <!-- Acciones -->
            <div class="flex items-center gap-3 pt-2">
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4 mr-2" />
                    {{ form.processing ? 'Guardando...' : 'Guardar cambios' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="route('school.school-years.index', school.slug)">
                        Cancelar
                    </Link>
                </Button>
            </div>
        </form>
    </div>
</template>
