<script setup lang="ts">
import { computed, type Component } from 'vue'
import { usePage } from '@inertiajs/vue3'
import ParentLayout from '@/Layouts/ParentLayout.vue'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'

/** Páginas comunes a todos (como el perfil): cada quien las ve con su menú. */
defineProps<{ title?: string }>()

const page = usePage()

const layout = computed<Component | string>(() => {
    const roles: string[] = (page.props.auth as any)?.user?.roles ?? []

    if (roles.includes('super-admin')) return SuperAdminLayout
    if (roles.includes('student')) return StudentLayout
    if (roles.includes('guardian') || roles.includes('parent')) return ParentLayout
    if (page.props.currentSchool) return SchoolLayout

    // Cuenta nueva: todavía no tiene rol ni escuela.
    return 'main'
})
</script>

<template>
    <component :is="layout">
        <slot />
    </component>
</template>
