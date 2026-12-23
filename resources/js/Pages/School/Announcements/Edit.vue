<script setup lang="ts">
import CreateForm from './Create.vue'
import SchoolLayout from '@/Layouts/SchoolLayout.vue'

// Reutilizamos el mismo componente para crear y editar
defineOptions({
    layout: SchoolLayout,
    inheritAttrs: false,
})
</script>

<template>
    <CreateForm v-bind="($attrs as any)" />
</template>
