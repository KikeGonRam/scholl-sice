<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Table, TableBody, TableCell,
    TableHead, TableHeader, TableRow,
} from '@/Components/ui/table'
import {
    Dialog, DialogContent, DialogFooter,
    DialogHeader, DialogTitle,
} from '@/Components/ui/dialog'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Separator } from '@/Components/ui/separator'
import { Textarea } from '@/Components/ui/textarea'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/Components/ui/select'
import { Pencil, UserX, UserCheck, Trash2, Plus } from 'lucide-vue-next'
import type { Student } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { useStudents } from '@/composables/useStudents'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school  : { id: number; name: string; slug: string; logo_url?: string | null }
    student : Student
}>()

const { setBreadcrumbs } = useBreadcrumbs()
const { isProcessing, toggleStatus, deleteStudent, removeGuardian } = useStudents(props.school.slug)

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Alumnos', href: route('school.students.index', props.school.slug) },
        { label: props.student.full_name },
    ])
})

const guardianDialogOpen = ref(false)

const guardianForm = useForm({
    first_name        : '',
    last_name         : '',
    relationship      : 'madre',
    email             : '',
    phone             : '',
    phone_alt         : '',
    occupation        : '',
    is_primary        : false,
    has_portal_access : false,
})

function submitGuardian() {
    guardianForm.post(route('school.students.guardians.store', {
        school: props.school.slug,
        student: props.student.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            guardianDialogOpen.value = false
            guardianForm.reset()
        },
    })
}

function initials(name: string | null | undefined): string {
    if (!name) return 'AL'
    return name.split(' ').slice(0, 2).map(word => word[0]).join('').toUpperCase()
}

function fmt(date: string | null): string {
    if (!date) return '—'
    return new Date(date + 'T12:00:00').toLocaleDateString('es-MX', {
        day: '2-digit', month: 'long', year: 'numeric',
    })
}

const address = computed(() => {
    const parts = [props.student.address, props.student.city, props.student.state, props.student.postal_code]
        .filter(Boolean)

    return parts.length ? parts.join(', ') : '—'
})

const levelLabel = computed(() => {
    const map: Record<string, string> = {
        preescolar: 'Preescolar',
        primaria: 'Primaria',
        secundaria: 'Secundaria',
        preparatoria: 'Preparatoria',
        universidad: 'Universidad',
    }

    return props.student.education_level ? (map[props.student.education_level] ?? props.student.education_level) : '—'
})

const genderLabel = computed(() => {
    const map: Record<string, string> = {
        male: 'Masculino',
        female: 'Femenino',
        other: 'Otro',
        undisclosed: 'No especificado',
    }

    return map[props.student.gender] ?? props.student.gender
})

function downloadUrl(document: string) {
    return route('school.students.documents.show', [props.school.slug, props.student.id, document])
}
</script>

<template>
    <Head :title="student.full_name" />

    <div class="space-y-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-4 min-w-0">
                <!-- Avatar nativo -->
                <div class="size-20 rounded-2xl overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                    <img
                        v-if="student.photo_url"
                        :src="student.photo_url"
                        :alt="student.full_name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="size-full rounded-2xl bg-primary/10 text-primary font-semibold flex items-center justify-center text-xl"
                    >
                        {{ initials(student.full_name) }}
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight truncate">{{ student.full_name }}</h1>
                    <p class="text-sm text-muted-foreground mt-1">Matrícula: {{ student.enrollment_number ?? '—' }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <Badge :variant="student.status === 'withdrawn' ? 'destructive' : (student.status === 'active' ? 'default' : 'secondary')">
                            {{ student.status === 'active' ? 'Activo' : (student.status === 'withdrawn' ? 'Baja' : 'Inactivo') }}
                        </Badge>
                        <Badge variant="outline">{{ levelLabel }}</Badge>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <Button v-if="$can('enrollment')" variant="outline" as-child>
                    <Link :href="route('school.students.edit', { school: school.slug, student: student.id })">
                        <Pencil class="size-4 mr-2" /> Editar
                    </Link>
                </Button>
                <Button v-if="$can('enrollment')" variant="outline" :disabled="isProcessing" @click="toggleStatus(student.id)">
                    <component :is="student.status === 'active' ? UserX : UserCheck" class="size-4 mr-2" />
                    {{ student.status === 'active' ? 'Dar de baja' : 'Reactivar' }}
                </Button>
                <Button v-if="$can('enrollment')" variant="destructive" :disabled="isProcessing" @click="deleteStudent(student.id, student.full_name)">
                    <Trash2 class="size-4 mr-2" /> Eliminar
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader><CardTitle>Datos personales</CardTitle></CardHeader>
                <CardContent class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-muted-foreground">CURP</p><p class="font-medium">{{ student.curp ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Fecha de nacimiento</p><p class="font-medium">{{ fmt(student.birth_date) }}</p></div>
                    <div><p class="text-muted-foreground">Edad</p><p class="font-medium">{{ student.age ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Género</p><p class="font-medium">{{ genderLabel }}</p></div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Datos académicos</CardTitle></CardHeader>
                <CardContent class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div><p class="text-muted-foreground">Nivel</p><p class="font-medium">{{ levelLabel }}</p></div>
                    <div><p class="text-muted-foreground">Grado</p><p class="font-medium">{{ student.grade ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Grupo</p><p class="font-medium">{{ student.group ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Matrícula</p><p class="font-medium">{{ student.enrollment_number ?? '—' }}</p></div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Contacto</CardTitle></CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div><p class="text-muted-foreground">Email</p><p class="font-medium">{{ student.email ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Teléfono</p><p class="font-medium">{{ student.phone ?? '—' }}</p></div>
                    <div><p class="text-muted-foreground">Dirección completa</p><p class="font-medium">{{ address }}</p></div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Documentos</CardTitle></CardHeader>
                <CardContent>
                    <div v-if="student.documents.length" class="space-y-2 text-sm">
                        <div v-for="name in student.documents" :key="name" class="flex items-center justify-between gap-3 rounded-md border px-3 py-2">
                            <span class="capitalize">{{ name.replaceAll('_', ' ') }}</span>
                            <a v-if="$can('enrollment')" :href="downloadUrl(name)" class="text-primary hover:underline">Descargar</a>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">Sin documentos registrados.</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="flex flex-row items-center justify-between gap-3">
                <CardTitle>Tutores / Padres de familia</CardTitle>
                <Button v-if="$can('enrollment')" size="sm" @click="guardianDialogOpen = true">
                    <Plus class="size-4 mr-2" /> Agregar tutor
                </Button>
            </CardHeader>
            <CardContent>
                <div v-if="student.guardians?.length" class="rounded-lg border overflow-hidden">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Parentesco</TableHead>
                                <TableHead>Teléfono</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Principal</TableHead>
                                <TableHead>Acciones</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="guardian in student.guardians" :key="guardian.id">
                                <TableCell class="font-medium">{{ guardian.full_name }}</TableCell>
                                <TableCell class="capitalize">{{ $label(guardian.relationship) }}</TableCell>
                                <TableCell>{{ guardian.phone ?? '—' }}</TableCell>
                                <TableCell>{{ guardian.email ?? '—' }}</TableCell>
                                <TableCell>
                                    <Badge v-if="guardian.is_primary" variant="default">Sí</Badge>
                                    <span v-else>—</span>
                                </TableCell>
                                <TableCell>
                                    <Button v-if="$can('enrollment')" variant="ghost" size="sm" @click="removeGuardian(student.id, guardian.id)">
                                        <Trash2 class="size-4 mr-2" /> Eliminar
                                    </Button>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
                <p v-else class="text-sm text-muted-foreground">Sin tutores registrados.</p>
            </CardContent>
        </Card>

        <Card v-if="student.notes">
            <CardHeader><CardTitle>Notas</CardTitle></CardHeader>
            <CardContent>
                <p class="text-sm whitespace-pre-line">{{ student.notes }}</p>
            </CardContent>
        </Card>

        <Dialog v-model:open="guardianDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Agregar tutor</DialogTitle>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitGuardian">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="guardian_first_name">Nombre(s) *</Label>
                            <Input id="guardian_first_name" v-model="guardianForm.first_name" />
                            <p v-if="guardianForm.errors.first_name" class="text-xs text-destructive">{{ guardianForm.errors.first_name }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="guardian_last_name">Apellidos *</Label>
                            <Input id="guardian_last_name" v-model="guardianForm.last_name" />
                            <p v-if="guardianForm.errors.last_name" class="text-xs text-destructive">{{ guardianForm.errors.last_name }}</p>
                        </div>
                        <div class="space-y-1.5 sm:col-span-2">
                            <Label for="relationship">Parentesco *</Label>
                            <Select v-model="guardianForm.relationship">
                                <SelectTrigger id="relationship"><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="madre">Madre</SelectItem>
                                    <SelectItem value="padre">Padre</SelectItem>
                                    <SelectItem value="tutor">Tutor</SelectItem>
                                    <SelectItem value="abuelo">Abuelo</SelectItem>
                                    <SelectItem value="otro">Otro</SelectItem>
                                </SelectContent>
                            </Select>
                            <p v-if="guardianForm.errors.relationship" class="text-xs text-destructive">{{ guardianForm.errors.relationship }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="guardian_email">Email</Label>
                            <Input id="guardian_email" v-model="guardianForm.email" type="email" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="guardian_phone">Teléfono</Label>
                            <Input id="guardian_phone" v-model="guardianForm.phone" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="guardian_phone_alt">Teléfono alterno</Label>
                            <Input id="guardian_phone_alt" v-model="guardianForm.phone_alt" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="guardian_occupation">Ocupación</Label>
                            <Input id="guardian_occupation" v-model="guardianForm.occupation" />
                        </div>
                    </div>

                    <Separator />

                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <Checkbox :model-value="guardianForm.is_primary" @update:model-value="guardianForm.is_primary = Boolean($event)" />
                            <Label>Tutor principal</Label>
                        </div>
                        <div class="flex items-center gap-2">
                            <Checkbox :model-value="guardianForm.has_portal_access" @update:model-value="guardianForm.has_portal_access = Boolean($event)" />
                            <Label>Acceso al portal</Label>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="guardianDialogOpen = false">Cancelar</Button>
                        <Button type="submit" :disabled="guardianForm.processing">Guardar tutor</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>