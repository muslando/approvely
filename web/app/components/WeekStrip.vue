<script setup lang="ts">
import type { Content } from '~/types/api'

/** One week of due dates; pick a day to see what is due. */
const props = defineProps<{ items: Content[] }>()
const { dot } = useStatus()

const ymd = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const today = ymd(new Date())

const offset = ref(0)
const selected = ref(today)

const days = computed(() => {
  const start = new Date()
  start.setHours(12, 0, 0, 0)
  start.setDate(start.getDate() - ((start.getDay() + 6) % 7) + offset.value * 7)
  return Array.from({ length: 7 }, (_, i) => {
    const d = new Date(start)
    d.setDate(start.getDate() + i)
    const key = ymd(d)
    return {
      key,
      weekday: d.toLocaleDateString('tr-TR', { weekday: 'short' }),
      day: d.getDate(),
      items: props.items.filter(c => c.due_date.slice(0, 10) === key),
    }
  })
})

const rangeLabel = computed(() => {
  const a = new Date(`${days.value[0]!.key}T12:00:00`)
  const b = new Date(`${days.value[6]!.key}T12:00:00`)
  const f = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'short' })
  return `${f.format(a)} – ${f.format(b)}`
})

// Start on today, or the next day this week that has something due.
onMounted(() => {
  const next = days.value.find(d => d.key >= today && d.items.length)
  if (next && !days.value.find(d => d.key === today)?.items.length) selected.value = next.key
})

const selectedItems = computed(() => props.items.filter(c => c.due_date.slice(0, 10) === selected.value))

function shift(n: number) {
  offset.value += n
  selected.value = offset.value === 0 ? today : days.value[0]!.key
}
</script>

<template>
  <div>
    <div class="mb-3 flex items-center justify-between">
      <span class="text-[13px] font-medium text-ink">{{ rangeLabel }}</span>
      <div class="flex gap-1">
        <UFieldGroup size="xs">
          <UButton icon="i-hugeicons-arrow-left-01" variant="outline" aria-label="Önceki hafta" @click="shift(-1)" />
          <UButton variant="outline" :disabled="!offset" @click="shift(-offset)">Bugün</UButton>
          <UButton icon="i-hugeicons-arrow-right-01" variant="outline" aria-label="Sonraki hafta" @click="shift(1)" />
        </UFieldGroup>
      </div>
    </div>

    <div class="grid grid-cols-7 gap-1">
      <button
        v-for="d in days"
        :key="d.key"
        type="button"
        class="press flex flex-col items-center gap-1 rounded-md py-2 text-center transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-ink"
        :class="selected === d.key ? 'bg-ink text-white' : d.key === today ? 'bg-white text-ink ring-1 ring-stone-300 ring-inset' : 'text-stone-600 hover:bg-stone-100'"
        :aria-pressed="selected === d.key"
        @click="selected = d.key"
      >
        <span class="text-[11px] capitalize opacity-80">{{ d.weekday }}</span>
        <span class="text-[15px] font-semibold tabular-nums">{{ d.day }}</span>
        <span class="flex h-1.5 gap-0.5">
          <span
            v-for="c in d.items.slice(0, 4)"
            :key="c.id"
            class="size-1.5 rounded-full"
            :class="selected === d.key ? 'bg-white/80' : (c.is_overdue ? 'bg-red-500' : dot(c.status))"
          />
        </span>
      </button>
    </div>

    <ul class="mt-3 space-y-1">
      <li v-for="c in selectedItems" :key="c.id">
        <NuxtLink :to="`/contents/${c.id}`" class="flex items-center gap-2.5 rounded-md px-2 py-2 transition-colors hover:bg-stone-50">
          <span class="h-8 w-1 shrink-0 rounded-full" :class="c.is_overdue ? 'bg-red-500' : dot(c.status)" />
          <div class="min-w-0 flex-1">
            <div class="truncate text-sm font-medium text-stone-900">{{ c.title }}</div>
            <div class="truncate text-xs text-stone-500">{{ c.customer?.name }} · {{ c.status_label }}</div>
          </div>
          <UIcon :name="typeIcon(c.type)" class="size-4 shrink-0 text-stone-400" />
        </NuxtLink>
      </li>
      <li v-if="!selectedItems.length" class="rounded-md border border-dashed border-stone-300/70 px-3 py-5 text-center text-xs text-stone-400">
        Bu gün teslimi olan içerik yok.
      </li>
    </ul>
  </div>
</template>
