<script setup lang="ts">
defineProps<{ label: string, value: number, icon: string, tone?: 'default' | 'danger' | 'warning', to?: string }>()
</script>

<template>
  <NuxtLink
    :to="to"
    class="group block rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06),0_1px_2px_rgb(0_0_0/0.04)] transition-shadow duration-150 hover:shadow-[0_0_0_1px_rgb(0_0_0/0.1),0_2px_6px_rgb(0_0_0/0.06)]"
  >
    <div class="flex items-center justify-between text-sm text-zinc-500">
      <span>{{ label }}</span>
      <UIcon :name="icon" class="size-4 text-zinc-400 group-hover:text-zinc-600" />
    </div>
    <div
      class="mt-2 text-2xl font-semibold tabular-nums"
      :class="{ 'text-red-600': tone === 'danger' && value > 0, 'text-amber-600': tone === 'warning' && value > 0, 'text-zinc-900': !tone || value === 0 }"
    >
      {{ value }}
    </div>
  </NuxtLink>
</template>
