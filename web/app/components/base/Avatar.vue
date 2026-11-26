<script setup lang="ts">
import type { Status } from '~/types/api'
import { STATUS_META } from '~/utils/statusMeta'

/** Initials avatar: AM grey, client light-orange; optional status dot bottom-right. */
const props = withDefaults(defineProps<{ name?: string | null, tone?: 'am' | 'client', status?: Status, size?: number }>(), { tone: 'am', size: 28 })
const text = computed(() => initials(props.name))
</script>

<template>
  <span class="relative inline-grid shrink-0" :style="{ width: `${size}px`, height: `${size}px` }">
    <span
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
