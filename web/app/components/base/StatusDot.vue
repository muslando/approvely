<script setup lang="ts">
import type { Status } from '~/types/api'
import { STATUS_META } from '~/utils/statusMeta'

/** Status = coloured dot (+ optional label). */
const props = defineProps<{ status: Status, label?: boolean | string }>()
const meta = computed(() => STATUS_META[props.status])
</script>

<template>
  <span class="inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-stone-700">
    <span class="size-[7px] shrink-0 rounded-full" :style="{ background: meta.hex }" aria-hidden="true" />
    <template v-if="label">{{ typeof label === 'string' ? label : meta.label }}</template>
    <span v-else class="sr-only">{{ meta.label }}</span>
  </span>
</template>
