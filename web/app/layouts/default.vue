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

// ⌘K: jump to a page or a content. No visible chrome; keyboard only.
const searchOpen = useState('search-open', () => false)
const { data: searchContents } = useAsyncData(
  'search-contents',
  () => request<Paginated<Content>>('/api/contents', { query: { per_page: 100 } }),
  { server: false, lazy: true },
)
const pages = computed(() => (isAm.value
  ? [['Özet', '/'], ['İçerikler', '/contents'], ['Onay kuyruğu', '/queue'], ['Takvim', '/calendar'], ['Hareketler', '/activity'], ['Müşteriler', '/customers'], ['Yeni içerik', '/contents/new']]
  : [['Onayımı bekleyen', '/review'], ['Tüm içerikler', '/contents'], ['Takvim', '/calendar']]
).map(([label, to]) => ({ label, to })))
const groups = computed(() => [
  { id: 'pages', label: 'Sayfalar', items: pages.value },
  {
    id: 'contents',
    label: 'İçerikler',
    items: (searchContents.value?.data ?? []).map(c => ({ label: c.title, suffix: c.customer?.name, icon: channel(c.type).icon, to: `/contents/${c.id}` })),
  },
])

defineShortcuts({
  meta_k: () => { searchOpen.value = !searchOpen.value },
  'g-o': () => navigateTo(isAm.value ? '/' : '/review'),
  'g-i': () => navigateTo('/contents'),
  'g-t': () => navigateTo('/calendar'),
  n: () => { if (isAm.value) navigateTo('/contents/new') },
})
</script>

<template>
  <UDashboardGroup unit="rem" class="bg-side">
    <UDashboardSidebar
      v-model:open="sidebarOpen"
      :default-size="15.5"
      :min-size="15.5"
      :max-size="15.5"
      class="border-e-0 bg-side"
      :ui="{ body: 'p-0', header: 'hidden', footer: 'hidden' }"
      mode="slideover"
    >
      <ShellSidebar @navigate="sidebarOpen = false" />
    </UDashboardSidebar>

    <div class="flex min-w-0 flex-1 flex-col">
      <div class="flex items-center gap-2 px-3 pt-3 lg:hidden">
        <UDashboardSidebarToggle variant="ghost" color="neutral" />
        <span class="text-sm font-semibold text-ink">Approvely</span>
      </div>
      <slot />
    </div>

    <UDashboardSearch v-model:open="searchOpen" :groups="groups" placeholder="Sayfa ya da içerik ara…" :color-mode="false" shortcut="meta_k" />
  </UDashboardGroup>
</template>
