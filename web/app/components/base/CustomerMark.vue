<script setup lang="ts">
/** Customer identity mark: wordless gradient disc, unique hue per customer id (utils/customerTone). */
withDefaults(defineProps<{ id: number, size?: number }>(), { size: 16 })
</script>

<template>
  <span
    class="inline-block shrink-0 rounded-full shadow-[inset_0_0_0_1px_rgb(0_0_0/0.06)]"
    :style="{ width: `${size}px`, height: `${size}px`, background: customerGradient(id) }"
    aria-hidden="true"
  />
</template>
