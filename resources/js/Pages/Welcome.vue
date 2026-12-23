<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import {
    CalendarCheck, ClipboardList, GraduationCap, Megaphone, ShieldCheck, Wallet,
} from 'lucide-vue-next'
import AppThemeToggle from '@/Components/ui/AppThemeToggle.vue'
import { Button } from '@/Components/ui/button'
import { Card, CardContent } from '@/Components/ui/card'

defineProps<{ canRegister?: boolean }>()

const features = [
    { icon: GraduationCap, title: 'Alumnos y grupos', text: 'Expediente, tutores, docentes, materias y ciclos escolares.' },
    { icon: ClipboardList, title: 'Calificaciones', text: 'Captura por periodo, promedios y boletas en PDF.' },
    { icon: CalendarCheck, title: 'Asistencia', text: 'Lista diaria, justificantes y alumnos en riesgo.' },
    { icon: Wallet, title: 'Cobranza', text: 'Colegiaturas, becas, pagos parciales y recibos.' },
    { icon: Megaphone, title: 'Comunicación', text: 'Comunicados por grupo y mensajes con docentes.' },
    { icon: ShieldCheck, title: 'Cada escuela, separada', text: 'Permisos por rol y datos aislados entre escuelas.' },
]
</script>

<template>
    <Head title="Inicio" />

    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
            <span class="flex items-center gap-2 text-lg font-bold">
                <span class="inline-flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    <GraduationCap class="size-5" />
                </span>
                SICE
            </span>

            <nav class="flex items-center gap-2">
                <AppThemeToggle />
                <Button v-if="$page.props.auth?.user" as-child>
                    <Link :href="route('dashboard')">Ir a mi panel</Link>
                </Button>
                <template v-else>
                    <Button v-if="canRegister" variant="ghost" as-child>
                        <Link :href="route('register')">Crear cuenta</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="route('login')">Entrar</Link>
                    </Button>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-6 pb-20">
            <section class="py-16 text-center sm:py-24">
                <h1 class="mx-auto max-w-3xl text-4xl font-bold tracking-tight text-balance sm:text-5xl">
                    El control escolar completo, en un solo lugar
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-lg text-muted-foreground text-balance">
                    SICE reúne la administración de la escuela con un portal para alumnos y otro para sus familias.
                </p>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Funciones">
                <Card v-for="feature in features" :key="feature.title">
                    <CardContent class="pt-6">
                        <component :is="feature.icon" class="size-6 text-primary" />
                        <h2 class="mt-3 font-semibold">{{ feature.title }}</h2>
                        <p class="mt-1 text-sm text-muted-foreground">{{ feature.text }}</p>
                    </CardContent>
                </Card>
            </section>
        </main>
    </div>
</template>
