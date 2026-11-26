<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui'
import type { AmDashboard, ClientDashboard, Content, Paginated, StatusCounts, User } from '~/types/api'

const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')
const route = useRoute()

// Live counts for the sidebar (what needs attention right now).
const { data: counts, refresh: refreshCounts } = useAsyncData(
  'nav-counts',
  () => request<AmDashboard | ClientDashboard>('/api/dashboard', { query: isAm.value ? { scope: 'mine' } : {} }),
  { server: false, lazy: true },
)
watch(() => route.path, () => refreshCounts())
const awaiting = computed(() => counts.value?.kpis.in_review ?? 0)

type NavItem = { label: string, icon: string, to: string, exact?: boolean, count?: number, accent?: boolean }
const workspace = computed<NavItem[]>(() => [
  { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/', exact: true },
  { label: 'İçerikler', icon: 'i-hugeicons-files-02', to: '/contents', count: isAm.value ? awaiting.value || undefined : undefined },
  ...(!isAm.value ? [{ label: 'Onay masası', icon: 'i-hugeicons-task-done-01', to: '/review', count: awaiting.value || undefined, accent: true }] : []),
  { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
  { label: 'Aktivite', icon: 'i-hugeicons-activity-01', to: '/activity' },
])
const manage = computed<NavItem[]>(() => isAm.value
  ? [
      { label: 'Müşteriler', icon: 'i-hugeicons-building-03', to: '/customers' },
      { label: 'Yeni içerik', icon: 'i-hugeicons-note-edit', to: '/contents/new', exact: true },
    ]
  : [])

function isActive(item: NavItem) {
  if (item.exact) return route.path === item.to
  if (item.to === '/contents') return route.path.startsWith('/contents') && route.path !== '/contents/new'
  return route.path.startsWith(item.to)
}

// Sidebar footer card: the flow at a glance.
const flow = computed<StatusCounts | null>(() => {
  const d = counts.value
  if (!d) return null
  if (d.role === 'account_manager') {
    const t: StatusCounts = { draft: 0, in_review: 0, revision_requested: 0, approved: 0, published: 0 }
    for (const row of d.by_customer) for (const s of STATUSES) t[s.value] += row.counts[s.value] ?? 0
    return t
  }
  return { draft: 0, ...d.kpis }
})
const flowTotal = computed(() => (flow.value ? Object.values(flow.value).reduce((a, b) => a + b, 0) : 0))

const userMenu = computed<DropdownMenuItem[][]>(() => [
  [{ label: 'Klavye kısayolları', icon: 'i-hugeicons-keyboard', kbds: ['?'], onSelect: () => { shortcutsOpen.value = true } }],
  [{ label: 'Çıkış yap', icon: 'i-hugeicons-logout-03', onSelect: () => logout() }],
])

// ---- command palette (⌘K): pages + contents. No open/close animation: used constantly.
const searchOpen = useState('search-open', () => false)
const { data: searchContents } = useAsyncData(
  'search-contents',
  () => request<Paginated<Content>>('/api/contents', { query: { per_page: 100 } }),
  { server: false, lazy: true },
)
const groups = computed(() => [
  {
    id: 'pages',
    label: 'Sayfalar',
    items: [...workspace.value, ...manage.value].map(i => ({ label: i.label, icon: i.icon, to: i.to })),
  },
  {
    id: 'contents',
    label: 'İçerikler',
    items: (searchContents.value?.data ?? []).map(c => ({
      label: c.title,
      suffix: c.customer?.name,
      icon: typeIcon(c.type),
      to: `/contents/${c.id}`,
    })),
  },
])

// ---- notifications
const activity = useActivity()
watch(activity.open, (o) => {
  if (o) activity.load().then(() => activity.markSeen())
})
onMounted(() => activity.load())

// ---- keyboard shortcuts
const shortcutsOpen = ref(false)
defineShortcuts({
  'meta_k': () => { searchOpen.value = !searchOpen.value },
  'shift_?': () => { shortcutsOpen.value = true },
  'g-o': () => navigateTo('/'),
  'g-i': () => navigateTo('/contents'),
  'g-m': () => { if (!isAm.value) navigateTo('/review') },
  'g-t': () => navigateTo('/calendar'),
  'g-a': () => navigateTo('/activity'),
  'n': () => { if (isAm.value) navigateTo('/contents/new') },
})
const shortcutList = computed(() => [
  { keys: ['meta', 'K'], label: 'Ara' },
  { keys: ['G', 'O'], label: 'Özet' },
  { keys: ['G', 'I'], label: 'İçerikler' },
  ...(!isAm.value ? [{ keys: ['G', 'M'], label: 'Onay masası' }] : []),
  { keys: ['G', 'T'], label: 'Takvim' },
  { keys: ['G', 'A'], label: 'Aktivite' },
  ...(isAm.value ? [{ keys: ['N'], label: 'Yeni içerik' }] : []),
  { keys: ['?'], label: 'Kısayollar' },
])
</script>

<template>
  <UDashboardGroup unit="rem" class="bg-canvas">
    <UDashboardSidebar :default-size="15" class="border-e-0 bg-canvas">
      <template #header>
        <NuxtLink to="/" class="flex w-full items-center gap-2.5 px-1" aria-label="Approvely ana sayfa">
          <AppLogo :size="30" />
          <div class="min-w-0 leading-tight">
            <div class="text-[15px] font-semibold tracking-[-0.02em] text-ink">Approvely</div>
            <div class="truncate text-xs text-stone-500">{{ user?.customer?.name ?? 'Ajans çalışma alanı' }}</div>
          </div>
        </NuxtLink>
      </template>

      <template #default>
        <nav v-for="section in [{ title: 'Çalışma alanı', items: workspace }, { title: 'Yönetim', items: manage }].filter(s => s.items.length)" :key="section.title" :aria-label="section.title">
          <p class="mb-1 px-2.5 text-[11px] font-medium tracking-[0.08em] text-stone-400 uppercase">{{ section.title }}</p>
          <ul class="space-y-0.5">
            <li v-for="item in section.items" :key="item.to">
              <NuxtLink
                :to="item.to"
                class="press flex h-9 items-center gap-2.5 rounded-md px-2.5 text-[14px] transition-[background-color,color,box-shadow] duration-150"
                :class="isActive(item)
                  ? 'bg-white font-medium text-ink shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_1px_2px_rgb(12_10_9/0.06)]'
                  : 'text-stone-600 hover:bg-stone-200/50 hover:text-ink'"
                :aria-current="isActive(item) ? 'page' : undefined"
              >
                <UIcon :name="item.icon" class="size-[18px]" :class="isActive(item) ? 'text-ink' : 'text-stone-500'" />
                <span class="flex-1 truncate">{{ item.label }}</span>
                <span
                  v-if="item.count"
                  class="grid h-5 min-w-5 place-items-center rounded-md px-1 text-[11px] font-semibold tabular-nums"
                  :class="item.accent ? 'bg-brand-500 text-white' : 'bg-stone-200/80 text-stone-600'"
                >{{ item.count }}</span>
              </NuxtLink>
            </li>
          </ul>
        </nav>

        <div class="mt-auto">
          <div v-if="flow && flowTotal" class="rounded-md bg-white p-3 shadow-[0_0_0_1px_rgb(12_10_9/0.06)]">
            <div class="flex items-baseline justify-between text-xs">
              <span class="font-medium text-ink">Akış</span>
              <span class="text-stone-400 tabular-nums">{{ flowTotal }} içerik</span>
            </div>
            <div class="mt-2.5 flex h-1.5 gap-0.5 overflow-hidden rounded-full">
              <span v-for="s in STATUSES" v-show="flow[s.value]" :key="s.value" class="h-full" :class="s.dot" :style="{ flexGrow: flow[s.value] }" />
            </div>
            <p class="mt-2.5 text-xs leading-snug text-stone-500">
              <template v-if="awaiting"><b class="font-medium text-ink tabular-nums">{{ awaiting }}</b> içerik {{ isAm ? 'müşteri onayında' : 'onayınızı bekliyor' }}.</template>
              <template v-else>Bekleyen onay yok.</template>
            </p>
          </div>
        </div>
      </template>

      <template #footer>
        <UDropdownMenu :items="userMenu" :content="{ side: 'top', align: 'start', sideOffset: 6 }" :ui="{ content: 'w-(--reka-dropdown-menu-trigger-width) min-w-52' }">
          <button
            type="button"
            class="press flex w-full items-center gap-2.5 rounded-md bg-white p-2 text-left shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_1px_2px_rgb(12_10_9/0.04)] transition-shadow hover:shadow-[0_0_0_1px_rgb(12_10_9/0.1),0_1px_3px_rgb(12_10_9/0.06)]"
          >
            <InitialsAvatar :name="user?.name" size="md" />
            <div class="min-w-0 flex-1 leading-tight">
              <div class="truncate text-[13px] font-medium text-ink">{{ user?.name }}</div>
              <div class="truncate text-xs text-stone-500">{{ user?.customer ? 'Onaycı' : user?.role_label }}</div>
            </div>
            <UIcon name="i-hugeicons-more-horizontal" class="size-4 text-stone-400" />
          </button>
        </UDropdownMenu>
      </template>
    </UDashboardSidebar>

    <UDashboardSearch
      v-model:open="searchOpen"
      :groups="groups"
      shortcut=""
      placeholder="İçerik, müşteri ya da sayfa ara…"
      :color-mode="false"
    />

    <slot />

    <USlideover
      v-model:open="activity.open.value"
      title="Bildirimler"
      description="İçeriklerdeki son durum değişiklikleri"
      :ui="{ body: 'p-0 sm:p-0', content: 'max-w-md' }"
    >
      <template #body>
        <ActivityFeed v-if="activity.items.value.length" :items="activity.items.value" />
        <div v-else-if="activity.loaded.value" class="px-6 py-16 text-center text-sm text-stone-500">Henüz hareket yok.</div>
        <div v-else class="space-y-3 p-4">
          <USkeleton v-for="i in 5" :key="i" class="h-14 rounded-md" />
        </div>
      </template>
      <template #footer>
        <UButton to="/activity" variant="outline" block trailing-icon="i-hugeicons-arrow-right-02" @click="activity.open.value = false">
          Tüm aktivite
        </UButton>
      </template>
    </USlideover>

    <UModal v-model:open="shortcutsOpen" title="Klavye kısayolları">
      <template #body>
        <ul class="divide-y divide-stone-100">
          <li v-for="s in shortcutList" :key="s.label" class="flex items-center justify-between py-2.5 text-sm">
            <span class="text-stone-700">{{ s.label }}</span>
            <span class="flex gap-1"><UKbd v-for="k in s.keys" :key="k" :value="k" /></span>
          </li>
        </ul>
      </template>
    </UModal>
  </UDashboardGroup>
</template>
