import { usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import type { NavItem } from '@/types/models'

// La página las define y el menú superior las pinta: el estado es compartido.
// Se guarda la ruta para no mostrar las de la página anterior.
const manual = ref<{ path: string; items: NavItem[] } | null>(null)

export function useBreadcrumbs() {
    const page = usePage()
    const path = () => page.url.split('?')[0]

    const breadcrumbs = computed<NavItem[]>(() => {
        const routeName = page.props.ziggy?.route as string | undefined
        const crumbs: NavItem[] = [{ label: 'Inicio', href: route('dashboard') }]

        if (manual.value?.path === path()) {
            return [...crumbs, ...manual.value.items]
        }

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
        manual.value = { path: path(), items }
    }

    return { breadcrumbs, setBreadcrumbs }
}
