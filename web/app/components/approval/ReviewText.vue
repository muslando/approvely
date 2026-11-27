<script setup lang="ts">
import type { AnchoredNote } from '~/utils/revisionNote'

/**
 * Body text a reviewer can annotate: select a passage → "Not ekle".
 * Annotated passages are highlighted and numbered in reading order.
 */
const props = defineProps<{ text: string, annotatable?: boolean }>()
const notes = defineModel<AnchoredNote[]>('notes', { default: () => [] })
const emit = defineEmits<{ added: [id: number] }>()

const root = ref<HTMLElement>()
const pending = ref<{ quote: string, x: number, y: number, below?: boolean } | null>(null)

// Plain / highlighted segments (first occurrence of each quote; overlaps keep the first).
const segments = computed(() => {
  const marks = notes.value
    .map((n, idx) => ({ n, idx, at: props.text.indexOf(n.quote) }))
    .filter(m => m.at >= 0)
    .sort((a, b) => a.at - b.at)
  const out: { text: string, mark?: number }[] = []
  let pos = 0
  for (const m of marks) {
    if (m.at < pos) continue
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
  // Touch: the OS callout sits above the selection, so the button goes below it.
  pending.value = touch
    ? { quote, x: Math.min(Math.max(r.left - box.left + r.width / 2, 70), box.width - 70), y: r.bottom - box.top, below: true }
    : { quote, x: r.left - box.left + r.width / 2, y: r.top - box.top }
}

// Long-press selection on phones fires no mouseup/keyup; follow selectionchange there (debounced).
let touch = false
let timer: ReturnType<typeof setTimeout> | undefined
const onSelectionChange = () => { clearTimeout(timer); timer = setTimeout(onSelect, 250) }
onMounted(() => {
  touch = window.matchMedia('(pointer: coarse)').matches
  if (touch) document.addEventListener('selectionchange', onSelectionChange)
})
onBeforeUnmount(() => { clearTimeout(timer); document.removeEventListener('selectionchange', onSelectionChange) })

function addNote() {
  if (!pending.value) return
  const id = Date.now()
  notes.value = [...notes.value, { id, quote: pending.value.quote, note: '' }]
  pending.value = null
  window.getSelection()?.removeAllRanges()
  emit('added', id)
}
</script>

<template>
  <div ref="root" class="relative" @mouseup="onSelect" @keyup="onSelect" @keydown.esc="pending = null">
    <p class="text-[15.5px] leading-[1.75] whitespace-pre-line text-pretty text-[#33312c] selection:bg-flame-200/70">
      <template v-for="(s, i) in segments" :key="i">
        <mark v-if="s.mark" class="rounded-[3px] bg-flame-100 px-0.5 text-inherit shadow-[inset_0_-2px_0_var(--color-flame-300)]">{{ s.text }}<sup class="ml-0.5 text-[10px] font-semibold text-flame-500">{{ s.mark }}</sup></mark>
        <template v-else>{{ s.text }}</template>
      </template>
    </p>

    <button
      v-if="pending"
      type="button"
      class="absolute z-20 inline-flex h-8 -translate-x-1/2 items-center gap-1.5 rounded-[9px] bg-ink px-2.5 text-xs font-medium whitespace-nowrap text-white shadow-[0_6px_16px_-6px_rgb(0_0_0/0.4)] max-lg:h-11 max-lg:rounded-[12px] max-lg:px-4 max-lg:text-[15px]"
      :class="pending.below ? 'translate-y-3' : '-translate-y-[calc(100%+8px)]'"
      :style="{ left: `${pending.x}px`, top: `${pending.y}px` }"
      @mousedown.prevent
      @click="addNote"
    >
      <UIcon name="i-hugeicons-comment-add-01" class="size-4" /> Not ekle
    </button>
  </div>
</template>
