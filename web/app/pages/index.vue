<script setup lang="ts">
import type { AmDashboard, ClientDashboard, Content, Paginated, StatusCounts, Transition, User } from '~/types/api'

useHead({ title: 'Özet · Approvely' })

const user = useSanctumUser<User>()
// Clients land on their approval desk; the overview is the AM's home.
if (user.value?.role === 'client') await navigateTo('/review', { replace: true })
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const scope = ref<'mine' | 'all'>('mine')
const { data, status } = await useAsyncData(
  'dashboard',
  () => request<AmDashboard | ClientDashboard>('/api/dashboard', { query: isAm.value ? { scope: scope.value } : {} }),
  { watch: [scope] },
)
const { data: contents } = await useAsyncData(
  'dashboard-contents',
  () => request<Paginated<Content>>('/api/contents', {
    query: { per_page: 100, assignee: isAm.value && scope.value === 'mine' ? 'me' : undefined },
  }),
  { watch: [scope] },
)
const { data: recent } = useAsyncData('dashboard-activity', () => request<Transition[]>('/api/activity', { query: { limit: 6, scope: isAm.value ? scope.value : undefined } }), { server: false, lazy: true, watch: [scope] })

const am = computed(() => (data.value?.role === 'account_manager' ? data.value : null))
const client = computed(() => (data.value?.role === 'client' ? data.value : null))
const { label, dot } = useStatus()

const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const greeting = computed(() => {
  const h = new Date().getHours()
  return h < 12 ? 'Günaydın' : h < 18 ? 'İyi günler' : 'İyi akşamlar'
})
const today = new Intl.DateTimeFormat('tr-TR', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date())

const items = computed(() => contents.value?.data ?? [])
const totals = computed<StatusCounts>(() => {
  const t: StatusCounts = { draft: 0, in_review: 0, revision_requested: 0, approved: 0, published: 0 }
  for (const c of items.value) t[c.status]++
  return t
})
const total = computed(() => items.value.length)
const pct = (n: number) => (total.value ? Math.round((n / total.value) * 100) : 0)

const inReview = computed(() => items.value.filter(c => c.status === 'in_review'))
const longestWait = computed(() => inReview.value.reduce<Content | null>((a, c) => (!a || c.updated_at < a.updated_at ? c : a), null))
const overdueItems = computed(() => items.value.filter(c => c.is_overdue))

const summary = computed(() => {
  if (am.value) {
    const k = am.value.kpis
    if (!k.in_review && !k.overdue) return 'Bekleyen onay ya da geciken içerik yok.'
    return [k.in_review && `${k.in_review} içerik müşteri onayında`, k.overdue && `${k.overdue} içerik gecikmiş`].filter(Boolean).join(', ') + '.'
  }
  if (client.value) return client.value.kpis.in_review ? `${client.value.kpis.in_review} içerik onayınızı bekliyor.` : 'Onayınızı bekleyen içerik yok.'
  return ''
})
</script>

<template>
  <UDashboardPanel id="dashboard">
    <template #header>
      <TopBar :crumbs="[{ label: 'Özet' }]" />
    </template>

    <template #body>
      <PageTitle :title="`${greeting}, ${firstName}`" :description="summary">
        <template #actions>
          <template v-if="isAm">
            <UButton to="/calendar" variant="outline" icon="i-hugeicons-calendar-03">Takvim</UButton>
            <UButton to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
          </template>
          <template v-else>
            <UButton to="/activity" variant="outline" icon="i-hugeicons-activity-01">Aktivite</UButton>
            <UButton to="/review" icon="i-hugeicons-task-done-01" :disabled="!client?.kpis.in_review">Onay masasını aç</UButton>
          </template>
        </template>
        <template #toolbar>
          <Segmented
            v-if="isAm"
            v-model="scope"
            label="Kapsam"
            :items="[{ label: 'Bana atananlar', value: 'mine' }, { label: 'Tüm ajans', value: 'all' }]"
          />
          <span v-else />
          <span class="text-[13px] text-stone-500 first-letter:uppercase">{{ today }}</span>
        </template>
      </PageTitle>

      <template v-if="data">
        <!-- highlights -->
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
          <template v-if="am">
            <StatCard label="Müşteri onayında" icon="i-hugeicons-hourglass" :value="am.kpis.in_review" accent to="/contents?status=in_review"
              :hint="longestWait ? `En uzun bekleyen: ${waitingFor(longestWait.updated_at)}` : 'Bekleyen yok'" />
            <StatCard label="Geciken" icon="i-hugeicons-alarm-clock" :value="am.kpis.overdue" danger to="/contents?overdue=1"
              :hint="overdueItems[0] ? `${overdueItems[0].title}` : 'Her şey zamanında'" />
            <StatCard label="Revizyonda" icon="i-hugeicons-arrow-turn-backward" :value="am.kpis.revision_requested" to="/contents?status=revision_requested"
              hint="Müşteri değişiklik istedi" />
            <StatCard label="Bu hafta teslim" icon="i-hugeicons-calendar-03" :value="am.kpis.due_this_week" to="/calendar"
              hint="Yayınlananlar hariç" />
          </template>
          <template v-else-if="client">
            <StatCard label="Onayınızı bekleyen" icon="i-hugeicons-hourglass" :value="client.kpis.in_review" accent to="/review"
              :hint="longestWait ? `En eskisi ${waitingFor(longestWait.updated_at)} bekliyor` : 'Bekleyen yok'" />
            <StatCard label="Revizyonda" icon="i-hugeicons-arrow-turn-backward" :value="client.kpis.revision_requested" to="/contents?status=revision_requested" hint="Ajans düzeltiyor" />
            <StatCard label="Onaylanan" icon="i-hugeicons-checkmark-circle-02" :value="client.kpis.approved" to="/contents?status=approved" hint="Yayın sırasında" />
            <StatCard label="Yayında" icon="i-hugeicons-rocket-01" :value="client.kpis.published" to="/contents?status=published" hint="Tamamlandı" />
          </template>
        </div>

        <!-- pipeline -->
        <Widget title="İçerik hattı" icon="i-hugeicons-route-02" :description="`${total} içerik · ${am ? am.by_customer.length + ' müşteri' : 'ajansınızla paylaşılan'}`">
          <template #actions>
            <UButton to="/contents?view=board" variant="outline" size="xs" icon="i-hugeicons-layout-3-column">Pano</UButton>
          </template>
          <div class="flex h-3 gap-1">
            <UTooltip v-for="s in STATUSES.filter(s => totals[s.value])" :key="s.value" :delay-duration="0">
              <span class="h-full rounded-full transition-[filter] duration-150 hover:brightness-110" :class="s.dot" :style="{ flexGrow: totals[s.value] }" />
              <template #content>
                <span class="text-xs"><b class="font-medium">{{ s.label }}</b> · {{ totals[s.value] }} içerik · %{{ pct(totals[s.value]) }}</span>
              </template>
            </UTooltip>
            <span v-if="!total" class="h-full flex-1 rounded-full bg-stone-100" />
          </div>
          <div class="mt-4 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-5">
            <NuxtLink v-for="s in STATUSES.filter(s => isAm || s.value !== 'draft')" :key="s.value" :to="`/contents?status=${s.value}`" class="group">
              <div class="flex items-center gap-1.5 text-xs text-stone-500 group-hover:text-ink">
                <span class="size-2 rounded-full" :class="s.dot" />{{ s.label }}
              </div>
              <div class="mt-1 text-xl font-semibold tracking-[-0.02em] text-ink tabular-nums">
                {{ totals[s.value] }}<span class="ml-1 text-xs font-normal text-stone-400">%{{ pct(totals[s.value]) }}</span>
              </div>
            </NuxtLink>
          </div>
        </Widget>

        <div class="grid gap-4 xl:grid-cols-5">
          <Widget
            v-if="am"
            class="xl:col-span-3"
            title="Acil"
            icon="i-hugeicons-fire"
            description="Gecikenler ve 2 gün içinde teslim edilecekler"
            to="/contents?overdue=1"
            flush
          >
            <ContentTable :items="am.urgent" empty="Acil içerik yok." />
          </Widget>
          <Widget
            v-else-if="client"
            class="xl:col-span-3"
            title="Onayınızı bekleyenler"
            icon="i-hugeicons-hourglass"
            :description="client.awaiting.length ? 'Okuyup onaylayın ya da revizyon isteyin' : undefined"
            to="/review"
            link-label="Onay masası"
            flush
          >
            <ContentTable :items="client.awaiting" empty="Şu an onayınızı bekleyen içerik yok." />
          </Widget>

          <Widget class="xl:col-span-2" title="Bu hafta" icon="i-hugeicons-calendar-03" to="/calendar" link-label="Takvim">
            <WeekStrip :items="items" />
          </Widget>
        </div>

        <div class="grid gap-4 xl:grid-cols-5">
          <Widget v-if="am" class="xl:col-span-3" title="Müşteriler" icon="i-hugeicons-building-03" to="/customers" flush>
            <EmptyState v-if="!am.by_customer.length" title="Kayıt yok." />
            <NuxtLink
              v-for="row in am.by_customer"
              :key="row.customer.id"
              :to="`/contents?customer_id=${row.customer.id}`"
              class="flex items-center gap-3 border-b border-stone-100 px-5 py-3 transition-colors duration-150 last:border-0 hover:bg-stone-50"
            >
              <InitialsAvatar :name="row.customer.name" size="md" square />
              <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 text-[13px]">
                  <span class="truncate font-medium text-ink">{{ row.customer.name }}</span>
                  <span v-if="row.overdue" class="chip text-red-600 shadow-[inset_0_0_0_1px_var(--color-red-200)]">{{ row.overdue }} gecikmiş</span>
                  <span class="ml-auto text-xs text-stone-400 tabular-nums">{{ Object.values(row.counts).reduce((a, b) => a + b, 0) }} içerik</span>
                </div>
                <div class="mt-2 flex h-1.5 gap-0.5 overflow-hidden rounded-full">
                  <span v-for="(n, s) in row.counts" v-show="n" :key="s" :class="dot(s)" :style="{ flexGrow: n }" :title="`${label(s)}: ${n}`" />
                </div>
              </div>
            </NuxtLink>
          </Widget>

          <Widget :class="am ? 'xl:col-span-2' : 'xl:col-span-5'" title="Son hareketler" icon="i-hugeicons-activity-01" to="/activity" flush>
            <ActivityFeed v-if="am ? recent?.length : client?.recent_transitions.length" :items="(am ? recent : client?.recent_transitions)?.slice(0, 6) ?? []" />
            <EmptyState v-else title="Henüz hareket yok." />
          </Widget>
        </div>
      </template>

      <div v-else-if="status === 'pending'" class="space-y-4">
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
          <USkeleton v-for="i in 4" :key="i" class="h-36 rounded-lg" />
        </div>
        <USkeleton class="h-40 rounded-lg" />
      </div>
    </template>
  </UDashboardPanel>
</template>
