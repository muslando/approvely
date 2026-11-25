<script setup lang="ts">
import type { Status } from '~/types/api'

const props = defineProps<{ status: Status, overdue?: boolean, size?: 'sm' | 'md' }>()
const { color, label } = useStatus()
</script>

<template>
  <span class="inline-flex items-center gap-1.5">
    <UBadge :color="color(props.status)" variant="subtle" :size="props.size ?? 'sm'">
      {{ label(props.status) }}
    </UBadge>
    <UBadge v-if="props.overdue" color="error" variant="solid" :size="props.size ?? 'sm'" icon="i-lucide-clock-alert">
      Gecikti
    </UBadge>
  </span>
</template>
