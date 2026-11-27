<script setup lang="ts">
/** Image slot of a channel preview: placeholder, or the AI image with a regenerate button. */
defineProps<{ src: string | null, loading: boolean, ai?: boolean, disabled?: boolean, label: string, hint?: string }>()
defineEmits<{ generate: [] }>()
</script>

<template>
  <div v-if="src" class="group relative overflow-hidden bg-thead">
    <img :src="src" :alt="label" class="size-full object-cover">
    <UButton
      v-if="ai"
      size="xs"
      color="neutral"
      variant="solid"
      icon="i-hugeicons-refresh"
      :loading="loading"
      class="absolute top-2 right-2 bg-white/90 text-ink hover:bg-white"
      @click="$emit('generate')"
    >
      Yenile
    </UButton>
  </div>
  <div v-else class="relative grid place-items-center bg-[repeating-linear-gradient(135deg,#F4F4F3_0_14px,#EEEEEC_14px_15px)] text-center text-stone-600">
    <div class="px-8">
      <UIcon name="i-hugeicons-image-01" class="size-6 text-faint" />
      <b class="mt-1 block text-[13px] font-semibold text-balance">{{ label }}</b>
      <small v-if="hint && !ai" class="text-[11px] text-faint">{{ hint }}</small>
      <UButton
        v-if="ai"
        size="xs"
        color="neutral"
        variant="outline"
        icon="i-hugeicons-ai-magic"
        :loading="loading"
        :disabled="disabled"
        class="mt-2.5 bg-white"
        @click="$emit('generate')"
      >
        Görsel oluştur
      </UButton>
    </div>
  </div>
</template>
