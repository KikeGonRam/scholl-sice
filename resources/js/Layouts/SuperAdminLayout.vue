<script setup lang="ts">
import AppSidebar from '@/Components/Layout/AppSidebar.vue'
import AppTopbar from '@/Components/Layout/AppTopbar.vue'
import { Toaster } from '@/Components/ui/sonner'
import { usePage } from '@inertiajs/vue3'
import { computed, onMounted } from 'vue'

const page = usePage()

const flash = computed(() => page.props.flash as { success?: string; error?: string } | null)

// Apply stored theme on mount to avoid flash
onMounted(() => {
    const stored = localStorage.getItem('appearance')
    const isDark =
        stored === 'dark' ||
        ((!stored || stored === 'system') &&
            window.matchMedia('(prefers-color-scheme: dark)').matches)
    document.documentElement.classList.toggle('dark', isDark)
})
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-background text-foreground">
        <!-- Sidebar -->
        <AppSidebar />

        <!-- Main content area -->
        <div class="flex flex-col flex-1 overflow-hidden">
            <!-- Topbar -->
            <AppTopbar />

            <!-- Flash messages -->
            <div v-if="flash?.success || flash?.error" class="px-6 pt-4">
                <div
                    v-if="flash?.success"
                    class="flex items-center gap-2 p-3 rounded-lg bg-green-50 dark:bg-green-950 text-green-700 dark:text-green-400 text-sm border border-green-200 dark:border-green-800"
                >
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash?.error"
                    class="flex items-center gap-2 p-3 rounded-lg bg-red-50 dark:bg-red-950 text-red-700 dark:text-red-400 text-sm border border-red-200 dark:border-red-800"
                >
                    {{ flash.error }}
                </div>
            </div>

            <!-- Page content -->
            <main class="flex-1 overflow-y-auto p-6">
                <slot />
            </main>
        </div>
    </div>

    <Toaster rich-colors position="top-right" />
</template>
