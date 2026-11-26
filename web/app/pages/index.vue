<script setup lang="ts">
import type { AmDashboard, Period, Transition, User } from '~/types/api'

/**
 * AM overview (ozet-v1, without deltas, sparklines or capacity lines).
 * Period changes only the period metrics (avg approval time, funnel);
 * scope + customer filter apply to every card.
 */
useHead({ title: 'Özet · Approvely' })
const user = useSanctumUser<User>()
// Clients land on their approval desk; the overview is the AM's home.
if (user.value?.role === 'client') await navigateTo('/review', { replace: true })

const { request } = useApi()
const nav = useNavCounts()

const period = ref<Period>('week')
const scope = ref<'mine' | 'all'>('mine')
const customerId = ref<number | null>(null)

const { data, status } = await useAsyncData(
  'dashboard',
  () => request<AmDashboard>('/api/dashboard', { query: { period: period.value, scope: scope.value, customer_id: customerId.value ?? undefined } }),
  { watch: [period, scope, customerId] },
)
const { data: activity } = useAsyncData(
  'dashboard-activity',
  () => request<Transition[]>('/api/activity', { query: { limit: customerId.value ? 40 : 5, scope: scope.value } }),
  { server: false, lazy: true, watch: [scope, customerId] },
)

const d = computed(() => data.value)
const customerName = computed(() => nav.customers.value.find(c => c.id === customerId.value)?.name)
const recent = computed(() => (activity.value ?? []).filter(t => !customerName.value || t.content_customer === customerName.value).slice(0, 5))

const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const todayLabel = new Intl.DateTimeFormat('tr-TR', { timeZone: 'Europe/Istanbul', weekday: 'long', day: 'numeric', month: 'long' }).format(new Date())
const summary = computed(() => {
  const x = d.value
  if (!x) return todayLabel
  const open = x.by_customer.reduce((n, r) => n + r.counts.draft + r.counts.in_review + r.counts.revision_requested + r.counts.approved, 0)
  return `${x.by_customer.length} müşteride ${open} açık içerik · ${x.kpis.in_review}'i onay bekliyor, ${x.kpis.overdue}'si gecikti · ${todayLabel}`
})

const PERIOD_LABEL: Record<Period, string> = { week: 'bu hafta', month: 'bu ay', quarter: 'bu çeyrek' }
const filterLabel = computed(() => customerName.value ?? (scope.value === 'mine' ? 'Benim' : 'Tüm ajans'))
const filterItems = computed(() => [
  [
    { label: 'Benim', icon: scope.value === 'mine' && !customerId.value ? 'i-hugeicons-tick-02' : undefined, onSelect: () => { scope.value = 'mine'; customerId.value = null } },
    { label: 'Tüm ajans', icon: scope.value === 'all' && !customerId.value ? 'i-hugeicons-tick-02' : undefined, onSelect: () => { scope.value = 'all'; customerId.value = null } },
  ],
  nav.customers.value.map(c => ({ label: c.name, icon: customerId.value === c.id ? 'i-hugeicons-tick-02' : undefined, onSelect: () => { scope.value = 'all'; customerId.value = c.id } })),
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

      <div class="-mt-2 flex flex-wrap items-center gap-2.5">
        <BaseSegmented v-model="period" label="Dönem" :options="[{ value: 'week', label: 'Bu hafta' }, { value: 'month', label: 'Ay' }, { value: 'quarter', label: 'Çeyrek' }]" />
        <UDropdownMenu :items="filterItems" :content="{ align: 'start' }">
          <UButton variant="outline" trailing-icon="i-hugeicons-arrow-down-01">{{ filterLabel }}</UButton>
        </UDropdownMenu>
      </div>

      <div v-if="d" class="flex flex-col gap-7" :class="status === 'pending' && 'opacity-60 transition-opacity'">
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
          <header class="mb-3 flex items-baseline gap-2.5">
            <h2 class="text-[15px] font-semibold text-ink">Aksiyon bekleyenler</h2>
            <span class="text-[13px] text-muted">teslim tarihine göre</span>
            <NuxtLink to="/queue" class="ml-auto text-[13px] font-medium text-ink hover:underline">Kuyruk →</NuxtLink>
          </header>
          <div class="grid items-start gap-3.5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <BaseCard :padded="false">
              <BaseEmpty v-if="!d.urgent.length" icon="i-hugeicons-checkmark-circle-02" title="Aksiyon bekleyen iş yok" />
              <ul v-else class="divide-y divide-line-2">
                <li v-for="c in d.urgent.slice(0, 5)" :key="c.id">
                  <NuxtLink :to="`/contents/${c.id}`" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-[18px] py-3 hover:bg-thead/60 sm:grid-cols-[minmax(0,1fr)_150px_36px_110px]">
                    <div class="min-w-0">
                      <b class="block truncate text-[13.5px] font-medium text-ink">{{ c.title }}</b>
                      <small class="block truncate text-xs text-muted">{{ c.customer?.name }}<template v-if="c.revision_note"> · Revizyon notu: “{{ c.revision_note.split('\n')[0] }}”</template></small>
                    </div>
                    <BaseStatusDot :status="c.status" label class="hidden sm:inline-flex" />
                    <span class="hidden text-xs text-muted sm:block">{{ c.version ? `v${c.version}` : '—' }}</span>
                    <span class="text-right text-xs whitespace-nowrap" :class="c.is_overdue ? 'text-late' : 'text-stone-700'">{{ c.is_overdue ? `Gecikti · ${formatDate(c.due_date)}` : dueLabel(c.due_date, false) }}</span>
                  </NuxtLink>
                </li>
              </ul>
            </BaseCard>

            <BaseCard>
              <template #header>
                <div>
                  <h2 class="text-sm font-semibold text-ink">Onay hattı</h2>
                  <p class="text-xs text-muted">Taslaktan yayına · {{ PERIOD_LABEL[d.period] }}</p>
                </div>
                <span v-if="d.first_round_rate != null" class="rounded-full bg-flame-50 px-2.5 py-1 text-xs font-medium text-flame-600">İlk turda onay %{{ Math.round(d.first_round_rate) }}</span>
              </template>
              <DashFunnel v-if="d.funnel.created + d.funnel.submitted + d.funnel.approved + d.funnel.published" :funnel="d.funnel" />
              <p v-else class="grid h-[200px] place-items-center text-[13px] text-muted">Bu dönemde hareket yok.</p>
            </BaseCard>
          </div>
        </section>

        <section>
          <header class="mb-3 flex items-baseline gap-2.5">
            <h2 class="text-[15px] font-semibold text-ink">Müşteriler ve teslimler</h2>
            <NuxtLink to="/customers" class="ml-auto text-[13px] font-medium text-ink hover:underline">Müşteriler →</NuxtLink>
          </header>
          <div class="grid items-start gap-3.5 md:grid-cols-2 xl:grid-cols-3">
            <BaseCard title="Bu hafta teslim" meta="Pzt – Paz">
              <DashDueBars :days="d.due_by_day" />
            </BaseCard>
            <BaseCard title="Müşteri bazında" meta="durum dağılımı">
              <DashCustomerStacks v-if="d.by_customer.length" :rows="d.by_customer" />
              <p v-else class="py-6 text-center text-[13px] text-muted">Henüz içerik yok.</p>
            </BaseCard>
            <BaseCard title="Son hareketler" class="md:col-span-2 xl:col-span-1">
              <ApprovalTimeline v-if="recent.length" :items="recent" show-content />
              <p v-else class="py-6 text-center text-[13px] text-muted">Henüz hareket yok.</p>
            </BaseCard>
          </div>
        </section>
      </div>
    </template>
  </UDashboardPanel>
</template>
