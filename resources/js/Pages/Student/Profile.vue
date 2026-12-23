<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Label } from '@/Components/ui/label'
import { Input } from '@/Components/ui/input'
import { Textarea } from '@/Components/ui/textarea'

defineOptions({ layout: StudentLayout })

const props = defineProps<{
    student: any
    user: any
}>()

const form = useForm({
    phone: props.student?.phone ?? '',
    email: props.student?.email ?? props.user?.email ?? '',
    address: props.student?.address ?? '',
})

function save(): void {
    form.patch(route('student.profile.update'))
}

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2).map((v) => v[0]).join('').toUpperCase()
}
</script>

<template>
    <Head title="Mi perfil" />

    <div class="space-y-4">
        <Card>
            <CardContent class="pt-5 flex items-center gap-3">
                <!-- Avatar nativo -->
                <div class="size-16 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-secondary">
                    <img
                        v-if="student.photo_url || user.profile_photo_url"
                        :src="student.photo_url ?? user.profile_photo_url ?? ''"
                        :alt="student.full_name"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="size-full rounded-full bg-primary/10 text-primary font-semibold flex items-center justify-center text-lg"
                    >
                        {{ initials(student.full_name) }}
                    </div>
                </div>
                <div>
                    <h1 class="text-xl font-semibold">{{ student.full_name }}</h1>
                    <p class="text-xs text-muted-foreground">Matrícula: {{ student.enrollment_number ?? '—' }}</p>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Datos personales</CardTitle></CardHeader>
            <CardContent class="grid grid-cols-2 gap-3 text-sm">
                <div><p class="text-muted-foreground">CURP</p><p>{{ student.curp ?? '—' }}</p></div>
                <div><p class="text-muted-foreground">Fecha de nacimiento</p><p>{{ student.birth_date ?? '—' }}</p></div>
                <div><p class="text-muted-foreground">Género</p><p>{{ student.gender ?? '—' }}</p></div>
                <div><p class="text-muted-foreground">Nivel</p><p>{{ student.education_level ?? '—' }}</p></div>
                <div><p class="text-muted-foreground">Grado</p><p>{{ student.grade ?? '—' }}</p></div>
                <div><p class="text-muted-foreground">Grupo</p><p>{{ student.group ?? '—' }}</p></div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Datos de contacto</CardTitle></CardHeader>
            <CardContent class="space-y-3">
                <div class="space-y-1.5">
                    <Label>Teléfono</Label>
                    <Input v-model="form.phone" maxlength="20" />
                </div>
                <div class="space-y-1.5">
                    <Label>Email</Label>
                    <Input v-model="form.email" type="email" maxlength="150" />
                </div>
                <div class="space-y-1.5">
                    <Label>Dirección</Label>
                    <Textarea v-model="form.address" rows="3" maxlength="255" />
                </div>
                <div class="flex justify-end">
                    <Button :disabled="form.processing" @click="save">Guardar</Button>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Tutores registrados</CardTitle></CardHeader>
            <CardContent>
                <div v-if="student.guardians?.length" class="space-y-2">
                    <div
                        v-for="guardian in student.guardians"
                        :key="guardian.id"
                        class="rounded-lg border p-3"
                    >
                        <p class="font-medium">{{ guardian.full_name }}</p>
                        <p class="text-sm text-muted-foreground">{{ $label(guardian.relationship) }}</p>
                        <p class="text-sm">{{ guardian.phone ?? 'Sin teléfono' }}</p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">No hay tutores registrados</p>
            </CardContent>
        </Card>
    </div>
</template>
