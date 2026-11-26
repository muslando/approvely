<script setup lang="ts">
defineProps<{ icon?: string, title: string, description?: string }>()
</script>

<template>
  <div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="grid size-11 place-items-center rounded-md bg-white text-stone-400 shadow-[0_0_0_1px_rgb(12_10_9/0.08),0_2px_4px_rgb(12_10_9/0.04)]">
      <UIcon :name="icon ?? 'i-hugeicons-inbox'" class="size-5" />
    </span>
    <p class="mt-3 text-sm font-medium text-ink">{{ title }}</p>
    <p v-if="description" class="mt-0.5 max-w-xs text-sm text-pretty text-stone-500">{{ description }}</p>
    <div v-if="$slots.default" class="mt-4"><slot /></div>
  </div>
</template>
