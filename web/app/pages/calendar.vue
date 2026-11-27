<script setup lang="ts">
import type { Content, Paginated, User } from '~/types/api'

/**
 * Due-date calendar (kalan-ekranlar-v1 §3). Month grid or a single week row;
 * state in the URL: ?m=2026-11 (month) or ?view=week&w=2026-11-23 (week, Monday).
 */
useHead({ title: 'Takvim · Approvely' })
const route = useRoute()
const router = useRouter()
const { request } = useApi()

const weekdays = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']
const today = istanbulDate(new Date())
const mobile = useIsMobile()
const user = useSanctumUser<User>()
const isAm = computed(() => user.value?.role === 'account_manager')
// Mobile always shows the month grid + day agenda; a week link opened on a phone falls back to it.
const view = computed<'month' | 'week'>(() => (route.query.view === 'week' && !mobile.value ? 'week' : 'month'))
const month = computed(() => (/^\d{4}-\d{2}$/.test(String(route.query.m)) ? String(route.query.m) : today.slice(0, 7)))
const weekStart = computed(() => weekOf(/^\d{4}-\d{2}-\d{2}$/.test(String(route.query.w)) ? String(route.query.w) : today)[0]!)

const cells = computed(() => {
  if (view.value === 'week') return weekOf(weekStart.value).map(date => ({ date, inMonth: true, isToday: date === today }))
  const [y, m] = month.value.split('-').map(Number) as [number, number]
  return monthGrid(y, m - 1, today)
})
const range = computed(() => ({ from: cells.value[0]!.date, to: cells.value.at(-1)!.date }))

const { data, status } = await useAsyncData(
  'calendar',
  () => request<Paginated<Content>>('/api/contents', { query: { due_from: range.value.from, due_to: range.value.to, per_page: 100 } }),
  { watch: [range] },
)
const dimmed = useSlowPending(status)
const byDay = computed(() => {
  const map = new Map<string, Content[]>()
  for (const c of data.value?.data ?? []) map.set(c.due_date, [...(map.get(c.due_date) ?? []), c])
  return map
})

const monthFmt = new Intl.DateTimeFormat('tr-TR', { month: 'long', year: 'numeric', timeZone: 'UTC' })
const dayFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', timeZone: 'UTC' })
const title = computed(() => {
  if (view.value === 'month') return monthFmt.format(new Date(`${month.value}-01T00:00:00Z`))
  const end = addDays(weekStart.value, 6)
  return `${dayFmt.format(new Date(`${weekStart.value}T00:00:00Z`))} – ${dayFmt.format(new Date(`${end}T00:00:00Z`))}`
})
const LIMIT = computed(() => (view.value === 'week' ? 12 : 3))

const viewModel = computed({
  get: () => view.value,
  set: v => router.replace({ query: v === 'week' ? { view: 'week', w: weekOf(view.value === 'month' && month.value !== today.slice(0, 7) ? `${month.value}-01` : today)[0] } : { m: weekStart.value.slice(0, 7) } }),
})
function go(step: number) {
  router.replace({ query: view.value === 'week' ? { view: 'week', w: addDays(weekStart.value, 7 * step) } : { m: shiftMonth(month.value, step) } })
}
function goToday() {
  router.replace({ query: view.value === 'week' ? { view: 'week' } : {} })
}
const picked = ref<string | null>(null)
watch(month, () => { picked.value = null })
const agenda = computed({ get: () => agendaDay(picked.value, today, month.value), set: (d: string) => { picked.value = d } })
defineShortcuts({ arrowleft: () => go(-1), arrowright: () => go(1) })
</script>

<template>
  <UDashboardPanel id="calendar">
    <template #body>
      <BasePageHeader title="Takvim">
        <template #subtitle><span class="font-medium text-ink first-letter:uppercase">{{ title }}</span> · teslim tarihine göre</template>
        <template #actions>
          <BaseSegmented v-model="viewModel" label="Görünüm" :options="[{ value: 'week', label: 'Hafta' }, { value: 'month', label: 'Ay' }]" class="max-lg:hidden" />
          <UFieldGroup class="max-lg:flex">
            <UButton variant="outline" icon="i-hugeicons-arrow-left-01" aria-label="Önceki" class="max-lg:px-4" @click="go(-1)" />
            <UButton variant="outline" class="max-lg:flex-1" @click="goToday(); picked = null">Bugün</UButton>
            <UButton variant="outline" icon="i-hugeicons-arrow-right-01" aria-label="Sonraki" class="max-lg:px-4" @click="go(1)" />
          </UFieldGroup>
        </template>
      </BasePageHeader>

      <DashMobileCalendar v-model:selected="agenda" :cells="cells" :by-day="byDay" :show-customer="isAm" class="lg:hidden" :class="['transition-opacity duration-200', dimmed && 'opacity-60']" />

      <div class="overflow-x-auto max-lg:hidden" :class="['transition-opacity duration-200', dimmed && 'opacity-60']">
        <div class="grid min-w-[760px] grid-cols-7 overflow-hidden rounded-[14px] border border-line">
          <div
            v-for="(day, index) in weekdays"
            :key="day"
            class="border-b border-line-2 bg-thead px-3 py-[9px] text-xs font-medium text-muted"
            :class="index < weekdays.length - 1 && 'border-r'"
          >{{ day }}</div>
          <div
            v-for="(c, i) in cells"
            :key="c.date"
            class="min-w-0 border-line-2 p-2 text-xs"
            :class="[(i + 1) % 7 && 'border-r', i < cells.length - 7 && 'border-b', view === 'week' ? 'min-h-[360px]' : 'min-h-[112px]']"
          >
            <span
              class="inline-grid size-[22px] place-items-center rounded-full font-medium"
              :class="c.isToday ? 'bg-flame-500 text-white' : c.inMonth ? 'text-muted' : 'text-st-draft'"
            >{{ Number(c.date.slice(8)) }}</span>
            <ul class="mt-1 space-y-[5px]">
              <li v-for="item in (byDay.get(c.date) ?? []).slice(0, LIMIT)" :key="item.id">
                <NuxtLink
                  :to="`/contents/${item.id}`"
                  class="flex items-center gap-1.5 rounded-[7px] bg-thead px-[7px] py-1 text-ink hover:ring-1 hover:ring-line"
                  :title="`${item.title} · ${item.customer?.name ?? ''} · ${STATUS_META[item.status].label}`"
                >
                  <span class="size-[7px] shrink-0 rounded-full" :style="{ background: STATUS_META[item.status].hex }" />
                  <span class="truncate">{{ item.title }}</span>
                  <span v-if="item.is_overdue" class="ml-auto shrink-0 rounded bg-late-bg px-1 text-[11px] font-medium text-late">Gecikti</span>
                </NuxtLink>
              </li>
              <li v-if="(byDay.get(c.date)?.length ?? 0) > LIMIT">
                <UPopover :content="{ align: 'start' }">
                  <button type="button" class="px-[7px] py-0.5 text-xs font-medium text-muted hover:text-ink">+{{ byDay.get(c.date)!.length - LIMIT }} daha</button>
                  <template #content>
                    <div class="w-64 p-2">
                      <p class="px-1.5 pb-1.5 text-xs font-medium text-muted">{{ formatDate(c.date) }}</p>
                      <NuxtLink
                        v-for="item in byDay.get(c.date)"
                        :key="item.id"
                        :to="`/contents/${item.id}`"
                        class="flex items-center gap-1.5 rounded-md px-1.5 py-1.5 text-[13px] text-ink hover:bg-thead"
                      >
                        <span class="size-[7px] shrink-0 rounded-full" :style="{ background: STATUS_META[item.status].hex }" />
                        <span class="truncate">{{ item.title }}</span>
                        <span v-if="item.is_overdue" class="ml-auto shrink-0 rounded bg-late-bg px-1 text-[11px] font-medium text-late">Gecikti</span>
                      </NuxtLink>
                    </div>
                  </template>
                </UPopover>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
