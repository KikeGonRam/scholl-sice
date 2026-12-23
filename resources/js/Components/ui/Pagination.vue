<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'

type PaginationLink = {
    url: string | null
    label: string
    active: boolean
}

const props = withDefaults(defineProps<{
    links?: PaginationLink[]
    previousPageUrl?: string | null
    nextPageUrl?: string | null
}>(), {
    links: () => [],
    previousPageUrl: null,
    nextPageUrl: null,
})

const hasOffsetPagination = computed(() => props.links.length > 0)
</script>

<template>
    <div class="flex items-center justify-center gap-1">
        <template v-if="hasOffsetPagination">
            <template v-for="link in links" :key="link.label">
                <Button v-if="link.url" as-child size="sm" :variant="link.active ? 'default' : 'outline'">
                    <Link :href="link.url" v-html="link.label" />
                </Button>
                <Button v-else size="sm" variant="outline" disabled v-html="link.label" />
            </template>
        </template>

        <template v-else>
            <Button v-if="previousPageUrl" as-child size="sm" variant="outline">
                <Link :href="previousPageUrl">Anterior</Link>
            </Button>
            <Button v-else size="sm" variant="outline" disabled>Anterior</Button>

            <Button v-if="nextPageUrl" as-child size="sm" variant="outline">
                <Link :href="nextPageUrl">Siguiente</Link>
            </Button>
            <Button v-else size="sm" variant="outline" disabled>Siguiente</Button>
        </template>
    </div>
</template>
