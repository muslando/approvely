<script setup lang="ts">
/** Small bordered chip for meta (customer, channel, version, due). */
withDefaults(defineProps<{ tone?: 'default' | 'danger' }>(), { tone: 'default' })
</script>

<template>
  <span
    class="inline-flex h-7 items-center gap-1.5 rounded-lg px-2.5 text-[12.5px] whitespace-nowrap ring-1 ring-inset"
    :class="tone === 'danger' ? 'bg-late-bg text-late ring-[#f5d0cb]' : 'text-stone-700 ring-line'"
  ><slot /></span>
</template>
