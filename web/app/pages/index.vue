<script setup lang="ts">
import type { AmDashboard, Period, Transition, User } from '~/types/api'

/**
 * AM overview (ozet-v1, without deltas, sparklines or capacity lines).
 * Period changes only the period metrics (avg approval time, first-round rate);
 * scope + customer filter apply to every card.
 */
useHead({ title: 'Özet · Approvely' })
const user = useSanctumUser<User>()
// Clients land on their approval desk; the overview is the AM's home.
if (user.value?.role === 'client') await navigateTo('/review', { replace: true })

const { request } = useApi()
const nav = useNavCounts()

const period = ref<Period>('week')
const scope = ref<'mine' | 'all'>('all')
const customerId = ref<number | null>(null)

// Both load in parallel during SSR, so the page arrives complete.
const [{ data, status }, { data: activity }] = await Promise.all([
  useAsyncData(
    'dashboard',
    () => request<AmDashboard>('/api/dashboard', { query: { period: period.value, scope: scope.value, customer_id: customerId.value ?? undefined } }),
    { watch: [period, scope, customerId] },
  ),
  useAsyncData(
    'dashboard-activity',
    () => request<Transition[]>('/api/activity', { query: { limit: customerId.value ? 40 : 5, scope: scope.value } }),
    { watch: [scope, customerId] },
  ),
])
const dimmed = useSlowPending(status)

const d = computed(() => data.value)
const customerName = computed(() => nav.customers.value.find(c => c.id === customerId.value)?.name)
const recent = computed(() => (activity.value ?? []).filter(t => !customerName.value || t.content_customer === customerName.value).slice(0, 5))

const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const todayLabel = new Intl.DateTimeFormat('tr-TR', { timeZone: 'Europe/Istanbul', weekday: 'long', day: 'numeric', month: 'long' }).format(new Date())
const summary = computed(() => {
  const x = d.value
  if (!x) return todayLabel
  const open = x.by_customer.reduce((n, r) => n + r.counts.draft + r.counts.in_review + r.counts.revision_requested + r.counts.approved, 0)
  return `${x.by_customer.length} müşteride ${open} açık içerik · ${todayLabel}`
})

const PERIOD_LABEL: Record<Period, string> = { week: 'bu hafta', month: 'bu ay', quarter: 'bu çeyrek' }
const filterSheet = ref(false)
const filterLabel = computed(() => customerName.value ?? (scope.value === 'mine' ? 'Bana atananlar' : 'Tüm ajans'))
// Check sits on the trailing side (checkbox items) so labels never shift when the selection changes.
const pick = (label: string, checked: boolean, onSelect: () => void) => ({ type: 'checkbox' as const, label, checked, onSelect })
const filterItems = computed(() => [
  [
    pick('Bana atananlar', scope.value === 'mine' && !customerId.value, () => { scope.value = 'mine'; customerId.value = null }),
    pick('Tüm ajans', scope.value === 'all' && !customerId.value, () => { scope.value = 'all'; customerId.value = null }),
  ],
  nav.customers.value.map(c => pick(c.name, customerId.value === c.id, () => { scope.value = 'all'; customerId.value = c.id })),
])
</script>

<template>
  <UDashboardPanel id="dashboard">
    <template #body>
      <BasePageHeader :title="`${greeting(new Date())}, ${firstName}`" :subtitle="summary">
        <template #actions>
          <UButton to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
        </template>
      </BasePageHeader>

      <div class="-mt-2 flex flex-wrap items-center gap-2.5 max-lg:mt-0 max-lg:gap-3">
        <BaseSegmented v-model="period" label="Dönem" :options="[{ value: 'week', label: 'Bu hafta' }, { value: 'month', label: 'Bu ay' }, { value: 'quarter', label: 'Bu çeyrek' }]" />
        <UDropdownMenu :items="filterItems" :content="{ align: 'start' }" class="max-lg:hidden">
          <UButton variant="outline" trailing-icon="i-hugeicons-arrow-down-01" class="h-8 rounded-full px-3.5 text-[13px]">{{ filterLabel }}</UButton>
        </UDropdownMenu>
        <UButton variant="outline" trailing-icon="i-hugeicons-arrow-down-01" class="w-full justify-between rounded-full px-4 text-[15px] lg:hidden" @click="filterSheet = true">{{ filterLabel }}</UButton>
        <BaseOptionSheet v-model:open="filterSheet" title="Kimin işleri" :groups="filterItems" />
      </div>

      <div v-if="d" class="flex flex-col gap-10" :class="['transition-opacity duration-200', dimmed && 'opacity-60']">
        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
          <BaseStat label="Onay bekleyen" :value="d.kpis.in_review" />
          <BaseStat label="Revizyon istendi" :value="d.kpis.revision_requested" />
          <BaseStat label="Geciken" :value="d.kpis.overdue" :tone="d.kpis.overdue > 0 ? 'danger' : 'default'" />
          <BaseStat
            label="Ort. onay süresi"
            :value="d.avg_approval_days == null ? '—' : d.avg_approval_days.toLocaleString('tr-TR', { maximumFractionDigits: 1 })"
            :unit="d.avg_approval_days == null ? undefined : 'gün'"
            :hint="PERIOD_LABEL[d.period]"
          />
        </div>

        <section>
          <div class="grid gap-3.5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <header class="flex items-baseline gap-2.5 lg:col-start-1">
              <h2 class="text-[15px] font-semibold text-ink">Aksiyon bekleyenler</h2>
              <span class="text-[13px] text-muted">teslim tarihine göre</span>
            </header>
            <BaseCard :padded="false" class="min-w-0 lg:col-start-1">
              <BaseEmpty v-if="!d.urgent.length" icon="i-hugeicons-checkmark-circle-02" title="Aksiyon bekleyen iş yok" />
              <ul v-else class="divide-y divide-line-2">
                <li v-for="c in d.urgent.slice(0, 5)" :key="c.id">
                  <NuxtLink :to="`/contents/${c.id}`" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-4 py-3.5 hover:bg-thead/60 active:bg-thead sm:px-[18px] sm:py-3 sm:grid-cols-[minmax(0,1fr)_150px_36px_110px]">
                    <div class="min-w-0 max-sm:col-span-2">
                      <b class="block truncate text-[15px] font-medium text-ink sm:text-[13.5px]">{{ c.title }}</b>
                      <small class="mt-0.5 block truncate text-[13px] text-muted sm:mt-0 sm:text-xs">{{ c.customer?.name }}<template v-if="c.revision_note"> · Revizyon notu: “{{ c.revision_note.split('\n')[0] }}”</template></small>
                    </div>
                    <BaseStatusDot :status="c.status" label class="max-sm:mt-1.5 max-sm:text-[13px] sm:inline-flex" />
                    <span class="hidden text-xs text-muted sm:block">{{ c.version ? `v${c.version}` : '—' }}</span>
                    <span class="text-right text-[13px] whitespace-nowrap max-sm:mt-1.5 sm:text-xs" :class="c.is_overdue ? 'text-late' : 'text-stone-700'">{{ c.is_overdue ? `Gecikti · ${formatDate(c.due_date)}` : dueLabel(c.due_date, false) }}</span>
                  </NuxtLink>
                </li>
              </ul>
            </BaseCard>

            <BaseCard class="flex flex-col">
              <template #header>
                <div>
                  <h2 class="text-sm font-semibold text-ink">Onayda bekleme</h2>
                  <p class="text-xs text-muted">Müşteriye gönderildiğinden beri</p>
                </div>
                <span v-if="d.first_round_rate != null" class="rounded-full bg-side px-2.5 py-1 text-xs font-medium text-stone-700">İlk turda onay %{{ Math.round(d.first_round_rate) }} · {{ PERIOD_LABEL[d.period] }}</span>
              </template>
              <DashReviewAging v-if="d.review_aging.oldest" :aging="d.review_aging" class="flex-1" />
              <BaseEmpty v-else icon="i-hugeicons-checkmark-circle-02" title="Onayda bekleyen içerik yok" class="my-auto" />
            </BaseCard>
          </div>
        </section>

        <section>
          <header class="mb-3 flex items-baseline gap-2.5">
            <h2 class="text-[15px] font-semibold text-ink">Müşteriler ve teslimler</h2>
            <NuxtLink to="/customers" class="ml-auto inline-flex items-center text-[13px] font-medium text-ink hover:underline max-lg:-my-3 max-lg:h-11 max-lg:text-[14px]">Müşteriler →</NuxtLink>
          </header>
          <div class="grid gap-3.5 md:grid-cols-2 xl:grid-cols-3">
            <BaseCard title="Bu hafta teslim" meta="Pzt – Paz">
              <DashDueBars :days="d.due_by_day" />
            </BaseCard>
            <BaseCard title="Müşteri bazında" :meta="scope === 'mine' && !customerId ? 'sana atanan içerikler' : 'durum dağılımı'" class="flex flex-col">
              <DashCustomerStacks v-if="d.by_customer.length" :rows="d.by_customer" />
              <BaseEmpty v-else compact icon="i-hugeicons-building-03" title="Henüz içerik yok" class="my-auto" />
            </BaseCard>
            <BaseCard title="Son hareketler" class="flex flex-col md:col-span-2 xl:col-span-1">
              <ApprovalTimeline v-if="recent.length" :items="recent" show-content />
              <BaseEmpty v-else compact icon="i-hugeicons-activity-01" title="Henüz hareket yok" class="my-auto" />
            </BaseCard>
          </div>
        </section>
      </div>
    </template>
  </UDashboardPanel>
</template>
