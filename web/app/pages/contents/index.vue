<script setup lang="ts">
import type { Content, ContentType, Customer, NamedRef, Paginated, Status, User } from '~/types/api'

/**
 * Contents (icerikler-v6): list with status tabs or a status board.
 * Every filter lives in the query string (view, status, customer_id, assignee, type, q, mine=1, page)
 * so reloads and sidebar links (customer_id) keep it.
 */
useHead({ title: 'İçerikler · Approvely' })

const route = useRoute()
const router = useRouter()
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const q = (k: string) => (typeof route.query[k] === 'string' ? route.query[k] as string : '')
const status = computed(() => q('status') as Status | '')
const customerId = computed(() => q('customer_id'))
const assignee = computed(() => q('assignee')) // 'me' or a user id
const typeQuery = computed(() => q('type'))
const types = computed(() => typeQuery.value.split(',').filter(Boolean) as ContentType[])
const mine = computed(() => q('mine') === '1')

function set(patch: Record<string, string | undefined>) {
  const next: Record<string, string> = {}
  // Any filter change starts over on page 1.
  for (const [k, v] of Object.entries({ ...route.query, page: undefined, ...patch })) if (typeof v === 'string' && v) next[k] = v
  router.replace({ query: next })
}

const search = ref(q('q'))
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(timer)
  timer = setTimeout(() => set({ q: v.trim() || undefined }), 300)
})
watch(() => route.query.q, v => { if ((v ?? '') !== search.value.trim()) search.value = (v as string) ?? '' })

// One request without the status filter: rows for every tab + the tab counts.
// The three requests are independent: start them together, not one after another.
const [{ data, status: loadStatus, refresh }, { data: customers }, { data: managers }] = await Promise.all([useAsyncData(
  'contents-index',
  () => request<Paginated<Content>>('/api/contents', {
    query: {
      per_page: 100,
      customer_id: customerId.value || undefined,
      assignee: isAm.value ? assignee.value || undefined : undefined,
      type: types.value.join(',') || undefined,
      q: q('q') || undefined,
      turn: isAm.value && mine.value ? 'mine' : undefined,
    },
  }),
  { watch: [customerId, assignee, typeQuery, () => route.query.q, mine] },
), useAsyncData('contents-customers', async () => {
  if (!isAm.value) return [] as Customer[]
  const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
  return Array.isArray(res) ? res : res.data
}), useAsyncData('contents-managers', () =>
  isAm.value ? request<NamedRef[]>('/api/account-managers') : Promise.resolve([] as NamedRef[]))])

const all = computed(() => data.value?.data ?? [])
const statuses = computed(() => STATUS_ORDER.filter(s => isAm.value || s !== 'draft'))
const counts = computed(() => Object.fromEntries(statuses.value.map(s => [s, all.value.filter(c => c.status === s).length])) as Record<Status, number>)
const rows = computed(() => (status.value ? all.value.filter(c => c.status === status.value) : all.value))

// Client-side paging over the (≤100) loaded rows.
const PAGE_SIZE = 25
const pageCount = computed(() => Math.max(1, Math.ceil(rows.value.length / PAGE_SIZE)))
const page = computed({
  get: () => Math.min(Math.max(Number(q('page')) || 1, 1), pageCount.value),
  set: (p: number) => set({ page: p > 1 ? String(p) : undefined }),
})
const pageRows = computed(() => rows.value.slice((page.value - 1) * PAGE_SIZE, page.value * PAGE_SIZE))

const subtitle = computed(() => {
  const n = all.value.length
  if (!isAm.value) return `${n} içerik · ${counts.value.in_review ?? 0}'i onayını bekliyor`
  const customerCount = new Set(all.value.map(c => c.customer?.id)).size
  const myTurn = all.value.filter(c => isMyTurn(c, user.value!.id)).length
  return `${customerCount} müşteride ${n} içerik · ${myTurn}'i sende bekliyor`
})

const customerItems = computed(() => [{ label: 'Tümü', value: 'all' }, ...(customers.value ?? []).map(c => ({ label: c.name, value: String(c.id) }))])
const channelItems = CHANNELS.map(c => ({ label: c.label, value: c.value, icon: c.icon }))
const assigneeItems = computed(() => [
  { label: 'Tümü', value: 'all' },
  { label: 'Bana atananlar', value: 'me' },
  ...(managers.value ?? []).filter(m => m.id !== user.value?.id).map(m => ({ label: m.name, value: String(m.id) })),
])
const assigneeModel = computed({ get: () => assignee.value || 'all', set: v => set({ assignee: v && v !== 'all' ? v : undefined }) })
const customerModel = computed({ get: () => customerId.value || 'all', set: v => set({ customer_id: v && v !== 'all' ? v : undefined }) })
const typeModel = computed({ get: () => types.value, set: (v: ContentType[]) => set({ type: v.join(',') || undefined }) })
const viewModel = computed({ get: () => view.value, set: v => set({ view: v === 'board' ? 'board' : undefined }) })
const mobile = useIsMobile()
const filterSheet = ref(false)
watch(mobile, m => { if (!m) filterSheet.value = false })
// Mobile shows the list only; a board link opened on a phone falls back to it.
const view = computed<'list' | 'board'>(() => (q('view') === 'board' && !mobile.value ? 'board' : 'list'))
const activeFilters = computed(() => [customerId.value, assignee.value, types.value.length, mine.value].filter(Boolean).length)
const filtered = computed(() => !!(customerId.value || assignee.value || types.value.length || q('q') || mine.value))
</script>

<template>
  <UDashboardPanel id="contents">
    <template #body>
      <BasePageHeader title="İçerikler" :subtitle="subtitle">
        <template v-if="isAm" #actions>
          <UButton to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
        </template>
      </BasePageHeader>

      <!-- Mobile: full-width search + one "Filtrele" button; the selects move into a bottom sheet. -->
      <div class="flex items-center gap-2.5 lg:hidden">
        <BaseSearchInput v-model="search" placeholder="Başlıkta ara" class="min-w-0 flex-1" aria-label="Başlıkta ara" />
        <UButton variant="outline" icon="i-hugeicons-filter-horizontal" class="shrink-0 px-3.5" @click="filterSheet = true">
          Filtrele<span v-if="activeFilters" class="ml-0.5 min-w-5 rounded-full bg-ink px-1.5 text-center text-[11px] leading-5 text-white tabular-nums">{{ activeFilters }}</span>
        </UButton>
      </div>
      <UDrawer v-model:open="filterSheet" title="Filtrele" :ui="{ content: 'max-h-[88svh]' }">
        <template #content>
          <div class="flex min-h-0 flex-col">
            <div class="space-y-5 overflow-y-auto px-5 pt-3 pb-4">
              <h2 class="text-[17px] font-semibold text-ink">Filtrele</h2>
              <UFormField v-if="isAm" label="Müşteri">
                <USelect v-model="customerModel" :items="customerItems" value-key="value" class="w-full" />
              </UFormField>
              <UFormField v-if="isAm" label="Atanan">
                <USelect v-model="assigneeModel" :items="assigneeItems" value-key="value" class="w-full" />
              </UFormField>
              <UFormField label="Kanal">
                <USelectMenu v-model="typeModel" :items="channelItems" value-key="value" multiple :search-input="false" placeholder="Tüm kanallar" class="w-full" />
              </UFormField>
              <USwitch
                v-if="isAm"
                :model-value="mine"
                label="Yalnız bende bekleyenler"
                size="lg"
                :ui="{ root: 'min-h-11 items-center', base: 'data-[state=unchecked]:bg-stone-300', label: 'text-[15px] font-medium text-ink' }"
                @update:model-value="set({ mine: $event ? '1' : undefined })"
              />
            </div>
            <div class="flex gap-3 border-t border-line-2 px-5 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
              <UButton variant="outline" size="xl" class="h-12 flex-1" :disabled="!activeFilters" @click="router.replace({ query: status ? { status } : {} })">Temizle</UButton>
              <UButton size="xl" class="h-12 flex-1" @click="filterSheet = false">{{ rows.length }} içeriği göster</UButton>
            </div>
          </div>
        </template>
      </UDrawer>

      <div class="-mt-2 flex flex-wrap items-center gap-2.5 max-lg:hidden">
        <BaseSegmented v-model="viewModel" label="Görünüm" :options="[{ value: 'list', label: 'Liste', icon: 'i-hugeicons-left-to-right-list-bullet' }, { value: 'board', label: 'Pano', icon: 'i-hugeicons-kanban' }]" />
        <BaseSearchInput v-model="search" placeholder="Başlıkta ara" class="w-full sm:w-56" aria-label="Başlıkta ara" />
        <USelectMenu
          v-if="isAm"
          v-model="customerModel"
          :items="customerItems"
          value-key="value"
          :search-input="false"
          class="w-44"
          aria-label="Müşteri"
        >
          <template #default>
            <span class="truncate">Müşteri: {{ customerItems.find(i => i.value === customerModel)?.label ?? 'Tümü' }}</span>
          </template>
        </USelectMenu>
        <USelectMenu
          v-if="isAm"
          v-model="assigneeModel"
          :items="assigneeItems"
          value-key="value"
          :search-input="false"
          class="w-48"
          aria-label="Atanan"
        >
          <template #default>
            <span class="truncate">Atanan: {{ assigneeModel === 'me' ? 'Ben' : assigneeItems.find(i => i.value === assigneeModel)?.label ?? 'Tümü' }}</span>
          </template>
        </USelectMenu>
        <USelectMenu
          v-model="typeModel"
          :items="channelItems"
          value-key="value"
          multiple
          :search-input="false"
          class="w-40"
          aria-label="Kanal"
        >
          <template #default>
            <span class="truncate">{{ types.length ? `Kanal: ${types.map(t => channel(t).label).join(', ')}` : 'Kanal' }}</span>
          </template>
          <template #item-leading="{ item }">
            <UIcon :name="item.icon" class="size-4" :class="channel(item.value).group === 'other' && 'text-stone-500'" />
          </template>
        </USelectMenu>
        <USwitch
          v-if="isAm"
          :model-value="mine"
          label="Bende bekleyenler"
          class="sm:ml-auto"
          :ui="{ root: 'items-center', base: 'data-[state=unchecked]:bg-stone-300', wrapper: 'flex items-center', label: 'text-[13px] leading-5 font-medium text-ink cursor-pointer' }"
          @update:model-value="set({ mine: $event ? '1' : undefined })"
        />
      </div>

      <div :aria-busy="loadStatus === 'pending'">
        <template v-if="view === 'list'">
          <!-- Baseline is an inset shadow (not border + -mb-px) so nothing overflows vertically and no scrollbar appears -->
          <nav data-audit-scroll-ok class="scroll-fade-x -mx-5 flex gap-1 overflow-x-auto overflow-y-hidden px-5 max-lg:-mt-2 shadow-[inset_0_-1px_0_var(--color-line-2)] [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden" aria-label="Durum">
            <button
              v-for="t in [{ value: '', label: 'Tümü', n: all.length }, ...statuses.map(s => ({ value: s, label: s === 'revision_requested' ? 'Revizyon' : STATUS_META[s].label, n: counts[s] }))]"
              :key="t.value"
              type="button"
              class="inline-flex items-center gap-1.5 border-b-2 py-2 pr-1.5 pl-2 text-[13px] font-medium whitespace-nowrap transition-colors max-lg:min-h-11 max-lg:px-2.5 max-lg:text-[14px]"
              :class="status === t.value ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink'"
              :aria-current="status === t.value ? 'page' : undefined"
              @click="set({ status: t.value || undefined })"
            >
              <span v-if="t.value" class="size-1.5 shrink-0 rounded-full" :style="{ background: STATUS_META[t.value as Status].hex }" aria-hidden="true" />
              {{ t.label }}<i class="inline-block min-w-[2ch] text-faint not-italic tabular-nums">{{ t.n }}</i>
            </button>
          </nav>
          <ApprovalTable v-if="rows.length" :items="pageRows" :show-customer="isAm" class="mt-3.5 max-lg:hidden" />
          <ApprovalCardList v-if="rows.length" :items="pageRows" :show-customer="isAm" class="mt-4 lg:hidden" />
          <div v-if="rows.length > PAGE_SIZE" class="mt-4 flex items-center justify-between gap-3">
            <span class="text-[13px] text-muted tabular-nums">{{ (page - 1) * PAGE_SIZE + 1 }}–{{ Math.min(page * PAGE_SIZE, rows.length) }} / {{ rows.length }}</span>
            <UPagination v-model:page="page" :total="rows.length" :items-per-page="PAGE_SIZE" size="sm" variant="ghost" active-variant="outline" />
          </div>
        </template>
        <ApprovalBoard v-else-if="all.length && !mobile" :items="all" :columns="statuses" @changed="refresh()" />

        <BaseEmpty
          v-if="view === 'list' ? !rows.length : !all.length"
          icon="i-hugeicons-search-remove"
          :title="filtered ? 'Filtrelere uyan içerik yok' : 'Henüz içerik yok'"
          :description="filtered ? 'Filtreleri değiştirin ya da temizleyin.' : undefined"
        >
          <template v-if="filtered" #action>
            <UButton variant="outline" @click="search = ''; router.replace({ query: view === 'board' ? { view: 'board' } : {} })">Filtreleri temizle</UButton>
          </template>
        </BaseEmpty>
      </div>
    </template>
  </UDashboardPanel>
</template>
