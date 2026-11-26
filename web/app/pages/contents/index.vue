<script setup lang="ts">
import type { Content, ContentType, Customer, Paginated, Status, User } from '~/types/api'

/**
 * Contents (icerikler-v6): list with status tabs or a status board.
 * Every filter lives in the query string (view, status, customer_id, type, q, mine=1)
 * so reloads and sidebar links (customer_id) keep it.
 */
useHead({ title: 'İçerikler · Approvely' })

const route = useRoute()
const router = useRouter()
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')

const q = (k: string) => (typeof route.query[k] === 'string' ? route.query[k] as string : '')
const view = computed<'list' | 'board'>(() => (q('view') === 'board' ? 'board' : 'list'))
const status = computed(() => q('status') as Status | '')
const customerId = computed(() => q('customer_id'))
const types = computed(() => q('type').split(',').filter(Boolean) as ContentType[])
const mine = computed(() => q('mine') === '1')

function set(patch: Record<string, string | undefined>) {
  const next: Record<string, string> = {}
  for (const [k, v] of Object.entries({ ...route.query, ...patch })) if (typeof v === 'string' && v) next[k] = v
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
const { data, status: loadStatus } = await useAsyncData(
  'contents-index',
  () => request<Paginated<Content>>('/api/contents', {
    query: {
      per_page: 100,
      customer_id: customerId.value || undefined,
      type: types.value.join(',') || undefined,
      q: q('q') || undefined,
      turn: isAm.value && mine.value ? 'mine' : undefined,
    },
  }),
  { watch: [customerId, types, () => route.query.q, mine] },
)
const { data: customers } = await useAsyncData('contents-customers', async () => {
  if (!isAm.value) return [] as Customer[]
  const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
  return Array.isArray(res) ? res : res.data
})

const all = computed(() => data.value?.data ?? [])
const statuses = computed(() => STATUS_ORDER.filter(s => isAm.value || s !== 'draft'))
const counts = computed(() => Object.fromEntries(statuses.value.map(s => [s, all.value.filter(c => c.status === s).length])) as Record<Status, number>)
const rows = computed(() => (status.value ? all.value.filter(c => c.status === status.value) : all.value))

const subtitle = computed(() => {
  const n = all.value.length
  if (!isAm.value) return `${n} içerik · ${counts.value.in_review ?? 0}'i onayını bekliyor`
  const customerCount = new Set(all.value.map(c => c.customer?.id)).size
  const myTurn = all.value.filter(c => isMyTurn(c, user.value!.id)).length
  return `${customerCount} müşteride ${n} içerik · ${myTurn}'i senin sıranda`
})

const customerItems = computed(() => [{ label: 'Tümü', value: '' }, ...(customers.value ?? []).map(c => ({ label: c.name, value: String(c.id) }))])
const channelItems = CHANNELS.map(c => ({ label: c.label, value: c.value, icon: c.icon }))
const customerModel = computed({ get: () => customerId.value, set: v => set({ customer_id: v || undefined }) })
const typeModel = computed({ get: () => types.value, set: (v: ContentType[]) => set({ type: v.join(',') || undefined }) })
const viewModel = computed({ get: () => view.value, set: v => set({ view: v === 'board' ? 'board' : undefined }) })
const filtered = computed(() => !!(customerId.value || types.value.length || q('q') || mine.value))
</script>

<template>
  <UDashboardPanel id="contents">
    <template #body>
      <BasePageHeader title="İçerikler" :subtitle="subtitle">
        <template v-if="isAm" #actions>
          <UButton to="/contents/new" icon="i-hugeicons-add-01">Yeni içerik</UButton>
        </template>
      </BasePageHeader>

      <div class="-mt-2 flex flex-wrap items-center gap-2.5">
        <BaseSegmented v-model="viewModel" label="Görünüm" :options="[{ value: 'list', label: 'Liste' }, { value: 'board', label: 'Pano' }]" />
        <UInput v-model="search" icon="i-hugeicons-search-01" placeholder="Başlıkta ara" class="w-full sm:w-56" aria-label="Başlıkta ara" />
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
            <span class="truncate">Müşteri: {{ customerItems.find(i => i.value === customerId)?.label ?? 'Tümü' }}</span>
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
        <UButton
          v-if="isAm"
          class="sm:ml-auto"
          :variant="mine ? 'soft' : 'ghost'"
          :color="mine ? 'primary' : 'neutral'"
          :icon="mine ? 'i-hugeicons-checkmark-circle-02' : 'i-hugeicons-circle'"
          :aria-pressed="mine"
          @click="set({ mine: mine ? undefined : '1' })"
        >
          Sadece benim sıram
        </UButton>
      </div>

      <div :class="loadStatus === 'pending' && 'opacity-60 transition-opacity'">
        <template v-if="view === 'list'">
          <nav class="-mx-4 flex gap-1 overflow-x-auto border-b border-line-2 px-4 sm:mx-0 sm:px-0" aria-label="Durum">
            <button
              v-for="t in [{ value: '', label: 'Tümü', n: all.length }, ...statuses.map(s => ({ value: s, label: s === 'revision_requested' ? 'Revizyon' : STATUS_META[s].label, n: counts[s] }))]"
              :key="t.value"
              type="button"
              class="-mb-px border-b-2 px-3 py-2 text-[13px] font-medium whitespace-nowrap transition-colors"
              :class="status === t.value ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink'"
              :aria-current="status === t.value ? 'page' : undefined"
              @click="set({ status: t.value || undefined })"
            >
              {{ t.label }}<i class="ml-1 text-faint not-italic">{{ t.n }}</i>
            </button>
          </nav>
          <ApprovalTable v-if="rows.length" :items="rows" :show-customer="isAm" class="mt-3.5" />
        </template>
        <ApprovalBoard v-else-if="all.length" :items="all" :columns="statuses" />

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
