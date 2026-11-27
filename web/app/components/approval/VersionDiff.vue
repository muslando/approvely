<script setup lang="ts">
import type { Transition } from '~/types/api'

/**
 * Word-level diff between submitted versions (snapshot taken on each "send for
 * review"), or the latest snapshot vs. the current text. Defaults to the last two.
 */
const props = defineProps<{ transitions: Transition[], currentBody: string }>()

const versions = computed(() => {
  const map = new Map<number, string>()
  for (const t of [...props.transitions].reverse()) {
    if (t.to === 'in_review' && t.body_snapshot != null) map.set(t.version, t.body_snapshot)
  }
  const list = [...map.entries()].sort((a, b) => a[0] - b[0]).map(([v, body]) => ({ value: String(v), label: `v${v}`, body }))
  if (list.length && list.at(-1)!.body !== props.currentBody) list.push({ value: 'current', label: 'Şimdiki', body: props.currentBody })
  return list
})

const from = ref('')
const to = ref('')
watchEffect(() => {
  const v = versions.value
  if (!v.some(x => x.value === to.value)) to.value = v.at(-1)?.value ?? ''
  if (!v.some(x => x.value === from.value)) from.value = v.at(-2)?.value ?? ''
})

const a = computed(() => versions.value.find(v => v.value === from.value))
const b = computed(() => versions.value.find(v => v.value === to.value))
const parts = computed(() => (a.value && b.value ? wordDiff(a.value.body, b.value.body) : []))
const stats = computed(() => diffStats(parts.value))
const items = computed(() => versions.value.map(({ label, value }) => ({ label, value })))

defineExpose({ available: computed(() => versions.value.length >= 2), stats, from: computed(() => a.value?.label), to: computed(() => b.value?.label) })
</script>

<template>
  <div v-if="versions.length >= 2">
    <div class="flex flex-wrap items-center gap-2 text-xs">
      <template v-if="versions.length > 2">
        <USelect v-model="from" :items="items" size="xs" class="w-24" aria-label="Önceki sürüm" />
        <UIcon name="i-hugeicons-arrow-right-02" class="size-3.5 text-faint" />
        <USelect v-model="to" :items="items" size="xs" class="w-24" aria-label="Sonraki sürüm" />
      </template>
      <span v-else class="text-muted">{{ items[0]?.label }} → {{ items[1]?.label }}</span>
      <span v-if="stats.added || stats.removed" class="ml-auto flex gap-2.5">
        <span class="text-[#15803d]">+{{ stats.added }} kelime</span>
        <span class="text-[#b91c1c]">−{{ stats.removed }} kelime</span>
      </span>
      <span v-else class="ml-auto text-muted">Metin değişmedi</span>
    </div>
    <p class="mt-3 text-[14px] leading-[1.75] whitespace-pre-line text-pretty text-[#33312c]">
      <template v-for="(p, i) in parts" :key="i">
        <ins v-if="p.type === 'add'" class="rounded-[3px] bg-flame-100 px-0.5 no-underline">{{ p.text }}</ins>
        <del v-else-if="p.type === 'del'" class="text-faint">{{ p.text }}</del>
        <template v-else>{{ p.text }}</template>
      </template>
    </p>
  </div>
</template>
