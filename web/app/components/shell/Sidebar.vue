<script setup lang="ts">
import type { User } from '~/types/api'

/**
 * Grey sidebar: brand row / grouped nav / user row (spec §5).
 * Brand and user rows are mirrors: same h-12 row, same 30px mark, same hairline.
 * `collapsed` turns it into an icon rail; labels move into tooltips.
 */
const props = defineProps<{ collapsed?: boolean }>()
const emit = defineEmits<{ navigate: [], collapse: [value: boolean] }>()
const user = useSanctumUser<User>()
const route = useRoute()
const isAm = computed(() => user.value?.role === 'account_manager')
const { myTurn, awaiting, customers, refresh } = useNavCounts()

// Fetch during SSR so the first paint already has the counts and customers;
// keyed per user so a re-login in the same tab loads fresh data.
// Later refreshes: after a transition (callers run refresh()) and when the tab regains focus (default layout).
await callOnce(`nav-counts-${user.value?.id ?? 0}`, () => refresh().catch(() => {}))

type Item = { label: string, icon: string, to: string, count?: number, hot?: boolean, exact?: boolean }
type Group = { label: string, items: Item[] }
// AM: daily workflow first (queue right under the overview), rarely-used admin pages in their own group.
const groups = computed<Group[]>(() => isAm.value
  ? [
      { label: 'Çalışma alanı', items: [
        { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/', exact: true },
        { label: 'Onay kuyruğu', icon: 'i-hugeicons-task-done-01', to: '/queue', count: myTurn.value || undefined, hot: true },
        { label: 'İçerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
        { label: 'Medya', icon: 'i-hugeicons-image-02', to: '/media' },
        { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
        { label: 'Hareketler', icon: 'i-hugeicons-timeline-list', to: '/activity' },
      ] },
      { label: 'Yönetim', items: [
        { label: 'Müşteriler', icon: 'i-hugeicons-building-03', to: '/customers' },
        { label: 'Kullanıcılar', icon: 'i-hugeicons-user-group', to: '/users' },
      ] },
    ]
  : [
      { label: 'Onay', items: [
        { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/', exact: true },
        { label: 'Onayımı bekleyen', icon: 'i-hugeicons-task-done-01', to: '/review', count: awaiting.value || undefined, hot: true },
        { label: 'Tüm içerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
        { label: 'Medya', icon: 'i-hugeicons-image-02', to: '/media' },
        { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
      ] },
    ])

function active(i: Item) {
  if (i.exact) return route.path === i.to
  if (i.to === '/contents') return route.path === '/contents' && !route.query.customer_id
  return route.path.startsWith(i.to)
}
const customerActive = (id: number) => route.path === '/contents' && Number(route.query.customer_id) === id

const searchOpen = useState('search-open', () => false)
const subtitle = computed(() => isAm.value ? 'İçerik onay paneli' : (user.value?.customer?.name ?? 'Müşteri paneli'))
const tip = (text: string) => ({ text, content: { side: 'right' as const, sideOffset: 10 }, disabled: !props.collapsed })
</script>

<template>
  <nav class="flex h-full flex-col overflow-hidden px-3 py-3" aria-label="Ana menü">
    <!-- Brand row: mirror of ShellUserMenu -->
    <div class="border-b border-line pb-2">
      <div class="flex h-12 items-center gap-2.5 rounded-[10px] px-2" :class="collapsed && 'justify-center'">
        <button
          v-if="collapsed"
          type="button"
          class="grid size-[30px] place-items-center rounded-[6px] text-muted transition-colors duration-150 hover:bg-white/60 hover:text-ink focus-visible:outline-2 focus-visible:outline-ink"
          aria-label="Menüyü aç"
          @click="emit('collapse', false)"
        >
          <UIcon name="i-hugeicons-panel-left-close" class="size-[18px]" />
        </button>
        <template v-else>
          <NuxtLink to="/" class="flex min-w-0 flex-1 items-center gap-2.5" @click="emit('navigate')">
            <BaseLogo :size="30" />
            <span class="min-w-0 leading-tight">
              <b class="block truncate text-[13px] font-semibold text-ink">Approvely</b>
              <small class="block truncate text-xs text-muted">{{ subtitle }}</small>
            </span>
          </NuxtLink>
          <button
            type="button"
            class="grid size-[30px] shrink-0 place-items-center rounded-[6px] text-muted transition-colors duration-150 hover:bg-white/60 hover:text-ink focus-visible:outline-2 focus-visible:outline-ink"
            aria-label="Menüyü kapat"
            @click="emit('collapse', true)"
          >
            <UIcon name="i-hugeicons-panel-left-open" class="size-[18px]" />
          </button>
        </template>
      </div>
    </div>

    <!-- -mx-1/px-1: room for the active item's 1px ring, which overflow would otherwise clip -->
    <div class="-mx-1 flex min-h-0 flex-1 flex-col gap-6 overflow-x-hidden overflow-y-auto [scrollbar-gutter:stable] px-1 pt-3 pb-5">
      <!-- Opens the same ⌘K palette as the shortcut (layouts/default.vue) -->
      <button
        type="button"
        class="flex h-9 w-full items-center gap-2.5 rounded-[10px] bg-white/60 text-sm text-muted shadow-[0_0_0_1px_var(--color-line)] transition-colors duration-150 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-ink"
        :class="collapsed ? 'justify-center px-0' : 'px-2.5'"
        aria-label="Ara"
        aria-keyshortcuts="Meta+K"
        @click="searchOpen = true; emit('navigate')"
      >
        <UIcon name="i-hugeicons-search-01" class="size-4 shrink-0" />
        <template v-if="!collapsed">
          <span class="flex-1 text-left">Ara</span>
          <span class="rounded-[5px] bg-line px-1.5 text-[11px] leading-[18px] font-medium text-muted">⌘K</span>
        </template>
      </button>

      <div v-for="(g, gi) in groups" :key="g.label">
        <div v-if="collapsed && gi > 0" class="mx-2.5 mb-2 h-px bg-line" aria-hidden="true" />
        <p v-else-if="!collapsed" class="px-2.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">{{ g.label }}</p>
        <ul class="space-y-0.5">
          <li v-for="i in g.items" :key="i.to">
            <UTooltip v-bind="tip(i.count ? `${i.label} · ${i.count}` : i.label)">
              <NuxtLink
                :to="i.to"
                class="relative flex items-center gap-2.5 rounded-[10px] py-2 text-sm transition-colors duration-150"
                :class="[
                  collapsed ? 'h-9 justify-center px-0' : 'px-2.5',
                  active(i) ? 'bg-white font-semibold text-ink shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(0_0_0/0.04)]' : 'text-stone-700 hover:bg-white/60',
                ]"
                :aria-current="active(i) ? 'page' : undefined"
                :aria-label="collapsed ? i.label : undefined"
                @click="emit('navigate')"
              >
                <UIcon :name="i.icon" class="size-4 shrink-0" :class="active(i) ? 'text-ink' : 'text-stone-500'" />
                <template v-if="!collapsed">
                  <span class="truncate">{{ i.label }}</span>
                  <span
                    v-if="i.count"
                    class="ml-auto min-w-6 rounded-md px-1 text-center text-[11px] leading-[18px] font-medium tabular-nums"
                    :class="i.hot ? 'bg-flame-500 text-white' : 'bg-line text-muted'"
                  >{{ i.count }}</span>
                </template>
                <span
                  v-else-if="i.count"
                  class="absolute top-1.5 right-2.5 size-1.5 rounded-full"
                  :class="i.hot ? 'bg-flame-500' : 'bg-stone-400'"
                  aria-hidden="true"
                />
              </NuxtLink>
            </UTooltip>
          </li>
        </ul>
      </div>

      <div v-if="isAm">
        <div v-if="collapsed" class="mx-2.5 mb-2 h-px bg-line" aria-hidden="true" />
        <p v-else class="px-2.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">Müşteriler</p>
        <ul class="space-y-0.5">
          <li v-for="c in customers" :key="c.id">
            <UTooltip v-bind="tip(`${c.name} · ${c.count}`)">
              <NuxtLink
                :to="{ path: '/contents', query: { customer_id: c.id } }"
                class="flex items-center gap-2.5 rounded-[10px] py-2 text-sm transition-colors duration-150"
                :class="[
                  collapsed ? 'h-9 justify-center px-0' : 'px-2.5',
                  customerActive(c.id) ? 'bg-white font-semibold text-ink shadow-[0_0_0_1px_var(--color-line-2)]' : 'text-stone-700 hover:bg-white/60',
                ]"
                :aria-label="collapsed ? c.name : undefined"
                @click="emit('navigate')"
              >
                <BaseCustomerMark :id="c.id" />
                <template v-if="!collapsed">
                  <span class="truncate">{{ c.name }}</span>
                  <span class="ml-auto min-w-6 rounded-md bg-line px-1 text-center text-[11px] leading-[18px] font-medium text-muted tabular-nums">{{ c.count }}</span>
                </template>
              </NuxtLink>
            </UTooltip>
          </li>
        </ul>
      </div>
    </div>

    <ShellUserMenu :collapsed="collapsed" @navigate="emit('navigate')" />
  </nav>
</template>
