<script setup lang="ts">
import type { Content, Paginated, Ref as NamedRef, Status, User } from '~/types/api'

useHead({ title: 'İçerikler · Approvely' })

const route = useRoute()
const router = useRouter()
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const view = useCookie<'list' | 'board'>('contents-view', { default: () => 'list' })
if (route.query.view === 'board' || route.query.view === 'list') view.value = route.query.view

// Filters live in the query string so links from the dashboard and reloads keep them.
const filters = computed(() => ({
  status: (route.query.status as string) || undefined,
  customer_id: (route.query.customer_id as string) || undefined,
  assignee: (route.query.assignee as string) || undefined,
  overdue: route.query.overdue === '1' ? '1' : undefined,
  q: (route.query.q as string) || undefined,
}))

function setFilter(key: string, value: string | undefined | null) {
  router.replace({ query: { ...route.query, view: undefined, [key]: value || undefined } })
}

const search = ref((route.query.q as string) ?? '')
let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => setFilter('q', v.trim()), 250)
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

const { label } = useStatus()
const statusItems = computed(() => [
  { label: 'Tüm durumlar', value: 'all' },
  ...STATUSES.filter(s => isAm.value || s.value !== 'draft').map(s => ({ label: s.label, value: s.value })),
])
const customerItems = computed(() => [
  { label: 'Tüm müşteriler', value: 'all' },
  ...(customers.value ?? []).map(c => ({ label: c.name, value: String(c.id) })),
])
const boardColumns = computed<Status[]>(() => STATUSES.map(s => s.value).filter(s => isAm.value || s !== 'draft'))
const items = computed(() => data.value?.data ?? [])
const customerCount = computed(() => new Set(items.value.map(c => c.customer?.id)).size)

// Active filters as removable chips.
const activeFilters = computed(() => {
  const f = filters.value
  const out: { key: string, label: string }[] = []
  if (f.status && view.value === 'list') out.push({ key: 'status', label: label(f.status as Status) })
  if (f.customer_id) out.push({ key: 'customer_id', label: customers.value?.find(c => String(c.id) === f.customer_id)?.name ?? 'Müşteri' })
  if (f.assignee === 'me') out.push({ key: 'assignee', label: 'Bana atananlar' })
  if (f.overdue) out.push({ key: 'overdue', label: 'Gecikenler' })
  return out
})
const filterCount = computed(() => activeFilters.value.length)
function clearFilters() {
  router.replace({ query: { q: route.query.q } })
}

// CSV export of exactly what is on screen.
function exportCsv() {
  const head = ['Başlık', 'Müşteri', 'Tür', 'Durum', 'Teslim', 'Sorumlu', 'Sürüm']
  const rows = items.value.map(c => [c.title, c.customer?.name ?? '', c.type_label, c.status_label, c.due_date.slice(0, 10), c.assignee?.name ?? '', String(c.version)])
  const csv = [head, ...rows].map(r => r.map(v => `"${v.replace(/"/g, '""')}"`).join(';')).join('\n')
  const url = URL.createObjectURL(new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8' }))
  const a = Object.assign(document.createElement('a'), { href: url, download: `icerikler-${new Date().toISOString().slice(0, 10)}.csv` })
  a.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <UDashboardPanel id="contents">
    <template #header>
      <TopBar :crumbs="[{ label: 'İçerikler' }]" />
    </template>

    <template #body>
      <PageTitle title="İçerikler" :description="`${data?.meta.total ?? 0} içerik · ${customerCount} müşteri`">
        <template #actions>
          <UButton variant="outline" icon="i-hugeicons-download-04" :disabled="!items.length" @click="exportCsv">Dışa aktar</UButton>
          <UButton v-if="isAm" to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
          <UButton v-else to="/review" icon="i-hugeicons-task-done-01">Onay masası</UButton>
        </template>

        <template #toolbar>
          <Segmented
            v-model="view"
            label="Görünüm"
            :items="[{ label: 'Liste', value: 'list', icon: 'i-hugeicons-left-to-right-list-bullet' }, { label: 'Pano', value: 'board', icon: 'i-hugeicons-layout-3-column' }]"
          />
          <div class="flex items-center gap-2">
            <UInput v-model="search" icon="i-hugeicons-search-01" placeholder="Başlıkta ara…" class="w-48 sm:w-64" :ui="{ base: 'h-8' }" />
            <UPopover :content="{ align: 'end', sideOffset: 6 }">
              <UButton variant="outline" icon="i-hugeicons-filter-horizontal">
                Filtre
                <span v-if="filterCount" class="grid h-4 min-w-4 place-items-center rounded bg-ink px-1 text-[10px] text-white tabular-nums">{{ filterCount }}</span>
              </UButton>
              <template #content>
                <div class="w-72 space-y-3 p-4">
                  <UFormField v-if="view === 'list'" label="Durum">
                    <USelect :model-value="filters.status ?? 'all'" :items="statusItems" class="w-full" @update:model-value="v => setFilter('status', v === 'all' ? undefined : String(v))" />
                  </UFormField>
                  <UFormField v-if="isAm" label="Müşteri">
                    <USelect :model-value="filters.customer_id ?? 'all'" :items="customerItems" class="w-full" @update:model-value="v => setFilter('customer_id', v === 'all' ? undefined : String(v))" />
                  </UFormField>
                  <div class="space-y-2.5 border-t border-stone-100 pt-3">
                    <USwitch v-if="isAm" size="sm" label="Bana atananlar" :model-value="filters.assignee === 'me'" @update:model-value="v => setFilter('assignee', v ? 'me' : undefined)" />
                    <USwitch size="sm" label="Sadece gecikenler" :model-value="filters.overdue === '1'" @update:model-value="v => setFilter('overdue', v ? '1' : undefined)" />
                  </div>
                </div>
              </template>
            </UPopover>
          </div>
        </template>
      </PageTitle>

      <div v-if="activeFilters.length" class="-mt-3 flex flex-wrap items-center gap-1.5">
        <button
          v-for="f in activeFilters"
          :key="f.key"
          type="button"
          class="press chip h-7 gap-1.5 bg-stone-100 px-2.5 text-[13px] text-stone-700 shadow-none hover:bg-stone-200/70"
          :aria-label="`${f.label} filtresini kaldır`"
          @click="setFilter(f.key, undefined)"
        >
          {{ f.label }}<UIcon name="i-hugeicons-cancel-01" class="size-3.5 text-stone-500" />
        </button>
        <button type="button" class="ml-1 text-[13px] text-stone-500 underline-offset-2 hover:text-ink hover:underline" @click="clearFilters">Temizle</button>
      </div>

      <div v-if="loadStatus === 'pending' && !data" class="space-y-2">
        <USkeleton v-for="i in 6" :key="i" class="h-14 rounded-md" />
      </div>
      <div v-else-if="view === 'list'" class="surface overflow-hidden">
        <ContentTable :items="items" show-customer :show-assignee="isAm" empty="Filtrelere uyan içerik yok." />
      </div>
      <ContentBoard v-else :items="items" :columns="boardColumns" :show-assignee="isAm" />
    </template>
  </UDashboardPanel>
</template>
