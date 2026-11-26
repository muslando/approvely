<script setup lang="ts">
import type { ContentType } from '~/types/api'
import { channel } from '~/utils/channels'

/** Channel logo (brand colours for social, grey glyph otherwise) + optional name. */
const props = withDefaults(defineProps<{ type: ContentType, label?: boolean, size?: number }>(), { size: 16 })
const meta = computed(() => channel(props.type))
</script>

<template>
  <span class="inline-flex items-center gap-1.5 whitespace-nowrap" :title="label ? undefined : meta.label">
    <UIcon
      :name="meta.icon"
      :class="meta.group === 'other' && 'text-stone-500'"
      :style="{ width: `${size}px`, height: `${size}px` }"
      class="shrink-0"
    />
    <span v-if="label">{{ meta.label }}</span>
    <span v-else class="sr-only">{{ meta.label }}</span>
  </span>
</template>
