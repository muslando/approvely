<script setup lang="ts">
/** Highlight tile: icon + label, one big number, one line of context. */
defineProps<{ label: string, value: number, icon: string, hint?: string, to?: string, accent?: boolean, danger?: boolean }>()
</script>

<template>
  <NuxtLink :to="to" class="surface press group flex flex-col p-5 transition-shadow duration-150 hover:shadow-[0_0_0_1px_rgb(12_10_9/0.1),0_2px_6px_rgb(12_10_9/0.05)]">
    <div class="flex items-center gap-2 text-[13px] font-medium text-stone-600">
      <UIcon :name="icon" class="size-[18px]" :class="value && accent ? 'text-brand-500' : value && danger ? 'text-red-500' : 'text-stone-500'" />
      {{ label }}
      <UIcon name="i-hugeicons-arrow-up-right-01" class="ml-auto size-4 text-stone-300 transition-colors group-hover:text-ink" />
    </div>
    <div class="mt-4 flex items-end justify-between gap-2">
      <span
        class="text-[40px] leading-none font-semibold tracking-[-0.04em] tabular-nums"
        :class="value && danger ? 'text-red-600' : 'text-ink'"
      >{{ String(value).padStart(2, '0') }}</span>
      <slot name="visual" />
    </div>
    <p class="mt-3 truncate text-xs text-stone-500">{{ hint }}</p>
  </NuxtLink>
</template>
