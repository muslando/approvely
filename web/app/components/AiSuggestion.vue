<script setup lang="ts">
/** AI output is only a suggestion; nothing changes until "Metne uygula". */
defineProps<{ title?: string | null, body: string }>()
const emit = defineEmits<{ apply: [], discard: [] }>()
</script>

<template>
  <div class="surface overflow-hidden">
    <div class="flex items-center gap-2 border-b border-stone-100 bg-stone-50/70 px-5 py-2.5 text-[13px]">
      <UIcon name="i-hugeicons-ai-magic" class="size-4 text-brand-600" />
      <span class="font-medium text-ink">AI önerisi</span>
      <span class="text-stone-400">· kaydedilmedi</span>
    </div>
    <div class="px-5 py-4">
      <div v-if="title" class="text-[15px] font-semibold text-ink">{{ title }}</div>
      <p class="mt-1 max-h-72 overflow-y-auto text-[14px] leading-relaxed whitespace-pre-line text-pretty text-stone-700">{{ body }}</p>
    </div>
    <div class="flex justify-end gap-2 border-t border-stone-100 px-5 py-3">
      <UButton variant="outline" @click="emit('discard')">Vazgeç</UButton>
      <UButton icon="i-hugeicons-tick-02" @click="emit('apply')">Metne uygula</UButton>
    </div>
  </div>
</template>
