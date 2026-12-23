<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import { Label } from '@/Components/ui/label'
import { Input } from '@/Components/ui/input'
import { Textarea } from '@/Components/ui/textarea'
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select'
import { Checkbox } from '@/Components/ui/checkbox'
import { ArrowLeft, Save } from 'lucide-vue-next'
import { useBreadcrumbs } from '@/composables/useBreadcrumbs'
import { toDateInput } from '@/lib/dates'

defineOptions({ layout: SchoolLayout })

const props = defineProps<{
    school: { id: number; name: string; slug: string; logo_url?: string | null }
    announcement?: {
        id: number
        title: string
        content: string
        type: string
        target_audience: string[] | null
        education_levels: string[] | null
        group_ids: number[] | null
        is_pinned: boolean
        is_active: boolean
        published_at: string
        expires_at: string | null
    }
    groups: Array<{ id: number; name: string; grade: string; education_level: string }>
    schoolYear: { id: number; name: string } | null
    types: Record<string, string>
    audiences: Record<string, string>
}>()

const { setBreadcrumbs } = useBreadcrumbs()

const isEdit = !!props.announcement

onMounted(() => {
    setBreadcrumbs([
        { label: props.school.name },
        { label: 'Comunicados', href: route('school.announcements.index', props.school.slug) },
        { label: isEdit ? 'Editar' : 'Nuevo' },
    ])
})

const form = ref({
    title: props.announcement?.title ?? '',
    content: props.announcement?.content ?? '',
    type: props.announcement?.type ?? 'general',
    target_audience: props.announcement?.target_audience ?? [],
    education_levels: props.announcement?.education_levels ?? [],
    group_ids: props.announcement?.group_ids ?? [],
    is_pinned: props.announcement?.is_pinned ?? false,
    is_active: props.announcement?.is_active ?? true,
    published_at: props.announcement?.published_at ? toDateInput(new Date(props.announcement.published_at)) : toDateInput(),
    expires_at: props.announcement?.expires_at ? toDateInput(new Date(props.announcement.expires_at)) : '',
})

function submit() {
    if (isEdit) {
        router.put(
            route('school.announcements.update', [props.school.slug, props.announcement!.id]),
            form.value
        )
    } else {
        router.post(
            route('school.announcements.store', props.school.slug),
            form.value
        )
    }
}

function goBack() {
    router.get(route('school.announcements.index', props.school.slug))
}

function toggleAudience(audience: string) {
    const index = form.value.target_audience.indexOf(audience)
    if (index > -1) {
        form.value.target_audience.splice(index, 1)
    } else {
        form.value.target_audience.push(audience)
    }
}

function toggleEducationLevel(level: string) {
    const index = form.value.education_levels.indexOf(level)
    if (index > -1) {
        form.value.education_levels.splice(index, 1)
    } else {
        form.value.education_levels.push(level)
    }
}

function toggleGroup(groupId: number) {
    const index = form.value.group_ids?.indexOf(groupId) ?? -1
    if (index > -1) {
        form.value.group_ids?.splice(index, 1)
    } else {
        if (!form.value.group_ids) form.value.group_ids = []
        form.value.group_ids.push(groupId)
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Editar Comunicado' : 'Nuevo Comunicado'" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-4">
            <Button variant="ghost" size="icon" @click="goBack">
                <ArrowLeft class="size-5" />
            </Button>
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ isEdit ? 'Editar Comunicado' : 'Nuevo Comunicado' }}
                </h1>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ isEdit ? 'Modifica la información del comunicado' : 'Crea un nuevo comunicado para la comunidad escolar' }}
                </p>
            </div>
        </div>

        <!-- Formulario principal -->
        <Card>
            <CardHeader>
                <CardTitle>Información del Comunicado</CardTitle>
                <CardDescription>
                    Completa la información básica del comunicado
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid grid-cols-1 gap-4">
                    <div class="space-y-2">
                        <Label for="title">Título *</Label>
                        <Input 
                            id="title"
                            v-model="form.title"
                            placeholder="Ej: Suspensión de actividades"
                            maxlength="200"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="type">Tipo de comunicado *</Label>
                        <Select v-model="form.type">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar tipo" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="(label, key) in types" :key="key" :value="key">
                                    {{ label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-2">
                        <Label for="content">Contenido *</Label>
                        <Textarea 
                            id="content"
                            v-model="form.content"
                            placeholder="Escribe el contenido del comunicado..."
                            rows="8"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Configuración avanzada -->
        <div class="space-y-4">
            <!-- Audiencia Objetivo -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Audiencia Objetivo</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <p class="text-sm text-muted-foreground">
                            Selecciona a quién va dirigido este comunicado. Si no seleccionas nada, será visible para todos.
                        </p>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <div v-for="(label, key) in audiences" :key="key"
                                 class="flex items-center space-x-2 rounded-lg border p-3">
                                <Checkbox
                                    :id="`aud-${key}`"
                                    :checked="form.target_audience.includes(key)"
                                    @update:checked="toggleAudience(key)"
                                />
                                <Label :for="`aud-${key}`" class="flex-1 cursor-pointer">
                                    {{ label }}
                                </Label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Niveles Educativos -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Niveles Educativos</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <p class="text-sm text-muted-foreground">
                            Filtra por niveles educativos específicos
                        </p>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <div class="flex items-center space-x-2 rounded-lg border p-3">
                                <Checkbox
                                    id="lvl-primaria"
                                    :checked="form.education_levels.includes('primaria')"
                                    @update:checked="toggleEducationLevel('primaria')"
                                />
                                <Label for="lvl-primaria" class="flex-1 cursor-pointer">Primaria</Label>
                            </div>
                            <div class="flex items-center space-x-2 rounded-lg border p-3">
                                <Checkbox
                                    id="lvl-secundaria"
                                    :checked="form.education_levels.includes('secundaria')"
                                    @update:checked="toggleEducationLevel('secundaria')"
                                />
                                <Label for="lvl-secundaria" class="flex-1 cursor-pointer">Secundaria</Label>
                            </div>
                            <div class="flex items-center space-x-2 rounded-lg border p-3">
                                <Checkbox
                                    id="lvl-preparatoria"
                                    :checked="form.education_levels.includes('preparatoria')"
                                    @update:checked="toggleEducationLevel('preparatoria')"
                                />
                                <Label for="lvl-preparatoria" class="flex-1 cursor-pointer">Preparatoria</Label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Grupos Específicos -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Grupos Específicos</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <p class="text-sm text-muted-foreground">
                            Selecciona grupos específicos para este comunicado
                        </p>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <div v-for="group in groups" :key="group.id"
                                 class="flex items-center space-x-2 rounded-lg border p-3">
                                <Checkbox
                                    :id="`grp-${group.id}`"
                                    :checked="form.group_ids?.includes(group.id)"
                                    @update:checked="toggleGroup(group.id)"
                                />
                                <Label :for="`grp-${group.id}`" class="flex-1 cursor-pointer">
                                    {{ group.grade }}° "{{ group.name }}"
                                </Label>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Configuración -->
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Configuración</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="published_at">Fecha de publicación</Label>
                                <Input
                                    id="published_at"
                                    v-model="form.published_at"
                                    type="date"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="expires_at">Fecha de expiración (opcional)</Label>
                                <Input
                                    id="expires_at"
                                    v-model="form.expires_at"
                                    type="date"
                                />
                            </div>
                        </div>

                        <div class="flex items-center justify-between rounded-lg border p-4">
                            <div class="space-y-0.5">
                                <Label for="is_pinned">Fijar comunicado</Label>
                                <p class="text-sm text-muted-foreground">
                                    El comunicado aparecerá destacado en la parte superior
                                </p>
                            </div>
                            <Checkbox id="is_pinned" :checked="form.is_pinned" @update:checked="form.is_pinned = $event" />
                        </div>

                        <div class="flex items-center justify-between rounded-lg border p-4">
                            <div class="space-y-0.5">
                                <Label for="is_active">Comunicado activo</Label>
                                <p class="text-sm text-muted-foreground">
                                    Los comunicados inactivos no son visibles para el público
                                </p>
                            </div>
                            <Checkbox id="is_active" :checked="form.is_active" @update:checked="form.is_active = $event" />
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Botones de acción -->
        <div class="flex items-center justify-end gap-2">
            <Button variant="outline" @click="goBack">
                Cancelar
            </Button>
            <Button @click="submit">
                <Save class="size-4 mr-2" />
                {{ isEdit ? 'Actualizar' : 'Crear' }} Comunicado
            </Button>
        </div>
    </div>
</template>
