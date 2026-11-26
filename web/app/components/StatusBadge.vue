<script setup lang="ts">
import type { Status } from '~/types/api'

/** Status as a quiet chip: coloured dot + label. Overdue adds a red chip. */
const props = defineProps<{ status: Status, overdue?: boolean }>()
const { label, dot, pill } = useStatus()
</script>

<template>
  <span class="inline-flex items-center gap-1.5">
    <Transition
      mode="out-in"
      enter-active-class="transition-[opacity,filter] duration-200 ease-out"
      leave-active-class="transition-[opacity,filter] duration-150 ease-out"
      enter-from-class="opacity-0 blur-[2px]"
      leave-to-class="opacity-0 blur-[2px]"
    >
      <span :key="props.status" class="chip" :class="pill(props.status)">
        <span class="size-1.5 rounded-full" :class="dot(props.status)" />
        {{ label(props.status) }}
      </span>
    </Transition>
    <span v-if="props.overdue" class="chip text-red-600 shadow-[inset_0_0_0_1px_var(--color-red-200)]">
      <UIcon name="i-hugeicons-alarm-clock" class="size-3.5" /> Gecikti
    </span>
  </span>
</template>
