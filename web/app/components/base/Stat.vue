<script setup lang="ts">
/** KPI tile. Real numbers only — no sparkline or delta badge (spec anti-goal). */
withDefaults(defineProps<{ label: string, value: string | number, unit?: string, tone?: 'default' | 'danger', hint?: string }>(), { tone: 'default' })
</script>

<template>
  <div class="rounded-[14px] bg-white px-[18px] py-4 ring-1 ring-line">
    <div class="flex items-center justify-between gap-2 text-[13px] text-muted max-lg:text-[14px]">
      <span>{{ label }}</span>
      <!-- Mobile: the period already shows in the segmented control right above the tiles. -->
      <span v-if="hint" class="text-xs whitespace-nowrap text-faint max-lg:hidden">{{ hint }}</span>
    </div>
    <div class="mt-3.5 text-[30px] leading-none font-semibold tracking-[-0.03em]" :class="tone === 'danger' ? 'text-late' : 'text-ink'">
      {{ value }}<small v-if="unit" class="ml-1 text-[13px] font-medium tracking-normal text-faint">{{ unit }}</small>
    </div>
  </div>
</template>
