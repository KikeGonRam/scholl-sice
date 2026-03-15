<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import {
    BarChart3,
    Building2,
    ChevronLeft,
    GraduationCap,
    LayoutDashboard,
    Settings,
    Users,
} from 'lucide-vue-next'
import { computed, ref } from 'vue'
import { cn } from '@/lib/utils'

const page = usePage()
const collapsed = ref(false)

const navItems = computed(() => [
    {
        label: 'Dashboard',
        href: route('admin.dashboard'),
        icon: LayoutDashboard,
        name: 'admin.dashboard',
    },
    {
        label: 'Escuelas',
        href: route('admin.schools.index'),
        icon: Building2,
        name: 'admin.schools',
    },
    {
        label: 'Usuarios',
        href: route('admin.users.index'),
        icon: Users,
        name: 'admin.users',
    },
    {
        label: 'Reportes',
        href: route('admin.reports.index'),
        icon: BarChart3,
        name: 'admin.reports',
    },
    {
        label: 'Configuración',
        href: route('admin.settings.index'),
        icon: Settings,
        name: 'admin.settings',
    },
])

function isActive(routeName: string): boolean {
    const current = page.props.ziggy?.route as string | undefined
    if (!current) return false
    return current === routeName || current.startsWith(routeName.replace('.index', ''))
}
</script>

<template>
    <aside
        :class="cn(
            'flex flex-col h-full bg-card border-r border-border transition-all duration-300',
            collapsed ? 'w-16' : 'w-64',
        )"
    >
        <!-- Logo / Brand -->
        <div class="flex items-center h-16 px-4 border-b border-border shrink-0">
            <div class="flex items-center gap-3 overflow-hidden">
                <div class="flex items-center justify-center w-8 h-8 bg-primary rounded-lg shrink-0">
                    <GraduationCap class="w-5 h-5 text-primary-foreground" />
                </div>
                <span
                    v-if="!collapsed"
                    class="font-bold text-lg text-foreground whitespace-nowrap transition-opacity duration-200"
                >
                    SICE
                </span>
            </div>
            <button
                class="ml-auto text-muted-foreground hover:text-foreground transition-colors"
                @click="collapsed = !collapsed"
            >
                <ChevronLeft
                    :class="cn('w-5 h-5 transition-transform duration-300', collapsed && 'rotate-180')"
                />
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-4 px-2 space-y-1">
            <Link
                v-for="item in navItems"
                :key="item.name"
                :href="item.href"
                :class="cn(
                    'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                    isActive(item.name)
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                    collapsed ? 'justify-center' : '',
                )"
            >
                <component :is="item.icon" class="w-5 h-5 shrink-0" />
                <span v-if="!collapsed" class="whitespace-nowrap">{{ item.label }}</span>
            </Link>
        </nav>

        <!-- Version badge -->
        <div v-if="!collapsed" class="px-4 py-3 border-t border-border">
            <p class="text-xs text-muted-foreground">SICE v1.0</p>
        </div>
    </aside>
</template>
