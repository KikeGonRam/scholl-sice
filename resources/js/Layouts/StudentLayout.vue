<script setup lang="ts">
import { computed, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Toaster } from '@/components/ui/sonner'
import { Button } from '@/components/ui/button'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem,
    DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
    LayoutDashboard, GraduationCap, CheckSquare,
    Calendar, DollarSign, Bell, MessageSquare,
    UserCircle, LogOut,
} from 'lucide-vue-next'
import { useAppearance } from '@/composables/useAppearance'

const page = usePage()
const user = computed(() => (page.props.auth as any)?.user)
const studentProfile = computed(() =>
    (page.props.studentProfile as any) ?? null
)

const { } = useAppearance()

watch(
    () => page.props.flash,
    (flash: any) => {
        if (flash?.success) toast.success(flash.success)
        if (flash?.error)   toast.error(flash.error)
        if (flash?.info)    toast.info(flash.info)
    },
    { deep: true }
)

function initials(name: string | null | undefined): string {
    if (!name) return '??'
    return name.split(' ').slice(0, 2)
        .map((w: string) => w[0]).join('').toUpperCase()
}

function logout() { router.post(route('logout')) }

const navItems = [
    { label: 'Inicio',         href: route('student.dashboard'),     icon: LayoutDashboard },
    { label: 'Calificaciones', href: route('student.grades'),        icon: GraduationCap   },
    { label: 'Asistencia',     href: route('student.attendance'),    icon: CheckSquare     },
    { label: 'Horario',        href: route('student.schedule'),      icon: Calendar        },
    { label: 'Pagos',          href: route('student.finance'),       icon: DollarSign      },
    { label: 'Avisos',         href: route('student.announcements'), icon: Bell            },
    { label: 'Mensajes',       href: route('student.messages.index'),icon: MessageSquare   },
    { label: 'Perfil',         href: route('student.profile'),       icon: UserCircle      },
]

function isActive(href: string): boolean {
    return page.url.startsWith(href.replace(window.location.origin, ''))
}
</script>

<template>
    <div class="min-h-screen bg-indigo-50 dark:bg-indigo-950/20
                text-foreground">

        <!-- Topbar -->
        <header class="sticky top-0 z-40 bg-indigo-600 dark:bg-indigo-900
                        text-white shadow-md">
            <div class="max-w-lg mx-auto flex h-14 items-center
                        justify-between px-4">

                <!-- Brand -->
                <Link :href="route('student.dashboard')"
                      class="flex items-center gap-2">
                    <div class="size-7 rounded-lg bg-white/20
                                flex items-center justify-center">
                        <GraduationCap class="size-4 text-white" />
                    </div>
                    <span class="font-bold text-sm">SICE</span>
                    <Badge class="text-[10px] bg-white/20
                                  text-white border-white/30">
                        Estudiante
                    </Badge>
                </Link>

                <!-- Avatar + menú -->
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost"
                                class="size-8 p-0 hover:bg-white/10">
                            <Avatar class="size-7">
                                <AvatarImage
                                    :src="studentProfile?.photo_url
                                          ?? user?.profile_photo_url ?? ''"
                                />
                                <AvatarFallback
                                    class="text-xs bg-white/20 text-white"
                                >
                                    {{ initials(user?.name ?? '') }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-52">
                        <DropdownMenuLabel class="font-normal text-xs">
                            <div>
                                <p class="font-medium">{{ user?.name }}</p>
                                <p class="text-muted-foreground">
                                    {{ studentProfile?.enrollment_number ?? '' }}
                                </p>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link :href="route('student.profile')">
                                <UserCircle class="size-4 mr-2" />
                                Mi perfil
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            class="text-destructive"
                            @click="logout"
                        >
                            <LogOut class="size-4 mr-2" /> Cerrar sesión
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>

        <!-- Contenido principal -->
        <main class="max-w-lg mx-auto px-4 py-5 pb-24">
            <slot />
        </main>

        <!-- Bottom navigation -->
        <nav class="fixed bottom-0 left-0 right-0 z-40
                    bg-white dark:bg-slate-900 border-t">
            <div class="max-w-lg mx-auto grid grid-cols-5 h-16">
                <Link
                    v-for="item in navItems.slice(0, 5)"
                    :key="item.label"
                    :href="item.href"
                    class="flex flex-col items-center justify-center
                           gap-0.5 text-[10px] transition-colors"
                    :class="isActive(item.href)
                        ? 'text-indigo-600 dark:text-indigo-400'
                        : 'text-muted-foreground hover:text-foreground'"
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ item.label }}</span>
                </Link>
            </div>
        </nav>

        <Toaster position="top-center" rich-colors />
    </div>
</template>
