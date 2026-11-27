<script setup lang="ts">
/**
 * Small bordered chip for meta (customer, channel, version, due).
 * `avatar`: chip starts with a round mark; left inset matches the vertical inset (5px)
 * so the circle sits concentric with the pill end instead of floating inward.
 */
withDefaults(defineProps<{ tone?: 'default' | 'danger', avatar?: boolean }>(), { tone: 'default' })
</script>

<template>
  <span
    class="inline-flex h-7 items-center gap-1.5 rounded-lg pr-2.5 text-[12.5px] whitespace-nowrap ring-1 ring-inset"
    :class="[avatar ? 'pl-[5px]' : 'pl-2.5', tone === 'danger' ? 'bg-late-bg text-late ring-[#f5d0cb]' : 'text-stone-700 ring-line']"
  ><slot /></span>
</template>
