<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Badge } from '@/Components/ui/badge'
import {
    Dialog, DialogContent, DialogFooter,
    DialogHeader, DialogTitle,
} from '@/Components/ui/dialog'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import { Checkbox } from '@/Components/ui/checkbox'
import {
    Tooltip, TooltipContent,
    TooltipProvider, TooltipTrigger,
} from '@/Components/ui/tooltip'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/Components/ui/table'
import type { FeeConcept } from '@/types'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: SchoolLayout })

interface PaginatedConcepts {
    data: FeeConcept[]
    links: Array<{ url: string | null; label: string; active: boolean }>
    last_page: number
}

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    concepts: PaginatedConcepts
    schoolYears: Array<{ id: number; name: string }>
    periods: Array<{ id: number; name: string }>
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: 'Cobranza' },
        { label: 'Conceptos de pago' },
    ])
})

const levels = ['preescolar', 'primaria', 'secundaria', 'preparatoria', 'universidad']

const openCreate = ref(false)
const openEdit = ref(false)
const editing = ref<FeeConcept | null>(null)

const createForm = useForm({
    name: '',
    code: '',
    description: '',
    amount: '',
    frequency: 'monthly',
    education_levels: [] as string[],
    is_mandatory: true,
    auto_generate: false,
    due_day: 10,
    surcharge_percent: 0,
})

const editForm = useForm({
    name: '',
    amount: '',
    frequency: 'monthly',
    due_day: 10,
    surcharge_percent: 0,
    active: true,
})

const generateForm = useForm({
    fee_concept_id: '',
    school_year_id: '',
    period_id: 'none',
    reference_month: '',
})

function submitCreate() {
    createForm.post(route('school.finance.concepts.store', props.school.slug), {
        preserveScroll: true,
        onSuccess: () => {
            openCreate.value = false
            createForm.reset()
        },
    })
}

function startEdit(concept: FeeConcept) {
    editing.value = concept
    editForm.name = concept.name
    editForm.amount = String(concept.amount)
    editForm.frequency = concept.frequency
    editForm.due_day = concept.due_day
    editForm.surcharge_percent = concept.surcharge_percent
    editForm.active = concept.active
    openEdit.value = true
}

function submitEdit() {
    if (!editing.value) return

    editForm.put(route('school.finance.concepts.update', {
        school: props.school.slug,
        concept: editing.value.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            openEdit.value = false
            editing.value = null
        },
    })
}

function generateCharges() {
    generateForm.transform((data) => ({
        ...data,
        period_id: data.period_id === 'none' ? null : data.period_id,
    })).post(route('school.finance.generate', props.school.slug), {
        preserveScroll: true,
    })
}

function toggleLevel(form: typeof createForm, level: string, checked: boolean) {
    if (checked) {
        if (!form.education_levels.includes(level)) form.education_levels.push(level)
        return
    }
    form.education_levels = form.education_levels.filter((it) => it !== level)
}

const conceptOptions = computed(() => props.concepts.data)
</script>

<template>
    <Head title="Conceptos de pago" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Conceptos de pago</h1>
                <p class="text-sm text-muted-foreground">Configuración de conceptos y generación de cargos</p>
            </div>
            <Button @click="openCreate = true">Nuevo concepto</Button>
        </div>

        <div class="rounded-lg border overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Nombre</TableHead>
                        <TableHead>Código</TableHead>
                        <TableHead>Monto</TableHead>
                        <TableHead>Frecuencia</TableHead>
                        <TableHead>Venc. día</TableHead>
                        <TableHead>Niveles</TableHead>
                        <TableHead>Auto</TableHead>
                        <TableHead>Activo</TableHead>
                        <TableHead>Acciones</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="concept in concepts.data" :key="concept.id">
                        <TableCell class="font-medium">{{ concept.name }}</TableCell>
                        <TableCell>{{ concept.code ?? '—' }}</TableCell>
                        <TableCell>{{ $money(concept.amount) }}</TableCell>
                        <TableCell>{{ $label(concept.frequency) }}</TableCell>
                        <TableCell>{{ concept.due_day }}</TableCell>
                        <TableCell>{{ concept.education_levels?.join(', ') || 'Todos' }}</TableCell>
                        <TableCell>
                            <Badge :variant="concept.auto_generate ? 'default' : 'secondary'">
                                {{ concept.auto_generate ? 'Sí' : 'No' }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <Badge :variant="concept.active ? 'default' : 'secondary'">
                                {{ concept.active ? 'Sí' : 'No' }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <div class="flex gap-2">
                                <Button size="sm" variant="outline" @click="startEdit(concept)">Editar</Button>
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    @click="startEdit({ ...concept, active: false })"
                                >
                                    Desactivar
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination v-if="concepts.last_page > 1" :links="concepts.links" />
        <Card>
            <CardHeader>
                <CardTitle>Generar cargos</CardTitle>
            </CardHeader>
            <CardContent class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div class="space-y-1.5">
                    <Label>Concepto</Label>
                    <Select v-model="generateForm.fee_concept_id">
                        <SelectTrigger><SelectValue placeholder="Selecciona concepto" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="concept in conceptOptions"
                                :key="concept.id"
                                :value="String(concept.id)"
                            >
                                {{ concept.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-1.5">
                    <Label>Ciclo</Label>
                    <Select v-model="generateForm.school_year_id">
                        <SelectTrigger><SelectValue placeholder="Selecciona ciclo" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="year in schoolYears"
                                :key="year.id"
                                :value="String(year.id)"
                            >
                                {{ year.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-1.5">
                    <Label>Periodo (opcional)</Label>
                    <Select v-model="generateForm.period_id">
                        <SelectTrigger><SelectValue placeholder="Selecciona período" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">Sin período</SelectItem>
                            <SelectItem
                                v-for="period in periods"
                                :key="period.id"
                                :value="String(period.id)"
                            >
                                {{ period.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-1.5">
                    <Label>Mes referencia</Label>
                    <Input v-model="generateForm.reference_month" type="month" />
                </div>

                <div class="md:col-span-4">
                    <Button :disabled="generateForm.processing" @click="generateCharges">
                        Generar cargos para todos los alumnos
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Dialog v-model:open="openCreate">
            <DialogContent class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Nuevo concepto</DialogTitle>
                </DialogHeader>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Nombre *</Label>
                        <Input v-model="createForm.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Código</Label>
                        <Input v-model="createForm.code" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Monto *</Label>
                        <Input v-model="createForm.amount" type="number" min="0" step="0.01" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Descripción</Label>
                        <Textarea v-model="createForm.description" rows="2" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Frecuencia *</Label>
                        <Select v-model="createForm.frequency">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="monthly">Mensual</SelectItem>
                                <SelectItem value="per_period">Por período</SelectItem>
                                <SelectItem value="one_time">Única vez</SelectItem>
                                <SelectItem value="annual">Anual</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Vence día *</Label>
                        <Input v-model.number="createForm.due_day" type="number" min="1" max="28" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Recargo %</Label>
                        <Input v-model.number="createForm.surcharge_percent" type="number" min="0" max="100" step="0.01" />
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Niveles</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                v-for="level in levels"
                                :key="level"
                                class="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    :model-value="createForm.education_levels.includes(level)"
                                    @update:model-value="toggleLevel(createForm, level, Boolean($event))"
                                />
                                <span>{{ level }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox :model-value="createForm.is_mandatory" @update:model-value="createForm.is_mandatory = Boolean($event)" />
                            <span>Obligatorio</span>
                        </label>
                    </div>

                    <div class="space-y-2">
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <label class="flex items-center gap-2 text-sm cursor-help">
                                        <Checkbox :model-value="createForm.auto_generate" @update:model-value="createForm.auto_generate = Boolean($event)" />
                                        <span>Auto generar</span>
                                    </label>
                                </TooltipTrigger>
                                <TooltipContent>
                                    <p>Genera cargo automáticamente al iniciar período/mes.</p>
                                </TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="openCreate = false">Cancelar</Button>
                    <Button :disabled="createForm.processing" @click="submitCreate">Guardar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="openEdit">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Editar concepto</DialogTitle>
                </DialogHeader>
                <div class="space-y-3">
                    <div class="space-y-1.5">
                        <Label>Nombre</Label>
                        <Input v-model="editForm.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Monto</Label>
                        <Input v-model="editForm.amount" type="number" step="0.01" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Frecuencia</Label>
                        <Select v-model="editForm.frequency">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="monthly">Mensual</SelectItem>
                                <SelectItem value="per_period">Por período</SelectItem>
                                <SelectItem value="one_time">Única vez</SelectItem>
                                <SelectItem value="annual">Anual</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Vence día</Label>
                        <Input v-model.number="editForm.due_day" type="number" min="1" max="28" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Recargo %</Label>
                        <Input v-model.number="editForm.surcharge_percent" type="number" min="0" max="100" step="0.01" />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <Checkbox :model-value="editForm.active" @update:model-value="editForm.active = Boolean($event)" />
                        <span>Activo</span>
                    </label>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="openEdit = false">Cancelar</Button>
                    <Button :disabled="editForm.processing" @click="submitEdit">Guardar cambios</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
