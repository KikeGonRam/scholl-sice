<script setup lang="ts">
import { computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { LogOut, User } from 'lucide-vue-next'
import AppBreadcrumbs from '@/Components/ui/AppBreadcrumbs.vue'
import AppThemeToggle from '@/Components/ui/AppThemeToggle.vue'

const page = usePage()

const user = computed(() => page.props.auth?.user as { name: string; email: string } | null)

const initials = computed(() => {
    if (!user.value?.name) return '?'
    return user.value.name
        .split(' ')
        .slice(0, 2)
        .map((n: string) => n[0])
        .join('')
        .toUpperCase()
})

function logout() {
    router.post(route('logout'))
}
</script>

<template>
    <header class="flex items-center h-16 px-6 border-b border-border bg-card shrink-0">
        <!-- Breadcrumbs -->
        <div class="flex-1 min-w-0">
            <AppBreadcrumbs />
        </div>

        <!-- Right actions -->
        <div class="flex items-center gap-2 ml-4">
            <AppThemeToggle />

            <div class="flex items-center gap-2">
                <span
                    class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-primary text-xs font-medium text-primary-foreground"
                >
                    {{ initials }}
                </span>

                <Link
                    :href="route('profile.show')"
                    class="inline-flex h-9 items-center gap-1 rounded-md px-2 text-sm hover:bg-accent hover:text-accent-foreground"
                >
                    <User class="h-4 w-4" />
                    <span class="hidden sm:inline">Mi perfil</span>
                </Link>

                <button
                    type="button"
                    class="inline-flex h-9 items-center gap-1 rounded-md px-2 text-sm text-destructive hover:bg-accent"
                    @click="logout"
                >
                    <LogOut class="h-4 w-4" />
                    <span class="hidden sm:inline">Cerrar sesión</span>
                </button>
            </div>
        </div>
    </header>
</template>
