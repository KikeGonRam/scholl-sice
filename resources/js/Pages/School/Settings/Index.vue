<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Badge } from '@/components/ui/badge'
import { Checkbox } from '@/components/ui/checkbox'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import {
    Tabs, TabsContent, TabsList, TabsTrigger,
} from '@/components/ui/tabs'
import {
    Dialog, DialogContent, DialogFooter,
    DialogHeader, DialogTitle,
} from '@/components/ui/dialog'
import {
    Table, TableBody, TableCell, TableHead,
    TableHeader, TableRow,
} from '@/components/ui/table'
import type {
    GradeRubricFull,
    GradingConfigFull,
    NotificationSettings,
    PaginatedData,
    School,
    SchoolUser,
} from '@/types'

defineOptions({ layout: SchoolLayout })

interface RoleOption {
    id: number
    name: string
}

const props = defineProps<{
    school: School
    config: GradingConfigFull
    rubrics: GradeRubricFull[]
    notifications: NotificationSettings
    users: PaginatedData<SchoolUser>
    roles: RoleOption[]
    apiKey: string
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([{ label: 'Configuración' }])
})

const generalForm = useForm({
    name: props.school.name ?? '',
    cct: props.school.cct ?? '',
    phone: props.school.phone ?? '',
    email: props.school.email ?? '',
    address: props.school.address ?? '',
    city: props.school.city ?? '',
    state: props.school.state ?? '',
    postal_code: props.school.postal_code ?? '',
    website: props.school.website ?? '',
    director_name: props.school.director_name ?? '',
    logo: null as File | null,
})

const gradingForm = useForm({
    scale_type: props.config.scale_type,
    min_score: props.config.min_score,
    max_score: props.config.max_score,
    round_scores: props.config.round_scores,
    max_absences_alert: props.config.max_absences_alert,
    max_absences_percent: props.config.max_absences_percent,
    block_report_on_debt: props.config.block_report_on_debt,
    rubrics: props.rubrics.map((rubric) => ({
        name: rubric.name,
        weight: rubric.weight,
        sort_order: rubric.sort_order,
    })),
})

const notificationsForm = useForm({
    notify_payment_received: props.notifications.notify_payment_received,
    notify_payment_overdue: props.notifications.notify_payment_overdue,
    notify_new_announcement: props.notifications.notify_new_announcement,
    notify_student_absence: props.notifications.notify_student_absence,
    notify_grade_published: props.notifications.notify_grade_published,
    parent_notify_grades: props.notifications.parent_notify_grades,
    parent_notify_absences: props.notifications.parent_notify_absences,
    parent_notify_payments: props.notifications.parent_notify_payments,
    parent_notify_announcements: props.notifications.parent_notify_announcements,
    admin_email: props.notifications.admin_email ?? '',
})

const createUserDialog = ref(false)
const roleDialog = ref(false)
const passwordDialog = ref(false)
const selectedUser = ref<SchoolUser | null>(null)
const logoPreview = ref<string | null>(props.school.logo_url ?? null)

const newUserForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
})

const roleForm = useForm({ role: '' })
const passwordForm = useForm({ password: '', password_confirmation: '' })

const totalRubricWeight = computed(() =>
    gradingForm.rubrics.reduce((sum, rubric) => sum + Number(rubric.weight || 0), 0)
)

const allowedRoleOrder = [
    'school-admin',
    'coordinator',
    'cashier',
    'teacher',
    'secretary',
    'counselor',
    'prefect',
]

const roleOptions = computed(() => {
    const incoming = new Set(props.roles.map((role) => role.name))
    return allowedRoleOrder.filter((role) => incoming.has(role))
})

function updateBoolean(target: Record<string, any>, key: string, value: boolean): void {
    target[key] = value
}

function updateLogo(event: Event): void {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0] ?? null
    generalForm.logo = file
    logoPreview.value = file ? URL.createObjectURL(file) : (props.school.logo_url ?? null)
}

function submitGeneral(): void {
    generalForm.post(route('school.settings.general.update', props.school.slug), {
        forceFormData: true,
        preserveScroll: true,
    })
}

function submitGrading(): void {
    if (Math.abs(totalRubricWeight.value - 100) > 0.01) {
        toast.error('La suma de pesos de rubros debe ser exactamente 100%.')
        return
    }

    gradingForm.post(route('school.settings.grading.update', props.school.slug), {
        preserveScroll: true,
    })
}

function submitNotifications(): void {
    notificationsForm.post(route('school.settings.notifications.update', props.school.slug), {
        preserveScroll: true,
    })
}

function addRubric(): void {
    gradingForm.rubrics.push({ name: '', weight: 0, sort_order: gradingForm.rubrics.length + 1 })
}

function removeRubric(index: number): void {
    gradingForm.rubrics.splice(index, 1)
}

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2).map((chunk) => chunk[0]).join('').toUpperCase()
}

function submitNewUser(): void {
    newUserForm.post(route('school.settings.users.store', props.school.slug), {
        preserveScroll: true,
        onSuccess: () => {
            newUserForm.reset()
            createUserDialog.value = false
        },
    })
}

function openRoleDialog(user: SchoolUser): void {
    selectedUser.value = user
    roleForm.role = user.roles?.[0]?.name ?? ''
    roleDialog.value = true
}

function submitRole(): void {
    if (!selectedUser.value) return

    roleForm.patch(route('school.settings.users.role', {
        school: props.school.slug,
        user: selectedUser.value.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            roleDialog.value = false
            selectedUser.value = null
        },
    })
}

function openPasswordDialog(user: SchoolUser): void {
    selectedUser.value = user
    passwordForm.reset()
    passwordDialog.value = true
}

function submitPassword(): void {
    if (!selectedUser.value) return

    passwordForm.post(route('school.settings.users.password', {
        school: props.school.slug,
        user: selectedUser.value.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            passwordDialog.value = false
            selectedUser.value = null
        },
    })
}

function toggleUser(user: SchoolUser): void {
    useForm({}).patch(route('school.settings.users.toggle', {
        school: props.school.slug,
        user: user.id,
    }), { preserveScroll: true })
}

function destroyUser(user: SchoolUser): void {
    if (!confirm(`Eliminar al usuario ${user.name}?`)) return

    useForm({}).delete(route('school.settings.users.destroy', {
        school: props.school.slug,
        user: user.id,
    }), { preserveScroll: true })
}

async function copyApiKey(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.apiKey)
        toast.success('API key copiada al portapapeles.')
    } catch {
        toast.error('No se pudo copiar la API key. Copiala manualmente.')
    }
}
</script>

<template>
    <Head title="Configuración" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Configuración</h1>
            <p class="text-sm text-muted-foreground">Administra los datos generales, calificaciones, notificaciones, usuarios e integraciones.</p>
        </div>

        <Tabs default-value="general" class="space-y-4">
            <TabsList class="grid grid-cols-5 w-full">
                <TabsTrigger value="general">Datos generales</TabsTrigger>
                <TabsTrigger value="grading">Calificaciones</TabsTrigger>
                <TabsTrigger value="notifications">Notificaciones</TabsTrigger>
                <TabsTrigger value="users">Usuarios</TabsTrigger>
                <TabsTrigger value="integrations">Integraciones</TabsTrigger>
            </TabsList>

            <TabsContent value="general">
                <Card>
                    <CardHeader><CardTitle>Datos generales de la escuela</CardTitle></CardHeader>
                    <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5 md:col-span-2">
                            <Label>Nombre *</Label>
                            <Input v-model="generalForm.name" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Slug</Label>
                            <p class="h-10 rounded-md border bg-muted px-3 flex items-center text-sm text-muted-foreground">{{ school.slug }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <Label>CCT</Label>
                            <Input v-model="generalForm.cct" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Teléfono</Label>
                            <Input v-model="generalForm.phone" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Email</Label>
                            <Input v-model="generalForm.email" type="email" />
                        </div>
                        <div class="space-y-1.5 md:col-span-2">
                            <Label>Dirección</Label>
                            <Input v-model="generalForm.address" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Ciudad</Label>
                            <Input v-model="generalForm.city" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Estado</Label>
                            <Input v-model="generalForm.state" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Código postal</Label>
                            <Input v-model="generalForm.postal_code" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Sitio web</Label>
                            <Input v-model="generalForm.website" />
                        </div>
                        <div class="space-y-1.5 md:col-span-2">
                            <Label>Director(a)</Label>
                            <Input v-model="generalForm.director_name" />
                        </div>
                        <div class="space-y-2 md:col-span-2">
                            <Label>Logo</Label>
                            <div class="flex items-center gap-4">
                                <div class="size-20 rounded-xl overflow-hidden border bg-muted flex items-center justify-center">
                                    <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="h-full w-full object-cover" />
                                    <span v-else class="text-xs text-muted-foreground">Sin logo</span>
                                </div>
                                <Input type="file" accept="image/*" @change="updateLogo" />
                            </div>
                        </div>
                        <div class="md:col-span-2 flex justify-end">
                            <Button :disabled="generalForm.processing" @click="submitGeneral">Guardar datos generales</Button>
                        </div>
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="grading">
                <div class="space-y-4">
                    <Card>
                        <CardHeader><CardTitle>Escala de calificaciones</CardTitle></CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label>Escala *</Label>
                                <Select v-model="gradingForm.scale_type">
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="numeric_10">Numérica 0-10</SelectItem>
                                        <SelectItem value="numeric_100">Numérica 0-100</SelectItem>
                                        <SelectItem value="literal">Literal</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="space-y-1.5">
                                <Label>Calificación mínima *</Label>
                                <Input v-model.number="gradingForm.min_score" type="number" min="0" step="0.01" />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Calificación máxima *</Label>
                                <Input v-model.number="gradingForm.max_score" type="number" min="0" step="0.01" />
                            </div>
                            <div class="space-y-3">
                                <label class="flex items-center gap-2 text-sm">
                                    <Checkbox :model-value="gradingForm.round_scores" @update:model-value="updateBoolean(gradingForm, 'round_scores', Boolean($event))" />
                                    <span>Redondear calificaciones</span>
                                </label>
                                <label class="flex items-start gap-2 text-sm">
                                    <Checkbox :model-value="gradingForm.block_report_on_debt" @update:model-value="updateBoolean(gradingForm, 'block_report_on_debt', Boolean($event))" />
                                    <span>Bloquear reportes por adeudo
                                        <span class="block text-xs text-muted-foreground">Impide emisión de boletas cuando el alumno tiene deuda pendiente.</span>
                                    </span>
                                </label>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <div class="flex items-center justify-between">
                                <CardTitle>Rubros de calificación</CardTitle>
                                <div class="flex items-center gap-3">
                                    <Badge :class="Math.abs(totalRubricWeight - 100) < 0.01 ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200'">
                                        Suma: {{ totalRubricWeight.toFixed(2) }}%
                                    </Badge>
                                    <Button variant="outline" @click="addRubric">Agregar rubro</Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nombre</TableHead>
                                        <TableHead>Peso (%)</TableHead>
                                        <TableHead>Orden</TableHead>
                                        <TableHead>Acciones</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="(rubric, index) in gradingForm.rubrics" :key="index">
                                        <TableCell><Input v-model="rubric.name" /></TableCell>
                                        <TableCell><Input v-model.number="rubric.weight" type="number" min="0" max="100" step="0.01" /></TableCell>
                                        <TableCell><Input v-model.number="rubric.sort_order" type="number" min="1" step="1" /></TableCell>
                                        <TableCell>
                                            <Button variant="ghost" size="sm" @click="removeRubric(index)">Eliminar</Button>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle>Alertas de asistencia</CardTitle></CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label>Faltas para alerta *</Label>
                                <Input v-model.number="gradingForm.max_absences_alert" type="number" min="1" step="1" />
                            </div>
                            <div class="space-y-1.5">
                                <Label>% máximo de inasistencias *</Label>
                                <Input v-model.number="gradingForm.max_absences_percent" type="number" min="1" max="100" step="1" />
                            </div>
                            <div class="md:col-span-2 flex justify-end">
                                <Button :disabled="gradingForm.processing" @click="submitGrading">Guardar configuración académica</Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </TabsContent>

            <TabsContent value="notifications">
                <Card>
                    <CardHeader><CardTitle>Notificaciones</CardTitle></CardHeader>
                    <CardContent class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-3">
                                <h3 class="text-sm font-medium">Notificaciones internas (admin)</h3>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.notify_payment_received" @update:model-value="updateBoolean(notificationsForm, 'notify_payment_received', Boolean($event))" /><span>Nuevo pago registrado</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.notify_payment_overdue" @update:model-value="updateBoolean(notificationsForm, 'notify_payment_overdue', Boolean($event))" /><span>Cargo vencido sin pagar</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.notify_new_announcement" @update:model-value="updateBoolean(notificationsForm, 'notify_new_announcement', Boolean($event))" /><span>Nuevo comunicado publicado</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.notify_student_absence" @update:model-value="updateBoolean(notificationsForm, 'notify_student_absence', Boolean($event))" /><span>Alumno falta 3 días seguidos</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.notify_grade_published" @update:model-value="updateBoolean(notificationsForm, 'notify_grade_published', Boolean($event))" /><span>Calificaciones capturadas</span></label>
                            </div>

                            <div class="space-y-3">
                                <h3 class="text-sm font-medium">Notificaciones a padres</h3>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.parent_notify_grades" @update:model-value="updateBoolean(notificationsForm, 'parent_notify_grades', Boolean($event))" /><span>Calificaciones disponibles</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.parent_notify_absences" @update:model-value="updateBoolean(notificationsForm, 'parent_notify_absences', Boolean($event))" /><span>Inasistencia del alumno</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.parent_notify_payments" @update:model-value="updateBoolean(notificationsForm, 'parent_notify_payments', Boolean($event))" /><span>Cargo generado o vencido</span></label>
                                <label class="flex items-center gap-2 text-sm"><Checkbox :model-value="notificationsForm.parent_notify_announcements" @update:model-value="updateBoolean(notificationsForm, 'parent_notify_announcements', Boolean($event))" /><span>Nuevo comunicado</span></label>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label>Email para recibir alertas del sistema</Label>
                            <Input v-model="notificationsForm.admin_email" type="email" />
                        </div>

                        <div class="flex justify-end">
                            <Button :disabled="notificationsForm.processing" @click="submitNotifications">Guardar notificaciones</Button>
                        </div>
                    </CardContent>
                </Card>
            </TabsContent>

            <TabsContent value="users">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-semibold">Usuarios de la escuela</h2>
                            <p class="text-sm text-muted-foreground">Crea, edita roles, activa o elimina accesos.</p>
                        </div>
                        <Button @click="createUserDialog = true">Nuevo usuario</Button>
                    </div>

                    <Dialog v-model:open="createUserDialog">
                        <DialogContent>
                            <DialogHeader><DialogTitle>Nuevo usuario</DialogTitle></DialogHeader>
                            <div class="space-y-3">
                                <div class="space-y-1.5"><Label>Nombre *</Label><Input v-model="newUserForm.name" /></div>
                                <div class="space-y-1.5"><Label>Email *</Label><Input v-model="newUserForm.email" type="email" /></div>
                                <div class="space-y-1.5"><Label>Contraseña *</Label><Input v-model="newUserForm.password" type="password" /></div>
                                <div class="space-y-1.5"><Label>Confirmar contraseña *</Label><Input v-model="newUserForm.password_confirmation" type="password" /></div>
                                <div class="space-y-1.5">
                                    <Label>Rol *</Label>
                                    <Select v-model="newUserForm.role">
                                        <SelectTrigger><SelectValue placeholder="Selecciona un rol" /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="role in roleOptions" :key="role" :value="role">{{ role }}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <DialogFooter>
                                <Button variant="outline" @click="createUserDialog = false">Cancelar</Button>
                                <Button :disabled="newUserForm.processing" @click="submitNewUser">Crear usuario</Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>

                    <Dialog v-model:open="roleDialog">
                        <DialogContent>
                            <DialogHeader><DialogTitle>Cambiar rol</DialogTitle></DialogHeader>
                            <div class="space-y-1.5">
                                <Label>Rol</Label>
                                <Select v-model="roleForm.role">
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="role in roleOptions" :key="role" :value="role">{{ role }}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <DialogFooter>
                                <Button variant="outline" @click="roleDialog = false">Cancelar</Button>
                                <Button :disabled="roleForm.processing" @click="submitRole">Guardar rol</Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>

                    <Dialog v-model:open="passwordDialog">
                        <DialogContent>
                            <DialogHeader><DialogTitle>Restablecer contraseña</DialogTitle></DialogHeader>
                            <div class="space-y-3">
                                <div class="space-y-1.5"><Label>Nueva contraseña</Label><Input v-model="passwordForm.password" type="password" /></div>
                                <div class="space-y-1.5"><Label>Confirmar contraseña</Label><Input v-model="passwordForm.password_confirmation" type="password" /></div>
                            </div>
                            <DialogFooter>
                                <Button variant="outline" @click="passwordDialog = false">Cancelar</Button>
                                <Button :disabled="passwordForm.processing" @click="submitPassword">Restablecer</Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>

                    <Card>
                        <CardContent class="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Avatar</TableHead>
                                        <TableHead>Nombre</TableHead>
                                        <TableHead>Email</TableHead>
                                        <TableHead>Rol</TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead>Acciones</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="user in users.data" :key="user.id">
                                        <TableCell>
                                            <!-- Avatar nativo -->
                                            <div class="size-9 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                                                <img
                                                    v-if="user.profile_photo_url"
                                                    :src="user.profile_photo_url"
                                                    :alt="user.name"
                                                    class="size-full object-cover"
                                                />
                                                <div
                                                    v-else
                                                    class="size-full rounded-full bg-primary/10 text-primary font-semibold flex items-center justify-center text-xs"
                                                >
                                                    {{ initials(user.name) }}
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell class="font-medium">{{ user.name }}</TableCell>
                                        <TableCell>{{ user.email }}</TableCell>
                                        <TableCell>{{ user.roles?.[0]?.name ?? 'Sin rol' }}</TableCell>
                                        <TableCell>
                                            <Badge :variant="user.active ? 'default' : 'secondary'">{{ user.active ? 'Activo' : 'Inactivo' }}</Badge>
                                        </TableCell>
                                        <TableCell>
                                            <div class="flex flex-wrap gap-2">
                                                <Button size="sm" variant="outline" @click="openRoleDialog(user)">Cambiar rol</Button>
                                                <Button size="sm" variant="outline" @click="toggleUser(user)">{{ user.active ? 'Desactivar' : 'Activar' }}</Button>
                                                <Button size="sm" variant="outline" @click="openPasswordDialog(user)">Restablecer contraseña</Button>
                                                <Button size="sm" variant="destructive" @click="destroyUser(user)">Eliminar</Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <div v-if="users.links?.length" class="flex items-center justify-center gap-1">
                        <template v-for="link in users.links" :key="link.label">
                            <Button v-if="link.url" as-child size="sm" :variant="link.active ? 'default' : 'outline'">
                                <Link :href="link.url" v-html="link.label" />
                            </Button>
                            <Button v-else size="sm" variant="outline" disabled v-html="link.label" />
                        </template>
                    </div>
                </div>
            </TabsContent>

            <TabsContent value="integrations">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <CardHeader><CardTitle>Pasarela de pagos (Stripe/Conekta)</CardTitle></CardHeader>
                        <CardContent><Badge variant="secondary">Próximamente</Badge></CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>SMS (Twilio)</CardTitle></CardHeader>
                        <CardContent><Badge variant="secondary">Próximamente</Badge></CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>Google Workspace</CardTitle></CardHeader>
                        <CardContent><Badge variant="secondary">Próximamente</Badge></CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>API Key del sistema</CardTitle></CardHeader>
                        <CardContent class="space-y-3">
                            <Input :model-value="apiKey" readonly />
                            <Button variant="outline" @click="copyApiKey">Copiar</Button>
                        </CardContent>
                    </Card>
                </div>
            </TabsContent>
        </Tabs>
    </div>
</template>
