<script setup lang="ts">
/** Initials on a stable pastel tone derived from the name. */
withDefaults(defineProps<{ name?: string | null, size?: 'xs' | 'sm' | 'md' | 'lg', square?: boolean }>(), { size: 'sm' })
const sizes = { xs: 'size-5 text-[9px]', sm: 'size-7 text-[11px]', md: 'size-9 text-xs', lg: 'size-11 text-sm' }
</script>

<template>
  <span
    class="inline-grid shrink-0 place-items-center font-semibold select-none"
    :class="[sizes[size], avatarTone(name), square ? 'rounded-md' : 'rounded-full']"
    :title="name ?? undefined"
  >{{ initials(name) }}</span>
</template>
