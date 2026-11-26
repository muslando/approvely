<script setup lang="ts">
import type { Content, Paginated, User } from '~/types/api'

useHead({ title: 'Takvim · Approvely' })

const user = useSanctumUser<User>()
const isAm = computed(() => user.value?.role === 'account_manager')
const { request } = useApi()
const { dot, label } = useStatus()

const mineOnly = ref(isAm.value)
const { data, status } = await useAsyncData(
  'calendar-contents',
  () => request<Paginated<Content>>('/api/contents', { query: { per_page: 100, assignee: isAm.value && mineOnly.value ? 'me' : undefined } }),
  { watch: [mineOnly] },
)

const ymd = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const todayKey = ymd(new Date())

const cursor = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1, 12))
const monthLabel = computed(() => cursor.value.toLocaleDateString('tr-TR', { month: 'long', year: 'numeric' }))
const weekdays = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz']

const byDay = computed(() => {
  const m = new Map<string, Content[]>()
  for (const c of data.value?.data ?? []) {
    const k = c.due_date.slice(0, 10)
    m.set(k, [...(m.get(k) ?? []), c])
  }
  return m
})

const cells = computed(() => {
  const first = new Date(cursor.value)
  const start = new Date(first)
  start.setDate(1 - ((first.getDay() + 6) % 7))
  return Array.from({ length: 42 }, (_, i) => {
    const d = new Date(start)
    d.setDate(start.getDate() + i)
    const key = ymd(d)
    return { key, day: d.getDate(), inMonth: d.getMonth() === first.getMonth(), items: byDay.value.get(key) ?? [] }
  })
})

const monthItems = computed(() => cells.value.filter(c => c.inMonth).flatMap(c => c.items))
const monthOverdue = computed(() => monthItems.value.filter(c => c.is_overdue).length)

function move(n: number) {
  const d = new Date(cursor.value)
  d.setMonth(d.getMonth() + n)
  cursor.value = d
}
function goToday() {
  cursor.value = new Date(new Date().getFullYear(), new Date().getMonth(), 1, 12)
}
</script>

<template>
  <UDashboardPanel id="calendar">
    <template #header>
      <TopBar :crumbs="[{ label: 'Takvim' }]" />
    </template>

    <template #body>
      <PageTitle title="Takvim">
        <template #description>
          {{ monthItems.length }} teslim<span v-if="monthOverdue" class="text-red-600"> · {{ monthOverdue }} gecikmiş</span>
        </template>
        <template #actions>
          <UButton variant="outline" icon="i-hugeicons-files-02" to="/contents">Liste</UButton>
          <UButton v-if="isAm" to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
          <UButton v-else to="/review" icon="i-hugeicons-task-done-01">Onay masası</UButton>
        </template>
        <template #toolbar>
          <div class="flex items-center gap-3">
            <UFieldGroup>
              <UButton variant="outline" icon="i-hugeicons-arrow-left-01" aria-label="Önceki ay" @click="move(-1)" />
              <UButton variant="outline" @click="goToday">Bugün</UButton>
              <UButton variant="outline" icon="i-hugeicons-arrow-right-01" aria-label="Sonraki ay" @click="move(1)" />
            </UFieldGroup>
            <h2 class="text-[15px] font-semibold text-ink first-letter:uppercase">{{ monthLabel }}</h2>
          </div>
          <Segmented
            v-if="isAm"
            :model-value="mineOnly ? 'mine' : 'all'"
            label="Kapsam"
            :items="[{ label: 'Bana atananlar', value: 'mine' }, { label: 'Tüm ajans', value: 'all' }]"
            @update:model-value="v => mineOnly = v === 'mine'"
          />
        </template>
      </PageTitle>

      <div class="surface overflow-hidden">
        <div class="grid grid-cols-7 border-b border-stone-100 bg-stone-50/60">
          <div v-for="w in weekdays" :key="w" class="px-3 py-2.5 text-xs font-medium text-stone-500">{{ w }}</div>
        </div>
        <div class="grid grid-cols-7" :class="{ 'opacity-60': status === 'pending' }">
          <div
            v-for="(c, i) in cells"
            :key="c.key"
            class="min-h-28 border-stone-100 p-1.5 sm:p-2"
            :class="[i % 7 ? 'border-l' : '', i >= 7 ? 'border-t' : '', c.inMonth ? 'bg-white' : 'bg-stone-50/70']"
          >
            <div class="mb-1 flex items-center justify-between px-1">
              <span
                class="grid size-6 place-items-center rounded-md text-xs tabular-nums"
                :class="c.key === todayKey ? 'bg-ink font-semibold text-white' : c.inMonth ? 'text-stone-700' : 'text-stone-400'"
              >{{ c.day }}</span>
              <span v-if="c.items.length > 3" class="text-[11px] text-stone-400 tabular-nums">+{{ c.items.length - 3 }}</span>
            </div>
            <div class="space-y-1">
              <UTooltip v-for="item in c.items.slice(0, 3)" :key="item.id" :text="`${item.customer?.name} · ${label(item.status)}`">
                <NuxtLink
                  :to="`/contents/${item.id}`"
                  class="flex items-center gap-1.5 truncate rounded-md px-1.5 py-1 text-[11.5px] font-medium ring-1 ring-inset transition-colors"
                  :class="item.is_overdue ? 'bg-red-50 text-red-700 ring-red-100 hover:bg-red-100' : 'bg-white text-stone-700 ring-stone-200 hover:bg-stone-50'"
                >
                  <span class="size-1.5 shrink-0 rounded-full" :class="item.is_overdue ? 'bg-red-500' : dot(item.status)" />
                  <span class="truncate">{{ item.title }}</span>
                </NuxtLink>
              </UTooltip>
            </div>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-500">
        <span v-for="s in STATUSES.filter(s => isAm || s.value !== 'draft')" :key="s.value" class="inline-flex items-center gap-1.5">
          <span class="size-2 rounded-full" :class="s.dot" /> {{ s.label }}
        </span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-red-500" /> Gecikmiş</span>
      </div>
    </template>
  </UDashboardPanel>
</template>
