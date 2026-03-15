<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Separator } from '@/components/ui/separator'
import { Checkbox } from '@/components/ui/checkbox'
import { ArrowLeft, Save } from 'lucide-vue-next'
import type { School, EducationLevel } from '@/types'

defineOptions({ layout: AppLayout })

const props = defineProps<{ school: School }>()

const LEVELS: { value: EducationLevel; label: string }[] = [
    { value: 'preescolar',   label: 'Preescolar'   },
    { value: 'primaria',     label: 'Primaria'      },
    { value: 'secundaria',   label: 'Secundaria'    },
    { value: 'preparatoria', label: 'Preparatoria'  },
    { value: 'universidad',  label: 'Universidad'   },
]

const form = useForm({
    name             : props.school.name,
    slug             : props.school.slug ?? '',
    cct              : props.school.cct ?? '',
    phone            : props.school.phone ?? '',
    email            : props.school.email ?? '',
    address          : props.school.address ?? '',
    city             : props.school.city ?? '',
    state            : props.school.state ?? '',
    postal_code      : props.school.postal_code ?? '',
    website          : props.school.website ?? '',
    director_name    : props.school.director_name ?? '',
    education_levels : [...(props.school.education_levels ?? [])],
    plan             : props.school.plan,
    max_students     : props.school.max_students,
    logo             : null as File | null,
    _method          : 'PUT',
})

function toggleLevel(level: EducationLevel) {
    const idx = form.education_levels.indexOf(level)
    if (idx >= 0) form.education_levels.splice(idx, 1)
    else form.education_levels.push(level)
}

function onLogoChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (file) form.logo = file
}

function submit() {
    form.post(route('admin.schools.update', props.school.id), {
        forceFormData: true,
    })
}
</script>

<template>
    <Head :title="`Editar — ${school.name}`" />

    <div class="max-w-3xl space-y-6">
        <!-- Encabezado -->
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" as="a" :href="route('admin.schools.index')">
                <ArrowLeft class="size-4" />
            </Button>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Editar escuela</h1>
                <p class="text-sm text-muted-foreground">Modifica la información de {{ school.name }}</p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-8" enctype="multipart/form-data">

            <!-- Datos generales -->
            <section class="space-y-4">
                <h2 class="font-medium">Datos generales</h2>
                <Separator />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2 space-y-1.5">
                        <Label for="name">Nombre de la escuela *</Label>
                        <Input id="name" v-model="form.name" placeholder="Ej. Instituto Tecnológico del Sur" />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="slug">Slug (URL)</Label>
                        <Input id="slug" v-model="form.slug" placeholder="instituto-tecnologico-sur" />
                        <p class="text-xs text-muted-foreground">Se genera automáticamente si lo dejas vacío.</p>
                        <p v-if="form.errors.slug" class="text-xs text-destructive">{{ form.errors.slug }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="cct">Clave CCT</Label>
                        <Input id="cct" v-model="form.cct" placeholder="Ej. 15EIT0001A" />
                        <p v-if="form.errors.cct" class="text-xs text-destructive">{{ form.errors.cct }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="director">Director / Directora</Label>
                        <Input id="director" v-model="form.director_name" placeholder="Nombre completo" />
                        <p v-if="form.errors.director_name" class="text-xs text-destructive">{{ form.errors.director_name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="logo">Logo</Label>
                        <!-- Logo actual -->
                        <img
                            v-if="school.logo_url"
                            :src="school.logo_url"
                            alt="Logo actual"
                            class="h-16 w-16 rounded-lg object-cover mb-2"
                        />
                        <Input id="logo" type="file" accept="image/png,image/jpeg,image/webp" @change="onLogoChange" />
                        <p class="text-xs text-muted-foreground">PNG, JPG o WebP — máx. 2MB</p>
                        <p v-if="form.errors.logo" class="text-xs text-destructive">{{ form.errors.logo }}</p>
                    </div>
                </div>
            </section>

            <!-- Contacto -->
            <section class="space-y-4">
                <h2 class="font-medium">Contacto</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="phone">Teléfono</Label>
                        <Input id="phone" v-model="form.phone" placeholder="(55) 1234-5678" />
                        <p v-if="form.errors.phone" class="text-xs text-destructive">{{ form.errors.phone }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="email">Correo electrónico</Label>
                        <Input id="email" v-model="form.email" type="email" placeholder="contacto@escuela.edu.mx" />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>
                    <div class="sm:col-span-2 space-y-1.5">
                        <Label for="website">Sitio web</Label>
                        <Input id="website" v-model="form.website" placeholder="https://www.escuela.edu.mx" />
                        <p v-if="form.errors.website" class="text-xs text-destructive">{{ form.errors.website }}</p>
                    </div>
                </div>
            </section>

            <!-- Dirección -->
            <section class="space-y-4">
                <h2 class="font-medium">Dirección</h2>
                <Separator />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2 space-y-1.5">
                        <Label for="address">Calle y número</Label>
                        <Input id="address" v-model="form.address" placeholder="Av. Principal 123" />
                        <p v-if="form.errors.address" class="text-xs text-destructive">{{ form.errors.address }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="city">Ciudad / Municipio</Label>
                        <Input id="city" v-model="form.city" placeholder="Ciudad de México" />
                        <p v-if="form.errors.city" class="text-xs text-destructive">{{ form.errors.city }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="state">Estado</Label>
                        <Input id="state" v-model="form.state" placeholder="Estado de México" />
                        <p v-if="form.errors.state" class="text-xs text-destructive">{{ form.errors.state }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="postal_code">Código postal</Label>
                        <Input id="postal_code" v-model="form.postal_code" placeholder="54000" maxlength="10" />
                        <p v-if="form.errors.postal_code" class="text-xs text-destructive">{{ form.errors.postal_code }}</p>
                    </div>
                </div>
            </section>

            <!-- Configuración académica -->
            <section class="space-y-4">
                <h2 class="font-medium">Configuración académica</h2>
                <Separator />
                <div class="space-y-3">
                    <Label>Niveles educativos</Label>
                    <div class="flex flex-wrap gap-4">
                        <div
                            v-for="lv in LEVELS"
                            :key="lv.value"
                            class="flex items-center gap-2"
                        >
                            <Checkbox
                                :id="lv.value"
                                :checked="form.education_levels.includes(lv.value)"
                                @update:checked="toggleLevel(lv.value)"
                            />
                            <Label :for="lv.value" class="font-normal cursor-pointer">
                                {{ lv.label }}
                            </Label>
                        </div>
                    </div>
                    <p v-if="form.errors.education_levels" class="text-xs text-destructive">
                        {{ form.errors.education_levels }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="plan">Plan contratado *</Label>
                        <select
                            id="plan"
                            v-model="form.plan"
                            class="flex h-10 w-full items-center rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>Seleccionar plan</option>
                            <option value="basic">Basic</option>
                            <option value="professional">Professional</option>
                            <option value="enterprise">Enterprise</option>
                        </select>
                        <p v-if="form.errors.plan" class="text-xs text-destructive">{{ form.errors.plan }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="max_students">Límite de alumnos *</Label>
                        <Input
                            id="max_students"
                            v-model.number="form.max_students"
                            type="number"
                            min="1"
                            max="99999"
                        />
                        <p v-if="form.errors.max_students" class="text-xs text-destructive">{{ form.errors.max_students }}</p>
                    </div>
                </div>
            </section>

            <!-- Acciones -->
            <div class="flex items-center gap-3 pt-2">
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4 mr-2" />
                    {{ form.processing ? 'Guardando...' : 'Guardar cambios' }}
                </Button>
                <Button variant="outline" as="a" :href="route('admin.schools.show', { school: school.slug })">
                    Cancelar
                </Button>
            </div>
        </form>
    </div>
</template>
