<script setup lang="ts">
/** Big tight title + one-line summary; primary action on the same row. No breadcrumb. */
defineProps<{ title: string, subtitle?: string }>()
</script>

<template>
  <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 max-lg:gap-y-4">
    <div class="min-w-0">
      <h1 class="text-[30px] leading-tight font-bold tracking-[-0.03em] text-balance text-ink sm:text-[36px]">{{ title }}</h1>
      <p v-if="subtitle || $slots.subtitle" class="mt-1.5 text-[15px] text-pretty text-muted">
        <slot name="subtitle">{{ subtitle }}</slot>
      </p>
    </div>
    <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2 max-lg:w-full max-lg:*:flex-1">
      <slot name="actions" />
    </div>
  </header>
</template>
