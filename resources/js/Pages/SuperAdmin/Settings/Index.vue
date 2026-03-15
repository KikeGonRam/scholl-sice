<script setup lang="ts">
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'

defineOptions({ layout: SuperAdminLayout })
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-foreground">Configuración</h1>
            <p class="text-muted-foreground mt-1">Configuración general del sistema</p>
        </div>
        <div class="flex items-center justify-center h-64 rounded-lg border-2 border-dashed border-border">
            <p class="text-muted-foreground">Módulo en desarrollo</p>
        </div>
    </div>
</template>
