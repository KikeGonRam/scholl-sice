<script setup lang="ts">
import CreateForm from './Create.vue'

// Reutilizamos el mismo componente para crear y editar
defineOptions({
    layout: CreateForm.layout,
})
</script>

<template>
    <CreateForm />
</template>
