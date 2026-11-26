<script setup lang="ts" generic="T extends string">
/**
 * Segmented control: grey track, white thumb that slides to the active item.
 * Thumb moves with transform (GPU), 200ms strong ease-out; no motion if reduced.
 */
const props = defineProps<{ items: { label: string, value: T, icon?: string, count?: number }[], label?: string }>()
const model = defineModel<T>({ required: true })

const track = ref<HTMLElement>()
const thumb = reactive({ x: 0, w: 0, ready: false })

function measure() {
  const el = track.value?.querySelector<HTMLElement>(`[data-value="${CSS.escape(String(model.value))}"]`)
  if (!el) return
  thumb.x = el.offsetLeft
  thumb.w = el.offsetWidth
  requestAnimationFrame(() => { thumb.ready = true })
}

onMounted(() => {
  measure()
  // fonts can change widths after first paint
  document.fonts?.ready.then(measure)
})
watch([model, () => props.items.map(i => `${i.label}${i.count ?? ''}`).join()], () => nextTick(measure))

function onKey(e: KeyboardEvent) {
  const i = props.items.findIndex(x => x.value === model.value)
  if (e.key === 'ArrowRight') model.value = props.items[(i + 1) % props.items.length]!.value
  else if (e.key === 'ArrowLeft') model.value = props.items[(i - 1 + props.items.length) % props.items.length]!.value
  else return
  e.preventDefault()
  nextTick(() => track.value?.querySelector<HTMLElement>('[aria-selected="true"]')?.focus())
}
</script>

<template>
  <div
    ref="track"
    role="tablist"
    :aria-label="label"
    class="relative inline-flex h-8 shrink-0 items-center rounded-[7px] bg-stone-100 p-[3px] ring-1 ring-stone-200/60 ring-inset"
    @keydown="onKey"
  >
    <span
      class="absolute top-[3px] bottom-[3px] left-0 rounded-[5px] bg-white shadow-[0_1px_2px_rgb(12_10_9/0.08),0_0_0_1px_rgb(12_10_9/0.06)]"
      :class="thumb.ready ? 'transition-[transform,width] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:transition-none' : ''"
      :style="{ transform: `translateX(${thumb.x}px)`, width: `${thumb.w}px` }"
      aria-hidden="true"
    />
    <button
      v-for="item in items"
      :key="item.value"
      :data-value="item.value"
      type="button"
      role="tab"
      :aria-selected="model === item.value"
      :tabindex="model === item.value ? 0 : -1"
      class="relative z-10 inline-flex h-full items-center gap-1.5 rounded-[5px] px-2.5 text-[13px] font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ink"
      :class="model === item.value ? 'text-ink' : 'text-stone-500 hover:text-stone-800'"
      @click="model = item.value"
    >
      <UIcon v-if="item.icon" :name="item.icon" class="size-4" />
      {{ item.label }}
      <span v-if="item.count !== undefined" class="text-xs tabular-nums text-stone-400">{{ item.count }}</span>
    </button>
  </div>
</template>
