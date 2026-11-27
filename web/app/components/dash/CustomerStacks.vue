<script setup lang="ts">
import type { NamedRef, StatusCounts } from '~/types/api'

/** One thin stacked bar per customer, segments in status colours, plus a legend. */
const props = defineProps<{ rows: { customer: NamedRef, counts: StatusCounts }[] }>()
const total = (c: StatusCounts) => STATUS_ORDER.reduce((n, s) => n + (c[s] ?? 0), 0)
const sorted = computed(() => [...props.rows].sort((a, b) => total(b.counts) - total(a.counts)))
</script>

<template>
  <div>
    <ul class="space-y-5">
      <li v-for="r in sorted" :key="r.customer.id">
        <NuxtLink :to="`/contents?customer_id=${r.customer.id}`" class="group block max-lg:py-1.5">
          <div class="flex items-center justify-between text-[13px]">
            <span class="truncate text-ink group-hover:underline">{{ r.customer.name }}</span>
            <span class="text-muted">{{ total(r.counts) }}</span>
          </div>
          <div class="mt-2 flex h-2 gap-0.5 overflow-hidden rounded" role="img" :aria-label="STATUS_ORDER.map(s => `${STATUS_META[s].label} ${r.counts[s] ?? 0}`).join(', ')">
            <i v-for="s in STATUS_ORDER.filter(s => r.counts[s])" :key="s" :style="{ flex: r.counts[s], background: STATUS_META[s].hex }" />
          </div>
        </NuxtLink>
      </li>
    </ul>
    <div class="mt-5 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-muted">
      <span v-for="s in STATUS_ORDER" :key="s" class="inline-flex items-center gap-1"><i class="size-2 rounded-[2px]" :style="{ background: STATUS_META[s].hex }" />{{ STATUS_META[s].label }}</span>
    </div>
  </div>
</template>
