<script setup lang="ts">
import type { Content, Paginated, User } from '~/types/api'

/**
 * Shell: grey sidebar + floating white panel (spec §5, layout "A").
 * Built on Nuxt UI's dashboard primitives so pages get a scroll container and
 * the sidebar becomes a drawer below lg.
 */
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')
const sidebarOpen = ref(false)
const mobile = useIsMobile()
const route = useRoute()
const router = useRouter()
// Content detail and the compose form are "pushed" screens on mobile: back returns to where you came from,
// or to the contents list when the page was opened directly (shared link, reload).
const backTarget = computed(() => (/^\/contents\/(\d+|new)$/.test(route.path) ? { label: 'Geri', fallback: '/contents' } : null))
function goBack() {
  if (window.history.state?.back) router.back()
  else navigateTo(backTarget.value?.fallback ?? '/')
}
const sidebarCollapsed = ref(false)

// ⌘K: jump to a page or a content. No visible chrome; keyboard only.
const searchOpen = useState('search-open', () => false)
const searchTerm = ref('')
// × clears the typed text first; on an empty field it closes the palette.
const clearOrCloseSearch = () => {
  if (searchTerm.value) searchTerm.value = ''
  else searchOpen.value = false
}
// Loaded the first time the palette opens, not on every app load (100 rows is a heavy request).
const { data: searchContents, execute: loadSearch } = useAsyncData(
  'search-contents',
  () => request<Paginated<Content>>('/api/contents', { query: { per_page: 100 } }),
  { server: false, lazy: true, immediate: false },
)
watch(searchOpen, (open) => { if (open && !searchContents.value) loadSearch() })

// Sidebar counters change when someone else acts. Refresh them when the tab regains
// focus (at most every 30 s) instead of on every route change.
const nav = useNavCounts()
let countsAt = Date.now()
function onVisible() {
  if (document.visibilityState !== 'visible' || Date.now() - countsAt < 30_000) return
  countsAt = Date.now()
  nav.refresh().catch(() => {})
}
onMounted(() => document.addEventListener('visibilitychange', onVisible))
onBeforeUnmount(() => document.removeEventListener('visibilitychange', onVisible))
const pages = computed(() => isAm.value
  ? [
      { label: 'Özet', to: '/', icon: 'i-hugeicons-dashboard-square-02' },
      { label: 'Onay kuyruğu', to: '/queue', icon: 'i-hugeicons-task-done-01' },
      { label: 'İçerikler', to: '/contents', icon: 'i-hugeicons-files-02' },
      { label: 'Medya', to: '/media', icon: 'i-hugeicons-image-02' },
      { label: 'Takvim', to: '/calendar', icon: 'i-hugeicons-calendar-03' },
      { label: 'Hareketler', to: '/activity', icon: 'i-hugeicons-timeline-list' },
      { label: 'Müşteriler', to: '/customers', icon: 'i-hugeicons-building-03' },
      { label: 'Kullanıcılar', to: '/users', icon: 'i-hugeicons-user-group' },
      { label: 'Yeni içerik', to: '/contents/new', icon: 'i-hugeicons-add-01' },
    ]
  : [
      { label: 'Özet', to: '/', icon: 'i-hugeicons-dashboard-square-02' },
      { label: 'Onayımı bekleyen', to: '/review', icon: 'i-hugeicons-task-done-01' },
      { label: 'Tüm içerikler', to: '/contents', icon: 'i-hugeicons-files-02' },
      { label: 'Medya', to: '/media', icon: 'i-hugeicons-image-02' },
      { label: 'Takvim', to: '/calendar', icon: 'i-hugeicons-calendar-03' },
    ])
const groups = computed(() => [
  { id: 'pages', label: 'Sayfalar', items: pages.value },
  {
    id: 'contents',
    label: 'İçerikler',
    items: (searchContents.value?.data ?? []).map(c => ({ label: c.title, suffix: c.customer?.name, icon: channel(c.type).icon, to: `/contents/${c.id}` })),
  },
])

defineShortcuts({
  meta_b: () => { sidebarCollapsed.value = !sidebarCollapsed.value },
  'g-o': () => navigateTo('/'),
  'g-i': () => navigateTo('/contents'),
  'g-t': () => navigateTo('/calendar'),
  n: () => { if (isAm.value) navigateTo('/contents/new') },
})
</script>

<template>
  <UDashboardGroup unit="rem" class="bg-side">
    <UDashboardSidebar
      v-model:open="sidebarOpen"
      v-model:collapsed="sidebarCollapsed"
      collapsible
      :default-size="15.5"
      :min-size="15.5"
      :max-size="15.5"
      :collapsed-size="4.5"
      class="border-e-0 bg-side"
      :ui="{ body: 'p-0', header: 'hidden', footer: 'hidden' }"
      mode="slideover"
    >
      <template #default="{ collapsed, collapse }">
        <ShellSidebar :collapsed="collapsed" @navigate="sidebarOpen = false" @collapse="collapse" />
      </template>
    </UDashboardSidebar>

    <div class="flex min-w-0 flex-1 flex-col max-lg:pb-(--tabbar-space)">
      <!-- Mobile nav bar: brand + search. Navigation itself lives in the bottom tab bar. -->
      <div class="flex h-[52px] shrink-0 items-center gap-2.5 border-b border-line bg-white px-5 pt-[env(safe-area-inset-top)] lg:hidden">
        <!-- Pushed screens (a content, the compose form) get a back button instead of the brand. -->
        <button
          v-if="backTarget"
          type="button"
          class="-ml-2.5 flex h-11 items-center gap-1 rounded-full pr-3 pl-1.5 text-[16px] font-medium text-ink transition-colors active:bg-side"
          @click="goBack"
        >
          <UIcon name="i-hugeicons-arrow-left-01" class="size-[22px]" />{{ backTarget.label }}
        </button>
        <NuxtLink v-else to="/" class="flex h-11 items-center gap-2.5">
          <BaseLogo :size="26" />
          <span class="text-[15px] font-semibold text-ink">Approvely</span>
        </NuxtLink>
        <button
          type="button"
          class="-mr-2.5 ml-auto grid size-11 place-items-center rounded-full text-ink transition-colors active:bg-side"
          aria-label="Ara"
          @click="searchOpen = true"
        >
          <UIcon name="i-hugeicons-search-01" class="size-[22px]" />
        </button>
      </div>
      <slot />
    </div>

    <ShellTabBar />

    <!-- Result rows match the sidebar rows (9px radius, same paddings) instead of the theme's pill-ish highlight -->
    <UDashboardSearch
      v-model:open="searchOpen"
      v-model:search-term="searchTerm"
      :groups="groups"
      placeholder="Sayfa ya da içerik ara…"
      :color-mode="false"
      :fullscreen="mobile"
      shortcut="meta_k"
      :ui="{
        group: 'p-2 space-y-0.5',
        label: 'px-2.5 pt-1.5 pb-2 text-[11px] font-medium tracking-[0.06em] text-faint uppercase max-lg:text-[12px]',
        // Mobile: phone-readable rows (16px, 48px tall), like the rest of the mobile shell.
        item: 'items-center px-2.5 py-2 gap-2.5 text-sm before:inset-0 before:rounded-[10px] data-highlighted:before:bg-side max-lg:min-h-12 max-lg:gap-3.5 max-lg:text-[16px]',
        itemLeadingIcon: 'size-4 text-stone-500 group-data-highlighted:not-group-data-disabled:text-stone-500 max-lg:size-5',
        itemLabelBase: 'text-ink',
        itemLabelSuffix: 'ms-2 text-faint',
      }"
    >
      <template #close="{ ui }">
        <UButton
          variant="ghost"
          color="neutral"
          size="md"
          square
          icon="i-hugeicons-cancel-01"
          :aria-label="searchTerm ? 'Aramayı temizle' : 'Kapat'"
          data-chrome-icon
          :class="ui.close()"
          @click="clearOrCloseSearch"
        />
      </template>
      <template #empty="{ searchTerm: term }">
        <BaseEmpty icon="i-hugeicons-search-remove" title="Eşleşen sonuç yok" :description="term ? `“${term}” için sayfa ya da içerik bulunamadı.` : undefined" class="max-lg:py-20 max-lg:[&_p]:text-[16px]" />
      </template>
    </UDashboardSearch>
  </UDashboardGroup>
</template>
