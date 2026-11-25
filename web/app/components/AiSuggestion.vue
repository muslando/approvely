<script setup lang="ts">
/** AI output is only a suggestion; nothing changes until "Uygula". */
defineProps<{ title?: string | null, body: string }>()
const emit = defineEmits<{ apply: [], discard: [] }>()
</script>

<template>
  <div class="rounded-xl bg-violet-50 p-4 shadow-[0_0_0_1px_rgb(124_58_237/0.2)]">
    <div class="flex items-center gap-2 text-xs font-medium text-violet-700">
      <UIcon name="i-lucide-sparkles" class="size-4" />
      AI önerisi — kaydedilmedi
    </div>
    <div v-if="title" class="mt-2 text-sm font-semibold text-zinc-900">{{ title }}</div>
    <p class="mt-2 max-h-72 overflow-y-auto whitespace-pre-line text-sm text-zinc-800 text-pretty">{{ body }}</p>
    <div class="mt-3 flex gap-2">
      <UButton size="sm" color="neutral" icon="i-lucide-check" @click="emit('apply')">Editöre uygula</UButton>
      <UButton size="sm" color="neutral" variant="ghost" @click="emit('discard')">Vazgeç</UButton>
    </div>
  </div>
</template>
