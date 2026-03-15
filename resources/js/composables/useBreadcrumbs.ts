import { usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import type { NavItem } from '@/types/models'

export function useBreadcrumbs() {
    const page = usePage()
    const manualBreadcrumbs = ref<NavItem[] | null>(null)

    const breadcrumbs = computed<NavItem[]>(() => {
        if (manualBreadcrumbs.value) {
            return manualBreadcrumbs.value
        }

        const routeName = page.props.ziggy?.route as string | undefined
        const crumbs: NavItem[] = [{ label: 'Inicio', href: route('admin.dashboard') }]

        if (!routeName) return crumbs

        const map: Record<string, NavItem[]> = {
            'admin.schools.index': [{ label: 'Escuelas', href: route('admin.schools.index') }],
            'admin.schools.create': [
                { label: 'Escuelas', href: route('admin.schools.index') },
                { label: 'Nueva escuela' },
            ],
            'admin.schools.edit': [
                { label: 'Escuelas', href: route('admin.schools.index') },
                { label: 'Editar escuela' },
            ],
            'admin.schools.show': [
                { label: 'Escuelas', href: route('admin.schools.index') },
                { label: 'Detalle de escuela' },
            ],
            'admin.users.index': [{ label: 'Usuarios', href: route('admin.users.index') }],
            'admin.reports.index': [{ label: 'Reportes', href: route('admin.reports.index') }],
            'admin.settings.index': [{ label: 'Configuración', href: route('admin.settings.index') }],
        }

        return [...crumbs, ...(map[routeName] ?? [])]
    })

    function setBreadcrumbs(items: NavItem[]) {
        manualBreadcrumbs.value = items
    }

    return { breadcrumbs, setBreadcrumbs }
}
