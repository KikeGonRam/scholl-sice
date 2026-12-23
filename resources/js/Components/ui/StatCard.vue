<script setup lang="ts">
import type { Component } from 'vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { cn } from '@/lib/utils'

interface Props {
    title: string
    value: string | number
    description?: string
    icon?: string
    iconComponent?: Component
    iconClass?: string
    trend?: 'up' | 'down' | 'neutral'
    trendValue?: string
    colorClass?: string
}

const props = withDefaults(defineProps<Props>(), {
    trend: 'neutral',
    colorClass: 'text-primary',
})
</script>

<template>
    <Card class="hover:shadow-md transition-shadow">
        <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
                {{ title }}
            </CardTitle>
            <div
                v-if="iconComponent"
                :class="cn('flex h-8 w-8 items-center justify-center rounded-md', iconClass)"
            >
                <component :is="iconComponent" class="h-4 w-4" />
            </div>
            <span v-if="icon" :class="cn('text-2xl', colorClass)">{{ icon }}</span>
        </CardHeader>
        <CardContent>
            <div :class="cn('text-3xl font-bold', colorClass)">{{ value }}</div>
            <p v-if="description" class="text-xs text-muted-foreground mt-1">
                {{ description }}
            </p>
            <div v-if="trendValue" class="flex items-center mt-2 text-xs">
                <span
                    :class="{
                        'text-green-600 dark:text-green-400': trend === 'up',
                        'text-red-600 dark:text-red-400': trend === 'down',
                        'text-muted-foreground': trend === 'neutral',
                    }"
                >
                    {{ trendValue }}
                </span>
            </div>
        </CardContent>
    </Card>
</template>
