<script setup lang="ts">
import type { User } from '~/types/api'
import type { MobileTab } from '~/utils/mobileNav'

/** Mobile bottom tab bar (below lg). Equal columns, icon over label; "Daha fazla" opens ShellMoreSheet. */
const user = useSanctumUser<User>()
const route = useRoute()
const { myTurn, awaiting, refresh } = useNavCounts()
const moreOpen = ref(false)
const mobile = useIsMobile()
// Resolved here, not in the template: a template `resolveComponent('NuxtLink')` renders a literal <nuxtlink> tag.
const NuxtLink = resolveComponent('NuxtLink')

// The sidebar (which normally loads the counts) is a closed drawer on mobile, so the tab bar loads them too.
// Same callOnce key as ShellSidebar: one request either way.
await callOnce(`nav-counts-${user.value?.id ?? 0}`, () => refresh().catch(() => {}))
watch(() => route.fullPath, () => { if (mobile.value) refresh().catch(() => {}) })

const tabs = computed(() => mobileTabs(user.value?.role === 'client' ? 'client' : 'account_manager', { myTurn: myTurn.value, awaiting: awaiting.value }))
const morePaths = ['/media', '/customers', '/users', '/activity', '/settings']
function active(t: MobileTab) {
  if (t.action === 'more') return moreOpen.value || morePaths.some(p => route.path.startsWith(p))
  if (t.to === '/') return route.path === '/'
  return route.path.startsWith(t.to!)
}
</script>

<template>
  <nav
    class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md lg:hidden"
    aria-label="Sekmeler"
  >
    <ul class="flex h-14">
      <li v-for="t in tabs" :key="t.label" class="flex-1">
        <component
          :is="t.to ? NuxtLink : 'button'"
          :to="t.to"
          :type="t.to ? undefined : 'button'"
          class="relative flex h-full w-full flex-col items-center justify-center gap-1 transition-colors duration-150 active:bg-side"
          :class="active(t) ? 'text-ink' : 'text-muted'"
          :aria-current="t.to && active(t) ? 'page' : undefined"
          @click="t.action === 'more' && (moreOpen = true)"
        >
          <span class="relative">
            <UIcon :name="t.icon" class="size-[22px]" />
            <span
              v-if="t.count"
              class="absolute -top-1.5 left-3.5 min-w-[18px] rounded-full bg-flame-500 px-1 text-center text-[10px] leading-[18px] font-semibold text-white tabular-nums ring-2 ring-white"
            >{{ t.count }}</span>
          </span>
          <span class="max-w-full truncate px-1 text-[11px] leading-none" :class="active(t) ? 'font-semibold' : 'font-medium'">{{ t.label }}</span>
        </component>
      </li>
    </ul>
    <ShellMoreSheet v-model:open="moreOpen" />
  </nav>
</template>
