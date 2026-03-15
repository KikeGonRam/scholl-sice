<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance'
import { Monitor, Moon, Sun } from 'lucide-vue-next'

const { appearance, updateAppearance } = useAppearance()

function toggleAppearance() {
    if (appearance.value === 'light') {
        updateAppearance('dark')
        return
    }

    if (appearance.value === 'dark') {
        updateAppearance('system')
        return
    }

    updateAppearance('light')
}
</script>

<template>
    <button
        type="button"
        class="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
        :title="`Tema: ${appearance}`"
        @click="toggleAppearance"
    >
        <Sun v-if="appearance === 'light'" class="h-4 w-4" />
        <Moon v-else-if="appearance === 'dark'" class="h-4 w-4" />
        <Monitor v-else class="h-4 w-4" />
        <span class="sr-only">Cambiar tema</span>
    </button>
</template>
