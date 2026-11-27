<script setup lang="ts">
/** Empty state: icon circle + one sentence + one action. `compact` fits small dashboard cards. */
defineProps<{ icon: string, title: string, description?: string, compact?: boolean }>()
</script>

<template>
  <div class="flex flex-col items-center text-center" :class="compact ? 'px-4 py-6' : 'px-6 py-14'">
    <span class="grid place-items-center rounded-full bg-thead ring-1 ring-line-2" :class="compact ? 'size-9' : 'size-11'">
      <UIcon :name="icon" class="text-muted" :class="compact ? 'size-4' : 'size-5'" />
    </span>
    <p class="font-semibold text-ink" :class="compact ? 'mt-3 text-[13.5px]' : 'mt-4 text-[15px]'">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-sm text-sm text-pretty text-muted">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
  </div>
</template>
