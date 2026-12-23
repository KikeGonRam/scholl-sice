/** Función global de Ziggy (directiva @routes en app.blade.php). */
type RouteParams = string | number | null | undefined | object

interface ZiggyRoute {
    (name: string, params?: RouteParams, absolute?: boolean): string
    (): { current(name?: string, params?: RouteParams): boolean }
}

declare global {
    const route: ZiggyRoute
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: ZiggyRoute
    }
}

/** Datos que comparte App\Http\Middleware\HandleInertiaRequests. */
declare module '@inertiajs/core' {
    interface PageProps {
        ziggy: { route: string | null; location: string }
        auth: { user: { id: number; name: string; email: string; roles: string[]; school_id: number | null } | null }
    }
}

export {}
