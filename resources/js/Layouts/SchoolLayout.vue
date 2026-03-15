<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Toaster } from '@/components/ui/sonner'
import { Button } from '@/components/ui/button'
import { Separator } from '@/components/ui/separator'
import {
    LayoutDashboard, CalendarDays, Users, GraduationCap,
    BookOpen, ClipboardList, CheckSquare, DollarSign,
    Megaphone, BarChart3, Settings, ChevronLeft,
    Bell, LogOut, User,
} from 'lucide-vue-next'
import AppBreadcrumbs from '@/Components/UI/AppBreadcrumbs.vue'
import AppThemeToggle from '@/Components/UI/AppThemeToggle.vue'

const props = defineProps<{
    school?: {
        id: number
        name: string
        slug: string
        logo_url?: string | null
    }
}>()

const collapsed = ref(false)
const page = usePage()

onMounted(() => {
    collapsed.value = localStorage.getItem('sice-school-sidebar') === 'collapsed'
})

function toggleSidebar() {
    collapsed.value = !collapsed.value
    localStorage.setItem(
        'sice-school-sidebar',
        collapsed.value ? 'collapsed' : 'expanded'
    )
}

watch(
    () => page.props.flash,
    (flash: any) => {
        if (flash?.success) toast.success(flash.success)
        if (flash?.error) toast.error(flash.error)
        if (flash?.warning) toast.warning(flash.warning)
        if (flash?.info) toast.info(flash.info)
    },
    { deep: true }
)

const user = computed(() => (page.props.auth as any)?.user)
const school = computed(() => props.school ?? (page.props.currentSchool as any))

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2).map((w: string) => w[0])
        .join('').toUpperCase()
}

function logout() {
    router.post(route('logout'))
}

const navItems = computed(() => {
    const slug = school.value?.slug ?? ''

    return [
        {
            label: 'Dashboard',
            href : route('school.dashboard', slug),
            icon : LayoutDashboard,
            key  : 'dashboard',
        },
        {
            label: 'Ciclos',
            href : route('school.school-years.index', slug),
            icon : CalendarDays,
            key  : 'school-years',
        },
        {
            label: 'Alumnos',
            href : route('school.students.index', slug),
            icon : Users,
            key  : 'students',
        },
        {
            label: 'Docentes',
            href : route('school.teachers.index', slug),
            icon : GraduationCap,
            key  : 'teachers',
        },
        {
            label: 'Materias',
            href : route('school.subjects.index', slug),
            icon : ClipboardList,
            key  : 'subjects',
        },
        {
            label: 'Grupos',
            href : route('school.groups.index', slug),
            icon : BookOpen,
            key  : 'groups',
        },
        {
            label: 'Calificaciones',
            href : '#',
            icon : ClipboardList,
            key  : 'grades',
        },
        {
            label: 'Asistencias',
            href : '#',
            icon : CheckSquare,
            key  : 'attendance',
        },
        {
            label: 'Cobranza',
            href : route('school.finance.concepts', slug),
            icon : DollarSign,
            key  : 'finance',
        },
        {
            label: 'Comunicados',
            href : '#',
            icon : Megaphone,
            key  : 'announcements',
        },
        {
            label: 'Reportes',
            href : '#',
            icon : BarChart3,
            key  : 'reports',
        },
        {
            label: 'Configuración',
            href : route('school.settings.index', slug),
            icon : Settings,
            key  : 'settings',
        },
    ]
})

function isActive(key: string): boolean {
    return page.url.includes(key)
}
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-background text-foreground">
        <aside
            class="relative flex h-screen flex-col border-r bg-card transition-all duration-300 shrink-0"
            :class="collapsed ? 'w-[60px]' : 'w-[220px]'"
        >
            <div class="flex h-16 items-center gap-2.5 px-3 shrink-0 overflow-hidden">
                <div class="inline-flex size-8 items-center justify-center rounded-lg bg-secondary overflow-hidden text-xs shrink-0">
                    <img
                        v-if="school?.logo_url"
                        :src="school.logo_url"
                        :alt="school?.name ?? 'Escuela'"
                        class="size-full object-cover"
                    />
                    <span
                        v-else
                        class="inline-flex size-full items-center justify-center rounded-lg bg-primary/10 text-primary font-bold"
                    >
                        {{ initials(school?.name ?? 'ES') }}
                    </span>
                </div>
                <Transition name="fade">
                    <div v-if="!collapsed" class="min-w-0">
                        <p class="font-semibold text-sm truncate leading-tight">
                            {{ school?.name ?? 'Escuela' }}
                        </p>
                        <p class="text-[10px] text-muted-foreground truncate">
                            Panel escolar
                        </p>
                    </div>
                </Transition>
            </div>

            <Separator />

            <nav class="flex-1 overflow-y-auto overflow-x-hidden py-3 px-2 space-y-0.5">
                <Link
                    v-for="item in navItems"
                    :key="item.key"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                    :class="[
                        isActive(item.key)
                            ? 'bg-accent text-accent-foreground'
                            : 'text-muted-foreground',
                        collapsed ? 'justify-center' : '',
                    ]"
                    :title="collapsed ? item.label : undefined"
                >
                    <component :is="item.icon" class="size-4 shrink-0" />
                    <Transition name="fade">
                        <span v-if="!collapsed" class="truncate">
                            {{ item.label }}
                        </span>
                    </Transition>
                </Link>
            </nav>

            <Separator />

            <div class="flex h-12 items-center px-2 shrink-0">
                <Button
                    variant="ghost" size="icon"
                    class="size-8 ml-auto"
                    @click="toggleSidebar"
                >
                    <ChevronLeft
                        class="size-4 transition-transform duration-300"
                        :class="{ 'rotate-180': collapsed }"
                    />
                </Button>
            </div>
        </aside>

        <div class="flex flex-1 flex-col overflow-hidden min-w-0">
            <header class="flex h-16 shrink-0 items-center gap-4 border-b bg-card px-6">
                <div class="flex-1 min-w-0">
                    <AppBreadcrumbs />
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <Button variant="ghost" size="icon" class="size-8">
                        <Bell class="size-4" />
                    </Button>

                    <AppThemeToggle />

                    <Separator orientation="vertical" class="h-6 mx-1" />

                    <div class="inline-flex size-7 items-center justify-center rounded-full bg-secondary overflow-hidden text-xs shrink-0">
                        <img
                            v-if="user?.profile_photo_url"
                            :src="user.profile_photo_url"
                            :alt="user?.name ?? ''"
                            class="size-full object-cover"
                        />
                        <span
                            v-else
                            class="inline-flex size-full items-center justify-center bg-primary/10 text-primary"
                        >
                            {{ initials(user?.name ?? '') }}
                        </span>
                    </div>

                    <Link
                        :href="route('profile.show')"
                        class="inline-flex h-8 items-center gap-2 rounded-md px-2 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
                    >
                        <User class="size-4" />
                        <span class="hidden sm:inline truncate max-w-[120px]">
                            {{ user?.name }}
                        </span>
                    </Link>

                    <Button variant="ghost" size="sm" class="gap-2" @click="logout">
                        <LogOut class="size-4" />
                        <span class="hidden sm:inline">Cerrar sesión</span>
                    </Button>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto">
                <div class="container mx-auto px-6 py-6 max-w-7xl">
                    <slot />
                </div>
            </main>
        </div>

        <Toaster position="bottom-right" rich-colors close-button />
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from,
.fade-leave-to    { opacity: 0; }
</style>