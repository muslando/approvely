<script setup lang="ts">
import type { AnchoredNote } from '~/utils/revisionNote'

/**
 * Body text a reviewer can annotate: select a passage → "Not ekle".
 * Annotated passages are highlighted and numbered in reading order.
 */
const props = defineProps<{ text: string, annotatable?: boolean, large?: boolean }>()
const notes = defineModel<AnchoredNote[]>('notes', { default: () => [] })
const emit = defineEmits<{ added: [id: number] }>()

const root = ref<HTMLElement>()
const pending = ref<{ quote: string, x: number, y: number } | null>(null)

// Split the text into plain / highlighted segments (first occurrence of each quote).
const segments = computed(() => {
  const marks = notes.value
    .map((n, idx) => ({ n, idx, at: props.text.indexOf(n.quote) }))
    .filter(m => m.at >= 0)
    .sort((a, b) => a.at - b.at)
  const out: { text: string, mark?: number }[] = []
  let pos = 0
  for (const m of marks) {
    if (m.at < pos) continue // overlapping selection: keep the first
    if (m.at > pos) out.push({ text: props.text.slice(pos, m.at) })
    out.push({ text: m.n.quote, mark: m.idx + 1 })
    pos = m.at + m.n.quote.length
  }
  if (pos < props.text.length) out.push({ text: props.text.slice(pos) })
  return out
})

function onSelect() {
  if (!props.annotatable || !root.value) return
  const sel = window.getSelection()
  const quote = sel?.toString().trim() ?? ''
  if (!sel || sel.rangeCount === 0 || quote.length < 2 || !root.value.contains(sel.anchorNode) || !props.text.includes(quote)) {
    pending.value = null
    return
  }
  const r = sel.getRangeAt(0).getBoundingClientRect()
  const box = root.value.getBoundingClientRect()
  pending.value = { quote, x: r.left - box.left + r.width / 2, y: r.top - box.top }
}

function addNote() {
  if (!pending.value) return
  const id = Date.now()
  notes.value = [...notes.value, { id, quote: pending.value.quote, note: '' }]
  pending.value = null
  window.getSelection()?.removeAllRanges()
  emit('added', id)
}

function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') pending.value = null
}
</script>

<template>
  <div ref="root" class="relative" @mouseup="onSelect" @keyup="onSelect" @keydown="onKey">
    <p
      class="whitespace-pre-line text-pretty text-stone-800 selection:bg-brand-200/70"
      :class="large ? 'text-[17px] leading-[1.75]' : 'text-[15px] leading-relaxed'"
    >
      <template v-for="(s, i) in segments" :key="i">
        <mark
          v-if="s.mark"
          class="rounded-[3px] bg-brand-100 px-0.5 text-inherit shadow-[inset_0_-2px_0_var(--color-brand-400)]"
        >{{ s.text }}<sup class="ml-0.5 text-[10px] font-semibold text-brand-700">{{ s.mark }}</sup></mark>
        <template v-else>{{ s.text }}</template>
      </template>
    </p>

    <button
      v-if="pending"
      type="button"
      class="press absolute z-20 inline-flex h-8 -translate-x-1/2 -translate-y-[calc(100%+8px)] items-center gap-1.5 rounded-md bg-ink px-3 text-[13px] font-medium whitespace-nowrap text-white shadow-lg"
      :style="{ left: `${pending.x}px`, top: `${pending.y}px` }"
      @mousedown.prevent
      @click="addNote"
    >
      <UIcon name="i-hugeicons-comment-add-01" class="size-4" /> Not ekle
    </button>
  </div>
</template>
