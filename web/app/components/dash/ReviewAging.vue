<script setup lang="ts">
import type { ReviewAging } from '~/types/api'

/**
 * How long in-review contents have been waiting on the client: one horizontal bar
 * per age bucket (warming up to red), plus a link to the longest-waiting content.
 */
const props = defineProps<{ aging: ReviewAging }>()

const ROWS = [
  { label: '0–1 gün', fill: 'bg-flame-100' },
  { label: '2–3 gün', fill: 'bg-flame-200' },
  { label: '4–6 gün', fill: 'bg-flame-400' },
  { label: '7+ gün', fill: 'bg-late' },
]
const max = computed(() => Math.max(1, ...props.aging.buckets))
</script>

<template>
  <div class="flex flex-col gap-4">
    <ul class="flex flex-1 flex-col justify-evenly gap-3" role="img" :aria-label="ROWS.map((r, i) => `${r.label}: ${aging.buckets[i]}`).join(', ')">
      <li v-for="(r, i) in ROWS" :key="r.label" class="flex items-center gap-3 text-[13px]">
        <span class="w-16 shrink-0 text-muted">{{ r.label }}</span>
        <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-side">
          <span v-if="aging.buckets[i]" class="block h-full rounded-full" :class="r.fill" :style="{ width: `${(aging.buckets[i]! / max) * 100}%` }" />
        </span>
        <span class="w-6 shrink-0 text-right font-medium tabular-nums" :class="i === 3 && aging.buckets[i] ? 'text-late' : 'text-ink'">{{ aging.buckets[i] }}</span>
      </li>
    </ul>

    <NuxtLink v-if="aging.oldest" :to="`/contents/${aging.oldest.id}`" class="group mt-auto flex items-center gap-3 border-t border-line-2 pt-3">
      <div class="min-w-0 flex-1">
        <p class="text-xs text-muted">En uzun bekleyen</p>
        <p class="truncate text-[13px] font-medium text-ink group-hover:underline">{{ aging.oldest.title }}<span v-if="aging.oldest.customer" class="font-normal text-muted"> · {{ aging.oldest.customer }}</span></p>
      </div>
      <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium tabular-nums" :class="aging.oldest.days >= 7 ? 'bg-late-bg text-late' : 'bg-side text-stone-700'">{{ aging.oldest.days }} gün</span>
    </NuxtLink>
  </div>
</template>
