<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <div
    data-slot="card-footer"
    :class="cn('flex items-center gap-3 px-2.5 pt-2.5 pb-1 text-xs text-ink-2', props.class)"
  >
    <slot />
  </div>
</template>
