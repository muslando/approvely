<script setup lang="ts">
/** Dashboard card. Header: icon + title (+ meta) left, one quiet action right. */
defineProps<{ title: string, icon?: string, description?: string, linkLabel?: string, to?: string, flush?: boolean }>()
</script>

<template>
  <section class="surface flex flex-col overflow-hidden">
    <header class="flex min-h-14 items-center gap-2.5 px-5 py-3">
      <UIcon v-if="icon" :name="icon" class="size-5 shrink-0 text-stone-500" />
      <div class="min-w-0">
        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink">{{ title }}</h2>
        <p v-if="description" class="truncate text-xs text-stone-500">{{ description }}</p>
      </div>
      <div class="ml-auto flex items-center gap-2">
        <slot name="actions" />
        <UButton v-if="to" :to="to" variant="outline" size="xs" trailing-icon="i-hugeicons-arrow-right-01">{{ linkLabel ?? 'Tümü' }}</UButton>
      </div>
    </header>
    <div class="flex-1" :class="flush ? 'border-t border-stone-100' : 'px-5 pb-5'">
      <slot />
    </div>
  </section>
</template>
