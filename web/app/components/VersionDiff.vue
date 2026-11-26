<script setup lang="ts">
import type { Transition } from '~/types/api'

/**
 * Compare any two submitted versions (snapshots taken on each "send for review")
 * or the latest one against the current draft. Word-level, inline.
 */
const props = defineProps<{ transitions: Transition[], currentBody: string, currentVersion: number }>()

const versions = computed(() => {
  const map = new Map<number, { label: string, body: string, at?: string }>()
  for (const t of [...props.transitions].reverse()) {
    if (t.to === 'in_review' && t.body_snapshot != null) map.set(t.version, { label: `v${t.version}`, body: t.body_snapshot, at: t.created_at })
  }
  const list = [...map.entries()].sort((a, b) => a[0] - b[0]).map(([v, x]) => ({ value: String(v), ...x }))
  const last = list.at(-1)
  if (!last || last.body !== props.currentBody) list.push({ value: 'current', label: 'Şimdiki', body: props.currentBody, at: undefined })
  return list
})

const from = ref<string>('')
const to = ref<string>('')
watchEffect(() => {
  const v = versions.value
  if (!v.find(x => x.value === to.value)) to.value = v.at(-1)?.value ?? ''
  if (!v.find(x => x.value === from.value)) from.value = v.at(-2)?.value ?? v[0]?.value ?? ''
})

const a = computed(() => versions.value.find(v => v.value === from.value))
const b = computed(() => versions.value.find(v => v.value === to.value))
const parts = computed(() => (a.value && b.value ? wordDiff(a.value.body, b.value.body) : []))
const stats = computed(() => diffStats(parts.value))
const items = computed(() => versions.value.map(v => ({ label: v.label, value: v.value })))
</script>

<template>
  <div>
    <EmptyState
      v-if="versions.length < 2"
      icon="i-hugeicons-git-compare"
      title="Karşılaştırılacak sürüm yok"
      description="İçerik onaya ikinci kez gönderildiğinde sürümler burada yan yana karşılaştırılır."
    />
    <template v-else>
      <div class="flex flex-wrap items-center gap-2 border-b border-stone-100 px-5 py-3">
        <USelect v-model="from" :items="items" class="w-32" aria-label="Önceki sürüm" />
        <UIcon name="i-hugeicons-arrow-right-02" class="size-4 text-stone-400" />
        <USelect v-model="to" :items="items" class="w-32" aria-label="Sonraki sürüm" />
        <div class="ml-auto flex items-center gap-3 text-xs tabular-nums">
          <span class="text-emerald-700">+{{ stats.added }} kelime</span>
          <span class="text-rose-700">−{{ stats.removed }} kelime</span>
        </div>
      </div>
      <p class="px-5 py-5 text-[15px] leading-relaxed whitespace-pre-line text-pretty text-stone-800">
        <template v-for="(p, i) in parts" :key="i">
          <ins v-if="p.type === 'add'" class="rounded-[3px] bg-emerald-100/80 px-0.5 text-emerald-900 no-underline">{{ p.text }}</ins>
          <del v-else-if="p.type === 'del'" class="rounded-[3px] bg-rose-100/70 px-0.5 text-rose-800/80 decoration-rose-400">{{ p.text }}</del>
          <template v-else>{{ p.text }}</template>
        </template>
      </p>
    </template>
  </div>
</template>
