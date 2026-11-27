<script setup lang="ts">
/**
 * AI output is only a suggestion: shown as a diff against the current text.
 * Nothing changes until "Uygula" (save) or "Düzenleyerek uygula" (into the editor).
 */
const props = defineProps<{ current: string, body: string, label?: string, busy?: boolean }>()
const emit = defineEmits<{ apply: [], edit: [], discard: [] }>()
const parts = computed(() => (props.current.trim() ? wordDiff(props.current, props.body) : [{ type: 'add' as const, text: props.body }]))
</script>

<template>
  <section class="rounded-[14px] border border-dashed border-[#f7b48f] bg-[#fffaf7] px-[18px] py-4">
    <header class="flex items-center justify-between gap-3">
      <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
        <UIcon name="i-hugeicons-ai-magic" class="size-4 text-flame-500" /> AI önerisi
      </span>
      <span class="text-xs text-muted">{{ label ?? 'kaydedilmedi' }}</span>
    </header>
    <p class="mt-3 max-h-80 overflow-y-auto [scrollbar-gutter:stable] text-[14.5px] leading-[1.75] whitespace-pre-line text-pretty text-[#33312c]">
      <template v-for="(p, i) in parts" :key="i">
        <ins v-if="p.type === 'add'" class="rounded-[3px] bg-flame-100 px-0.5 no-underline">{{ p.text }}</ins>
        <del v-else-if="p.type === 'del'" class="text-faint">{{ p.text }}</del>
        <template v-else>{{ p.text }}</template>
      </template>
    </p>
    <div class="mt-4 flex flex-wrap gap-2">
      <UButton :loading="busy" @click="emit('apply')">Uygula</UButton>
      <UButton variant="outline" :disabled="busy" @click="emit('edit')">Düzenleyerek uygula</UButton>
      <UButton variant="ghost" :disabled="busy" @click="emit('discard')">Vazgeç</UButton>
    </div>
  </section>
</template>
