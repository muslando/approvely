<script setup lang="ts">
/**
 * Title block, identical on every page:
 *   Title                                   [secondary] [primary]
 *   description
 *   ───────────── optional toolbar slot ─────────────
 * Actions always sit right, secondary (outline) before the single solid one.
 */
defineProps<{ title: string, description?: string }>()
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
      <div class="min-w-0">
        <slot name="eyebrow" />
        <h1 class="text-[26px] leading-tight font-semibold tracking-[-0.025em] text-balance text-ink sm:text-[30px]">{{ title }}</h1>
        <p v-if="description || $slots.description" class="mt-1 text-[15px] text-stone-500">
          <slot name="description">{{ description }}</slot>
        </p>
      </div>
      <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
        <slot name="actions" />
      </div>
    </div>
    <div v-if="$slots.toolbar" class="flex flex-wrap items-center justify-between gap-2">
      <slot name="toolbar" />
    </div>
  </div>
</template>
