<script setup lang="ts">
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'

defineProps<{ title?: string }>()
</script>

<template>
    <SuperAdminLayout>
        <slot />
    </SuperAdminLayout>
</template>
