<script setup lang="ts">
import type { AmDashboard, ClientDashboard, User } from '~/types/api'

useHead({ title: 'Özet · Onay Platformu' })

const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const scope = ref<'mine' | 'all'>('mine')
const { data, status } = await useAsyncData(
  'dashboard',
  () => request<AmDashboard | ClientDashboard>('/api/dashboard', { query: isAm.value ? { scope: scope.value } : {} }),
  { watch: [scope] },
)

const am = computed(() => (data.value?.role === 'account_manager' ? data.value : null))
const client = computed(() => (data.value?.role === 'client' ? data.value : null))
const { label, dot } = useStatus()

const greeting = computed(() => {
  const h = new Date().getHours()
  return h < 12 ? 'Günaydın' : h < 18 ? 'İyi günler' : 'İyi akşamlar'
})
</script>

<template>
  <UDashboardPanel id="dashboard">
    <template #header>
      <UDashboardNavbar title="Özet">
        <template #right>
          <UTabs
            v-if="isAm"
            v-model="scope"
            :items="[{ label: 'Bana atananlar', value: 'mine' }, { label: 'Tümü', value: 'all' }]"
            :content="false"
            size="xs"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="mx-auto w-full max-w-6xl space-y-6">
        <div>
          <h1 class="text-xl font-semibold text-zinc-900 text-balance">{{ greeting }}, {{ user?.name?.split(' ')[0] }}</h1>
          <p class="text-sm text-zinc-500">
            <template v-if="am">{{ am.kpis.overdue ? `${am.kpis.overdue} içerik gecikmiş, ` : '' }}{{ am.kpis.in_review }} içerik müşteri onayı bekliyor.</template>
            <template v-else-if="client">{{ client.kpis.in_review ? `${client.kpis.in_review} içerik onayınızı bekliyor.` : 'Onayınızı bekleyen içerik yok.' }}</template>
          </p>
        </div>

        <!-- Account manager -->
        <template v-if="am">
          <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <KpiCard label="Onay bekleyen" :value="am.kpis.in_review" icon="i-lucide-hourglass" to="/contents?status=in_review" />
            <KpiCard label="Geciken" :value="am.kpis.overdue" icon="i-lucide-clock-alert" tone="danger" to="/contents?overdue=1" />
            <KpiCard label="Revizyonda" :value="am.kpis.revision_requested" icon="i-lucide-rotate-ccw" tone="warning" to="/contents?status=revision_requested" />
            <KpiCard label="Bu hafta teslim" :value="am.kpis.due_this_week" icon="i-lucide-calendar-days" to="/contents" />
          </div>

          <div class="grid gap-6 lg:grid-cols-5">
            <section class="lg:col-span-3">
              <h2 class="mb-2 text-sm font-medium text-zinc-700">Acil — gecikenler ve 2 gün içinde teslim</h2>
              <ContentTable :items="am.urgent" show-customer empty="Acil içerik yok 🎉" />
            </section>

            <section class="lg:col-span-2">
              <h2 class="mb-2 text-sm font-medium text-zinc-700">Müşteri bazında durum</h2>
              <div class="overflow-hidden rounded-xl bg-white shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
                <div v-if="!am.by_customer.length" class="px-4 py-10 text-center text-sm text-zinc-500">Kayıt yok.</div>
                <NuxtLink
                  v-for="row in am.by_customer"
                  :key="row.customer.id"
                  :to="`/contents?customer_id=${row.customer.id}`"
                  class="block border-b border-zinc-100 px-4 py-3 last:border-0 transition-colors duration-150 hover:bg-zinc-50"
                >
                  <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-zinc-900">{{ row.customer.name }}</span>
                    <span v-if="row.overdue" class="text-xs font-medium text-red-600 tabular-nums">{{ row.overdue }} gecikmiş</span>
                  </div>
                  <div class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-zinc-100">
                    <UTooltip v-for="(n, s) in row.counts" :key="s" :text="`${label(s)}: ${n}`">
                      <span v-if="n" :class="dot(s)" :style="{ flexGrow: n }" />
                    </UTooltip>
                  </div>
                  <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-zinc-500 tabular-nums">
                    <span v-for="(n, s) in row.counts" v-show="n" :key="s" class="inline-flex items-center gap-1">
                      <span class="size-1.5 rounded-full" :class="dot(s)" />{{ label(s) }} {{ n }}
                    </span>
                  </div>
                </NuxtLink>
              </div>
            </section>
          </div>
        </template>

        <!-- Client approver -->
        <template v-else-if="client">
          <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <KpiCard label="Onayınızı bekleyen" :value="client.kpis.in_review" icon="i-lucide-hourglass" tone="warning" to="/contents?status=in_review" />
            <KpiCard label="Revizyonda" :value="client.kpis.revision_requested" icon="i-lucide-rotate-ccw" to="/contents?status=revision_requested" />
            <KpiCard label="Onaylanan" :value="client.kpis.approved" icon="i-lucide-check" to="/contents?status=approved" />
            <KpiCard label="Yayında" :value="client.kpis.published" icon="i-lucide-rocket" to="/contents?status=published" />
          </div>

          <div class="grid gap-6 lg:grid-cols-5">
            <section class="lg:col-span-3">
              <h2 class="mb-2 text-sm font-medium text-zinc-700">Onayınızı bekleyenler</h2>
              <ContentTable :items="client.awaiting" empty="Şu an onayınızı bekleyen içerik yok." />
            </section>
            <section class="lg:col-span-2">
              <h2 class="mb-2 text-sm font-medium text-zinc-700">Son hareketler</h2>
              <div class="rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
                <TransitionTimeline v-if="client.recent_transitions.length" :items="client.recent_transitions" show-content />
                <p v-else class="text-sm text-zinc-500">Henüz hareket yok.</p>
              </div>
            </section>
          </div>
        </template>

        <div v-else-if="status === 'pending'" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
          <USkeleton v-for="i in 4" :key="i" class="h-20 rounded-xl" />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
