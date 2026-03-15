<script setup lang="ts">
import type { AvatarImageProps } from "reka-ui"
import { AvatarImage as AvatarImagePrimitive } from "reka-ui"

const props = defineProps<AvatarImageProps>()
</script>

<template>
  <AvatarImagePrimitive v-bind="props" class="h-full w-full object-cover">
    <slot />
  </AvatarImagePrimitive>
</template>
