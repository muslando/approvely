<script setup lang="ts">
import type { Status } from '~/types/api'
import { STATUS_META } from '~/utils/statusMeta'

/**
 * Profile photo when `src` is set, initials otherwise (AM grey, client light-orange).
 * A photo that fails to load falls back to initials. Optional status dot bottom-right.
 */
const props = withDefaults(defineProps<{ name?: string | null, src?: string | null, tone?: 'am' | 'client', status?: Status, size?: number }>(), { tone: 'am', size: 28 })
const text = computed(() => initials(props.name))
const failed = ref(false)
watch(() => props.src, () => { failed.value = false })
const showPhoto = computed(() => !!props.src && !failed.value)
</script>

<template>
  <span class="relative inline-grid shrink-0" :style="{ width: `${size}px`, height: `${size}px` }">
    <img
      v-if="showPhoto"
      :src="src!"
      :alt="name ?? ''"
      :title="name ?? undefined"
      :width="size"
      :height="size"
      loading="lazy"
      decoding="async"
      class="size-full rounded-full bg-av-am object-cover outline outline-1 -outline-offset-1 outline-black/10"
      @error="failed = true"
    >
    <span
      v-else
      class="grid size-full place-items-center rounded-full font-semibold"
      :class="tone === 'client' ? 'bg-av-client text-flame-800' : 'bg-av-am text-ink'"
      :style="{ fontSize: `${Math.round(size * 0.38)}px` }"
      :title="name ?? undefined"
    >{{ text }}</span>
    <span
      v-if="status"
      class="absolute -right-0.5 -bottom-0.5 size-[11px] rounded-full border-2 border-white"
      :style="{ background: STATUS_META[status].hex }"
      aria-hidden="true"
    />
  </span>
</template>
