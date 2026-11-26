<script setup lang="ts">
/** Empty state: icon circle + one sentence + one action. */
defineProps<{ icon: string, title: string, description?: string }>()
</script>

<template>
  <div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="grid size-11 place-items-center rounded-full bg-side ring-1 ring-line-2">
      <UIcon :name="icon" class="size-5 text-muted" />
    </span>
    <p class="mt-4 text-[15px] font-semibold text-ink">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-sm text-sm text-pretty text-muted">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
  </div>
</template>
