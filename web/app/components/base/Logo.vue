<script setup lang="ts">
/** Brand mark: speech bubble (content) + check (approval). Same drawing as public/favicon.svg. */
withDefaults(defineProps<{ size?: number }>(), { size: 30 })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 32 32" fill="none" aria-hidden="true" class="shrink-0">
    <path
      d="M11 3.5h10a8 8 0 0 1 8 8v4a8 8 0 0 1-8 8h-6.6l-5.6 4.6a1 1 0 0 1-1.63-.77V22.6A8 8 0 0 1 3 15.5v-4a8 8 0 0 1 8-8Z"
      fill="var(--color-ink)"
    />
    <path d="m10.6 13.6 3.7 3.7 7.1-7.2" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
</template>
