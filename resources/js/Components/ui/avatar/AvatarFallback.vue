<script setup lang="ts">
import type { AvatarFallbackProps } from "reka-ui"
import { AvatarFallback as AvatarFallbackPrimitive } from "reka-ui"

const props = defineProps<AvatarFallbackProps>()
</script>

<template>
  <AvatarFallbackPrimitive v-bind="props">
    <slot />
  </AvatarFallbackPrimitive>
</template>
