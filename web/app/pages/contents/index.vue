<script setup lang="ts">
import type { Content, Paginated, Ref as NamedRef, Status, User } from '~/types/api'

useHead({ title: 'İçerikler · Onay Platformu' })

const route = useRoute()
const router = useRouter()
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const view = useCookie<'list' | 'board'>('contents-view', { default: () => 'list' })

// Filters live in the query string so links from the dashboard and reloads keep them.
const filters = computed(() => ({
  status: (route.query.status as string) || undefined,
  customer_id: (route.query.customer_id as string) || undefined,
  assignee: (route.query.assignee as string) || undefined,
  overdue: route.query.overdue === '1' ? '1' : undefined,
  q: (route.query.q as string) || undefined,
}))

function setFilter(key: string, value: string | undefined | null) {
  router.replace({ query: { ...route.query, [key]: value || undefined } })
}

const search = ref((route.query.q as string) ?? '')
let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => setFilter('q', v.trim()), 300)
})

const { data, status: loadStatus } = await useAsyncData(
  'contents',
  () => request<Paginated<Content>>('/api/contents', {
    query: { ...filters.value, status: view.value === 'board' ? undefined : filters.value.status, per_page: 100 },
  }),
  { watch: [filters, view] },
)

const { data: customers } = await useAsyncData('customers-options', () =>
  isAm.value ? request<NamedRef[]>('/api/customers') : Promise.resolve([] as NamedRef[]),
)

const statusItems = computed(() => [
  { label: 'Tüm durumlar', value: 'all' },
  ...STATUSES.filter(s => isAm.value || s.value !== 'draft').map(s => ({ label: s.label, value: s.value })),
])
const customerItems = computed(() => [
  { label: 'Tüm müşteriler', value: 'all' },
  ...(customers.value ?? []).map(c => ({ label: c.name, value: String(c.id) })),
])
const boardColumns = computed<Status[]>(() =>
  STATUSES.map(s => s.value).filter(s => isAm.value || s !== 'draft'),
)
const items = computed(() => data.value?.data ?? [])
</script>

<template>
  <UDashboardPanel id="contents">
    <template #header>
      <UDashboardNavbar title="İçerikler">
        <template #right>
          <UTabs
            v-model="view"
            :items="[{ label: 'Liste', value: 'list', icon: 'i-lucide-list' }, { label: 'Pano', value: 'board', icon: 'i-lucide-columns-3' }]"
            :content="false"
            size="xs"
          />
          <UButton v-if="isAm" to="/contents/new" icon="i-lucide-plus" size="sm">Yeni içerik</UButton>
        </template>
      </UDashboardNavbar>

      <UDashboardToolbar>
        <div class="flex w-full flex-wrap items-center gap-2 py-1">
          <UInput v-model="search" icon="i-lucide-search" placeholder="Başlıkta ara…" size="sm" class="w-full sm:w-56" />
          <USelect
            v-if="view === 'list'"
            :model-value="filters.status ?? 'all'"
            :items="statusItems"
            size="sm"
            class="w-44"
            @update:model-value="v => setFilter('status', v === 'all' ? undefined : String(v))"
          />
          <USelect
            v-if="isAm"
            :model-value="filters.customer_id ?? 'all'"
            :items="customerItems"
            size="sm"
            class="w-44"
            @update:model-value="v => setFilter('customer_id', v === 'all' ? undefined : String(v))"
          />
          <UCheckbox
            v-if="isAm"
            label="Bana atananlar"
            :model-value="filters.assignee === 'me'"
            @update:model-value="v => setFilter('assignee', v ? 'me' : undefined)"
          />
          <UCheckbox
            label="Sadece gecikenler"
            :model-value="filters.overdue === '1'"
            @update:model-value="v => setFilter('overdue', v ? '1' : undefined)"
          />
          <span class="ml-auto text-xs text-zinc-500 tabular-nums">{{ data?.meta.total ?? 0 }} içerik</span>
        </div>
      </UDashboardToolbar>
    </template>

    <template #body>
      <div class="mx-auto w-full max-w-6xl">
        <div v-if="loadStatus === 'pending' && !data" class="space-y-2">
          <USkeleton v-for="i in 6" :key="i" class="h-14 rounded-lg" />
        </div>
        <ContentTable v-else-if="view === 'list'" :items="items" show-customer :show-assignee="isAm" empty="Filtrelere uyan içerik yok." />
        <ContentBoard v-else :items="items" :columns="boardColumns" />
      </div>
    </template>
  </UDashboardPanel>
</template>
