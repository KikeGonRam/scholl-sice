<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = withDefaults(defineProps<{
  class?: HTMLAttributes["class"]
  orientation?: "horizontal" | "vertical"
  decorative?: boolean
}>(), {
  orientation: "horizontal",
  decorative: true,
})
</script>

<template>
  <div
    :role="props.decorative ? undefined : 'separator'"
    :aria-orientation="props.orientation"
    :class="cn(
      'shrink-0 bg-border',
      props.orientation === 'horizontal' ? 'h-px w-full' : 'h-full w-px',
      props.class,
    )"
  />
</template>
