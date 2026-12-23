import type { App } from 'vue'
import { usePage } from '@inertiajs/vue3'

/** Mismas claves que App\Support\SchoolRoles::abilities. */
export type Ability =
    | 'enrollment' | 'planning' | 'gradesView' | 'gradesEdit'
    | 'attendanceView' | 'attendanceEdit' | 'finance' | 'settings'

/**
 * Oculta en pantalla lo que el rol no puede usar. La protección real está en
 * routes/school.php; esto solo evita botones que terminarían en un 403.
 */
export function can(ability: Ability): boolean {
    return Boolean((usePage().props.can as Partial<Record<Ability, boolean>> | null)?.[ability])
}

export const CanPlugin = {
    install(app: App): void {
        app.config.globalProperties.$can = can
    },
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $can: typeof can
    }
}
