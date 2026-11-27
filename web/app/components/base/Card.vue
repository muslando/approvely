<script setup lang="ts">
/** White card: 14px radius, hairline border (spec §5). Optional header row. */
withDefaults(defineProps<{ padded?: boolean, title?: string, meta?: string }>(), { padded: true })
</script>

<template>
  <section class="rounded-[14px] bg-white ring-1 ring-line" :class="padded && 'p-4 sm:px-[18px]'">
    <header v-if="title || $slots.header" class="mb-3 flex items-center justify-between gap-3 max-lg:flex-wrap max-lg:gap-y-2.5">
      <slot name="header">
        <h2 class="text-sm font-semibold text-ink">{{ title }}</h2>
        <span v-if="meta" class="text-xs text-muted">{{ meta }}</span>
      </slot>
    </header>
    <slot />
  </section>
</template>
