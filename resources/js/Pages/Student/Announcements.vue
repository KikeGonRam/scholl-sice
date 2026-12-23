<script setup lang="ts">
import { ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Button } from '@/Components/ui/button'
import { Badge } from '@/Components/ui/badge'
import { formatDate } from '@/lib/dates'
import Pagination from '@/Components/ui/Pagination.vue'

defineOptions({ layout: StudentLayout })


const props = defineProps<{
    student: any
    announcements: { data: any[]; links: any[]; last_page: number }
}>()

const expanded = ref<number[]>([])

function toggle(id: number): void {
    expanded.value = expanded.value.includes(id)
        ? expanded.value.filter((item) => item !== id)
        : [...expanded.value, id]
}
</script>

<template>
    <Head title="Comunicados" />

    <div class="space-y-3">
        <Card v-for="announcement in announcements.data" :key="announcement.id">
            <CardHeader>
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            v-if="!announcement.is_read"
                            class="size-2.5 rounded-full bg-blue-500"
                        />
                        <CardTitle class="text-base">{{ announcement.title }}</CardTitle>
                    </div>
                    <Badge variant="secondary">{{ announcement.type_label }}</Badge>
                </div>
                <p class="text-xs text-muted-foreground">{{ formatDate(announcement.published_at, { dateStyle: 'long' }) }}</p>
            </CardHeader>

            <CardContent class="space-y-3">
                <p class="text-sm whitespace-pre-line" :class="expanded.includes(announcement.id) ? '' : 'line-clamp-3'">
                    {{ announcement.content }}
                </p>

                <Button variant="ghost" size="sm" @click="toggle(announcement.id)">
                    {{ expanded.includes(announcement.id) ? 'Ver menos' : 'Ver más' }}
                </Button>
            </CardContent>
        </Card>
        <Pagination v-if="announcements.last_page > 1" :links="announcements.links" />
    </div>
</template>
