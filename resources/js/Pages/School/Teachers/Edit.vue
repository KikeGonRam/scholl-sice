<script setup lang="ts">
import { onMounted } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import {
    Select, SelectContent, SelectItem,
    SelectTrigger, SelectValue,
} from '@/components/ui/select'
import { ArrowLeft, Save } from 'lucide-vue-next'
import type { Teacher } from '@/types'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string }
    teacher: Teacher
}>()

const { setBreadcrumbs } = useBreadcrumbs()
onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Docentes', href: route('school.teachers.index', props.school.slug) },
        { label: props.teacher.full_name, href: route('school.teachers.show', { school: props.school.slug, teacher: props.teacher.id }) },
        { label: 'Editar' },
    ])
})

const form = useForm({
    first_name: props.teacher.first_name,
    last_name: props.teacher.last_name,
    rfc: props.teacher.rfc ?? '',
    curp: props.teacher.curp ?? '',
    specialty: props.teacher.specialty ?? '',
    contract_type: props.teacher.contract_type,
    email: props.teacher.email ?? '',
    phone: props.teacher.phone ?? '',
    address: props.teacher.address ?? '',
    city: props.teacher.city ?? '',
    state: props.teacher.state ?? '',
    postal_code: props.teacher.postal_code ?? '',
    status: props.teacher.status,
    notes: props.teacher.notes ?? '',
    photo: null as File | null,
})

function onPhotoChange(event: Event) {
    form.photo = (event.target as HTMLInputElement).files?.[0] ?? null
}

function submit() {
    form.post(route('school.teachers.update', { school: props.school.slug, teacher: props.teacher.id }), {
        method: 'put',
        forceFormData: true,
    })
}
</script>

<template>
    <Head :title="`Editar ${teacher.full_name}`" />

    <div class="max-w-4xl space-y-6">
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as-child>
                <Link :href="route('school.teachers.show', { school: school.slug, teacher: teacher.id })"><ArrowLeft class="size-4" /></Link>
            </Button>
            <h1 class="text-2xl font-semibold tracking-tight">Editar docente</h1>
        </div>

        <form class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="space-y-1.5"><Label>Nombre(s) *</Label><Input v-model="form.first_name" /></div>
            <div class="space-y-1.5"><Label>Apellidos *</Label><Input v-model="form.last_name" /></div>
            <div class="space-y-1.5"><Label>RFC</Label><Input v-model="form.rfc" /></div>
            <div class="space-y-1.5"><Label>CURP</Label><Input v-model="form.curp" /></div>
            <div class="space-y-1.5"><Label>Especialidad</Label><Input v-model="form.specialty" /></div>
            <div class="space-y-1.5">
                <Label>Contrato</Label>
                <Select v-model="form.contract_type">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="base">Base</SelectItem>
                        <SelectItem value="interino">Interino</SelectItem>
                        <SelectItem value="hora-clase">Hora-clase</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5">
                <Label>Estado</Label>
                <Select v-model="form.status">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="active">Activo</SelectItem>
                        <SelectItem value="inactive">Inactivo</SelectItem>
                        <SelectItem value="withdrawn">Baja</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-1.5"><Label>Foto</Label><Input type="file" accept="image/*" @change="onPhotoChange" /></div>
            <div class="space-y-1.5"><Label>Email</Label><Input v-model="form.email" type="email" /></div>
            <div class="space-y-1.5"><Label>Telefono</Label><Input v-model="form.phone" /></div>
            <div class="space-y-1.5 sm:col-span-2"><Label>Direccion</Label><Input v-model="form.address" /></div>
            <div class="space-y-1.5"><Label>Ciudad</Label><Input v-model="form.city" /></div>
            <div class="space-y-1.5"><Label>Estado</Label><Input v-model="form.state" /></div>
            <div class="space-y-1.5"><Label>Codigo postal</Label><Input v-model="form.postal_code" /></div>
            <div class="space-y-1.5 sm:col-span-2"><Label>Notas</Label><Textarea v-model="form.notes" rows="4" /></div>

            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                <Button type="button" variant="outline" as-child>
                    <Link :href="route('school.teachers.show', { school: school.slug, teacher: teacher.id })">Cancelar</Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4 mr-2" /> Guardar cambios
                </Button>
            </div>
        </form>
    </div>
</template>
