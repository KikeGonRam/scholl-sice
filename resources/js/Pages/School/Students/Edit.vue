<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Separator } from '@/components/ui/separator'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { Card, CardContent } from '@/components/ui/card'
import { ArrowLeft, Save } from 'lucide-vue-next'
import type { Student } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    student: Student
}>()

const { setBreadcrumbs } = useBreadcrumbs()

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Alumnos', href: route('school.students.index', props.school.slug) },
        { label: props.student.full_name, href: route('school.students.show', { school: props.school.slug, student: props.student.id }) },
        { label: 'Editar' },
    ])
})

const form = useForm({
    first_name        : props.student.first_name,
    last_name         : props.student.last_name,
    curp              : props.student.curp ?? '',
    birth_date        : props.student.birth_date ?? '',
    gender            : props.student.gender,
    email             : props.student.email ?? '',
    phone             : props.student.phone ?? '',
    address           : props.student.address ?? '',
    city              : props.student.city ?? '',
    state             : props.student.state ?? '',
    postal_code       : props.student.postal_code ?? '',
    enrollment_number : props.student.enrollment_number ?? '',
    education_level   : props.student.education_level ?? '',
    grade             : props.student.grade ?? '',
    group             : props.student.group ?? '',
    notes             : props.student.notes ?? '',
    photo             : null as File | null,
    birth_certificate : null as File | null,
    curp_document     : null as File | null,
    _method           : 'PUT',
})

const photoPreview = ref<string | null>(props.student.photo_url ?? null)

function onPhotoChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null
    form.photo = file
    photoPreview.value = file ? URL.createObjectURL(file) : props.student.photo_url ?? null
}

function onBirthCertificateChange(event: Event) {
    form.birth_certificate = (event.target as HTMLInputElement).files?.[0] ?? null
}

function onCurpDocumentChange(event: Event) {
    form.curp_document = (event.target as HTMLInputElement).files?.[0] ?? null
}

function submit() {
    form.post(route('school.students.update', { school: props.school.slug, student: props.student.id }), {
        forceFormData: true,
    })
}

const generatedNote = computed(() => props.student.enrollment_number ?? '—')
</script>

<template>
    <Head :title="`Editar ${student.full_name}`" />

    <div class="max-w-4xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.students.index', school.slug)">
                    <ArrowLeft class="size-4" />
                </Link>
            </Button>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Editar alumno</h1>
                <p class="text-sm text-muted-foreground">{{ school.name }} · {{ student.full_name }}</p>
            </div>
        </div>

        <form class="space-y-8" @submit.prevent="submit">
            <section class="space-y-4">
                <h2 class="font-medium">Datos personales</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="first_name">Nombre(s) *</Label>
                        <Input id="first_name" v-model="form.first_name" />
                        <p v-if="form.errors.first_name" class="text-xs text-destructive">{{ form.errors.first_name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="last_name">Apellidos *</Label>
                        <Input id="last_name" v-model="form.last_name" />
                        <p v-if="form.errors.last_name" class="text-xs text-destructive">{{ form.errors.last_name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="curp">CURP</Label>
                        <Input id="curp" v-model="form.curp" maxlength="18" class="uppercase" />
                        <p v-if="form.errors.curp" class="text-xs text-destructive">{{ form.errors.curp }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="birth_date">Fecha de nacimiento</Label>
                        <Input id="birth_date" v-model="form.birth_date" type="date" />
                        <p v-if="form.errors.birth_date" class="text-xs text-destructive">{{ form.errors.birth_date }}</p>
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="gender">Género</Label>
                        <Select v-model="form.gender">
                            <SelectTrigger id="gender">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="undisclosed">No especificado</SelectItem>
                                <SelectItem value="male">Masculino</SelectItem>
                                <SelectItem value="female">Femenino</SelectItem>
                                <SelectItem value="other">Otro</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="font-medium">Datos de contacto</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="form.email" type="email" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="phone">Teléfono</Label>
                        <Input id="phone" v-model="form.phone" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="address">Dirección</Label>
                        <Input id="address" v-model="form.address" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="city">Ciudad</Label>
                        <Input id="city" v-model="form.city" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="state">Estado</Label>
                        <Input id="state" v-model="form.state" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="postal_code">Código postal</Label>
                        <Input id="postal_code" v-model="form.postal_code" />
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="font-medium">Datos académicos</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="enrollment_number">Matrícula</Label>
                        <Input id="enrollment_number" v-model="form.enrollment_number" />
                        <p class="text-xs text-muted-foreground">Se generó automáticamente: {{ generatedNote }}</p>
                        <p v-if="form.errors.enrollment_number" class="text-xs text-destructive">{{ form.errors.enrollment_number }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="education_level">Nivel educativo</Label>
                        <Select v-model="form.education_level">
                            <SelectTrigger id="education_level">
                                <SelectValue placeholder="Selecciona un nivel" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="preescolar">Preescolar</SelectItem>
                                <SelectItem value="primaria">Primaria</SelectItem>
                                <SelectItem value="secundaria">Secundaria</SelectItem>
                                <SelectItem value="preparatoria">Preparatoria</SelectItem>
                                <SelectItem value="universidad">Universidad</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="grade">Grado</Label>
                        <Input id="grade" v-model="form.grade" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="group">Grupo</Label>
                        <Input id="group" v-model="form.group" />
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="font-medium">Documentos y observaciones</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="photo">Fotografía</Label>
                        <Input id="photo" type="file" accept="image/*" @change="onPhotoChange" />
                        <img v-if="photoPreview" :src="photoPreview" alt="Preview" class="mt-2 h-24 w-24 rounded-lg object-cover border" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="birth_certificate">Acta de nacimiento</Label>
                        <Input id="birth_certificate" type="file" @change="onBirthCertificateChange" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="curp_document">Documento CURP</Label>
                        <Input id="curp_document" type="file" @change="onCurpDocumentChange" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="notes">Observaciones</Label>
                        <Textarea id="notes" v-model="form.notes" rows="4" />
                    </div>
                </div>
            </section>

            <Card class="bg-muted/40">
                <CardContent class="pt-4 flex items-center justify-between gap-3 flex-wrap">
                    <p class="text-sm text-muted-foreground">La foto actual se mantiene si no subes una nueva.</p>
                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">
                            <Save class="size-4 mr-2" />
                            {{ form.processing ? 'Guardando...' : 'Guardar cambios' }}
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="route('school.students.show', { school: school.slug, student: student.id })">Cancelar</Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </form>
    </div>
</template>