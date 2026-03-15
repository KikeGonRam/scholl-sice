<script setup lang="ts">
import { computed, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Toaster } from '@/components/ui/sonner'
import { Button } from '@/components/ui/button'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import {
    LayoutDashboard, BookOpen, Calendar, DollarSign, Bell,
    UserCircle, LogOut, Users,
} from 'lucide-vue-next'
import { useAppearance } from '@/composables/useAppearance'

const page = usePage()
const user = computed(() => (page.props.auth as any)?.user)

const { toggleAppearance, isDark } = useAppearance()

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
    { label: 'Inicio',         href: route('parent.dashboard'),     icon: LayoutDashboard },
    { label: 'Mis Hijos',      href: route('parent.dashboard'),     icon: Users           },
    { label: 'Calificaciones', href: '#',                           icon: BookOpen        },
    { label: 'Asistencias',    href: '#',                           icon: Calendar        },
    { label: 'Pagos',          href: '#',                           icon: DollarSign      },
    { label: 'Avisos',         href: route('parent.announcements'), icon: Bell            },
    { label: 'Perfil',         href: route('profile.show'),         icon: UserCircle      },
]
</script>

<template>
    <div class="min-h-screen bg-purple-50 dark:bg-purple-950/20 text-foreground">

        <!-- Topbar -->
        <header class="sticky top-0 z-40 bg-purple-600 dark:bg-purple-900 text-white shadow-md">
            <div class="max-w-5xl mx-auto flex h-14 items-center justify-between px-4">

                <!-- Brand -->
                <Link :href="route('parent.dashboard')"
                      class="flex items-center gap-2">
                    <div class="size-7 rounded-lg bg-white/20 flex items-center justify-center">
                        <Users class="size-4 text-white" />
                    </div>
                    <span class="font-bold text-sm">SICE Padres</span>
                </Link>

                <!-- Right side -->
                <div class="flex items-center gap-2">
                    <!-- Theme toggle -->
                    <Button variant="ghost" size="icon" @click="toggleAppearance"
                            class="text-white hover:bg-white/20">
                        <span class="sr-only">Cambiar tema</span>
                        <svg v-if="!isDark" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <svg v-else class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </Button>

                    <!-- User menu -->
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" size="icon" class="text-white hover:bg-white/20">
                                <Avatar class="size-7">
                                    <AvatarImage :src="user?.profile_photo_url" />
                                    <AvatarFallback class="bg-purple-200 text-purple-700 text-xs">
                                        {{ initials(user?.name) }}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-48">
                            <DropdownMenuLabel>
                                <div class="flex flex-col space-y-1">
                                    <span class="text-sm font-medium">{{ user?.name }}</span>
                                    <span class="text-xs text-muted-foreground">{{ user?.email }}</span>
                                </div>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem as-child>
                                <Link :href="route('profile.show')" class="flex items-center gap-2">
                                    <UserCircle class="size-4" />
                                    Perfil
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem as-child>
                                <Link :href="route('profile.edit')" class="flex items-center gap-2">
                                    <UserCircle class="size-4" />
                                    Configuración
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem @click="logout" class="flex items-center gap-2 text-destructive">
                                <LogOut class="size-4" />
                                Cerrar sesión
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="bg-white dark:bg-zinc-900 border-b shadow-sm">
            <div class="max-w-5xl mx-auto px-4">
                <div class="flex gap-1 overflow-x-auto py-2">
                    <Link v-for="item in navItems" :key="item.label" :href="item.href"
                          class="flex items-center gap-2 px-3 py-2 rounded-md text-sm font-medium whitespace-nowrap transition-colors"
                          :class="page.url.startsWith(item.href.replace(window.location.origin, ''))
                              ? 'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300'
                              : 'text-muted-foreground hover:bg-muted hover:text-foreground'">
                        <component :is="item.icon" class="size-4" />
                        {{ item.label }}
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Page content -->
        <main class="max-w-5xl mx-auto px-4 py-6">
            <slot />
        </main>

        <Toaster />
    </div>
</template>
