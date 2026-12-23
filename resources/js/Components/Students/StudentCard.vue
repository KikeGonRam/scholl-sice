<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent } from '@/Components/ui/card'
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/avatar'
import {
    Eye, Pencil,
    UserX, UserCheck, Trash2,
} from 'lucide-vue-next'
import type { Student } from '@/types'
import { useStudents } from '@/composables/useStudents'

const props = defineProps<{
    student    : Student
    schoolSlug : string
}>()

const { isProcessing, toggleStatus, deleteStudent } =
    useStudents(props.schoolSlug)

const STATUS_VARIANTS: Record<string,
    'default' | 'secondary' | 'destructive' | 'outline'> = {
    active   : 'default',
    inactive : 'secondary',
    withdrawn: 'destructive',
}

const STATUS_LABELS: Record<string, string> = {
    active   : 'Activo',
    inactive : 'Inactivo',
    withdrawn: 'Baja',
}

const LEVEL_LABELS: Record<string, string> = {
    preescolar  : 'Preescolar',
    primaria    : 'Primaria',
    secundaria  : 'Secundaria',
    preparatoria: 'Preparatoria',
    universidad : 'Universidad',
}

function initials(name: string | null | undefined): string {
    if (!name) return 'AL'
    return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
}
</script>

<template>
    <Card
        class="group flex flex-col overflow-hidden transition-shadow hover:shadow-md"
        :class="{ 'opacity-60': student.status === 'withdrawn' }"
    >
        <CardContent class="pt-5 flex flex-col items-center text-center gap-3">
            <div class="relative">
                <Avatar class="size-20 rounded-xl">
                    <AvatarImage
                        :src="student.photo_url ?? ''"
                        :alt="student.full_name"
                    />
                    <AvatarFallback
                        class="flex size-full items-center justify-center bg-primary/10 text-primary text-xl font-bold"
                    >
                        {{ initials(student.full_name) }}
                    </AvatarFallback>
                </Avatar>
                <Badge
                    :variant="STATUS_VARIANTS[student.status]"
                    class="absolute -bottom-2 left-1/2 -translate-x-1/2 text-[10px] h-4 px-1.5 whitespace-nowrap"
                >
                    {{ STATUS_LABELS[student.status] }}
                </Badge>
            </div>

            <div class="mt-2 min-w-0 w-full">
                <p class="font-semibold text-sm leading-tight truncate">
                    {{ student.full_name }}
                </p>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Mat. {{ student.enrollment_number ?? '—' }}
                </p>
            </div>

            <div class="flex flex-wrap justify-center gap-1">
                <Badge
                    v-if="student.education_level"
                    variant="outline"
                    class="text-[10px] h-4 px-1.5"
                >
                    {{ LEVEL_LABELS[student.education_level] ?? student.education_level }}
                </Badge>
                <Badge
                    v-if="student.grade || student.group"
                    variant="outline"
                    class="text-[10px] h-4 px-1.5"
                >
                    {{ [student.grade, student.group].filter(Boolean).join(' ') }}
                </Badge>
            </div>

            <div class="flex w-full items-center gap-2 mt-1">
                <Button
                    variant="outline"
                    size="sm"
                    class="flex-1 text-xs h-7"
                    as-child
                >
                    <Link :href="route('school.students.show', {
                        school: schoolSlug, student: student.id
                    })">
                        <Eye class="size-3 mr-1" /> Ver
                    </Link>
                </Button>

                <Button v-if="$can('enrollment')" variant="ghost" size="icon" class="size-7 shrink-0" as-child>
                    <Link :href="route('school.students.edit', {
                        school: schoolSlug, student: student.id
                    })">
                        <Pencil class="size-4" />
                    </Link>
                </Button>

                <Button
                    variant="ghost"
                    size="icon"
                    class="size-7 shrink-0"
                    :disabled="isProcessing"
                    @click="toggleStatus(student.id)"
                >
                    <component
                        :is="student.status === 'active' ? UserX : UserCheck"
                        class="size-4"
                    />
                </Button>

                <Button
                    variant="ghost"
                    size="icon"
                    class="size-7 shrink-0 text-destructive hover:text-destructive"
                    :disabled="isProcessing"
                    @click="deleteStudent(student.id, student.full_name)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </CardContent>
    </Card>
</template>