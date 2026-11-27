<script setup lang="ts">
import { backendUrl } from '~/utils/backend'

/**
 * Square image thumbnail for list rows. Without an image it keeps the slot as a quiet placeholder,
 * so titles stay aligned down the table. Decorative: the row's title already names the content.
 * `src` is the API path (image_url); it is loaded through the /backend proxy.
 */
withDefaults(defineProps<{ src?: string | null, size?: number }>(), { size: 32 })
</script>

<template>
  <span
    class="grid shrink-0 place-items-center overflow-hidden rounded-[6px] bg-thead outline-1 -outline-offset-1 outline-black/5"
    :style="{ width: `${size}px`, height: `${size}px` }"
    aria-hidden="true"
  >
    <img v-if="src" :src="backendUrl(src)!" alt="" loading="lazy" decoding="async" class="size-full object-cover">
    <UIcon v-else name="i-hugeicons-image-01" class="size-3.5 text-faint" />
  </span>
</template>
