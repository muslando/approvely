<script setup lang="ts">
import type { User } from '~/types/api'

/** Grey sidebar: brand block / grouped nav / user block (spec §5). */
const emit = defineEmits<{ navigate: [] }>()
const user = useSanctumUser<User>()
const route = useRoute()
const isAm = computed(() => user.value?.role === 'account_manager')
const { myTurn, awaiting, customers, refresh } = useNavCounts()

onMounted(refresh)
watch(() => route.fullPath, () => refresh())

type Item = { label: string, icon: string, to: string, count?: number, hot?: boolean, exact?: boolean }
const items = computed<Item[]>(() => isAm.value
  ? [
      { label: 'Özet', icon: 'i-hugeicons-dashboard-square-02', to: '/', exact: true },
      { label: 'İçerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
      { label: 'Onay kuyruğu', icon: 'i-hugeicons-task-done-01', to: '/queue', count: myTurn.value || undefined, hot: true },
      { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
      { label: 'Hareketler', icon: 'i-hugeicons-activity-01', to: '/activity' },
    ]
  : [
      { label: 'Onayımı bekleyen', icon: 'i-hugeicons-task-done-01', to: '/review', count: awaiting.value || undefined, hot: true },
      { label: 'Tüm içerikler', icon: 'i-hugeicons-files-02', to: '/contents' },
      { label: 'Takvim', icon: 'i-hugeicons-calendar-03', to: '/calendar' },
    ])

function active(i: Item) {
  if (i.exact) return route.path === i.to
  if (i.to === '/contents') return route.path === '/contents' && !route.query.customer_id
  return route.path.startsWith(i.to)
}
const customerActive = (id: number) => route.path === '/contents' && Number(route.query.customer_id) === id

const DOTS = ['#F15A0F', '#57534E', '#A8A29E', '#26251E']
</script>

<template>
  <nav class="flex h-full flex-col gap-5 px-3.5 pt-5 pb-3" aria-label="Ana menü">
    <NuxtLink to="/" class="flex items-center gap-2.5 border-b border-line px-1.5 pb-[18px]" @click="emit('navigate')">
      <span class="grid size-[34px] shrink-0 place-items-center rounded-full text-[15px] font-bold text-white" :class="isAm ? 'bg-ink' : 'bg-flame-500'">
        {{ isAm ? 'A' : (user?.customer?.name?.[0] ?? 'A') }}
      </span>
      <span class="min-w-0 leading-tight">
        <b class="block truncate text-[15px] font-semibold text-ink">{{ isAm ? 'Approvely' : user?.customer?.name }}</b>
        <small class="block truncate text-xs text-muted">{{ isAm ? 'Kuzey Ajans' : 'Kuzey Ajans ile' }}</small>
      </span>
    </NuxtLink>

    <div class="flex min-h-0 flex-1 flex-col gap-6 overflow-y-auto">
      <div>
        <p class="px-2.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">{{ isAm ? 'Çalışma alanı' : 'Onay' }}</p>
        <ul class="space-y-0.5">
          <li v-for="i in items" :key="i.to">
            <NuxtLink
              :to="i.to"
              class="flex items-center gap-2.5 rounded-[9px] px-2.5 py-2 text-sm transition-colors duration-150"
              :class="active(i) ? 'bg-white font-semibold text-ink shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(0_0_0/0.04)]' : 'text-stone-700 hover:bg-white/60'"
              :aria-current="active(i) ? 'page' : undefined"
              @click="emit('navigate')"
            >
              <UIcon :name="i.icon" class="size-4 shrink-0" :class="active(i) ? 'text-ink' : 'text-stone-500'" />
              <span class="truncate">{{ i.label }}</span>
              <span
                v-if="i.count"
                class="ml-auto rounded-md px-1.5 text-[11px] leading-[18px] font-medium"
                :class="i.hot ? 'bg-flame-500 text-white' : 'bg-line text-muted'"
              >{{ i.count }}</span>
            </NuxtLink>
          </li>
        </ul>
      </div>

      <div v-if="isAm">
        <NuxtLink
          to="/customers"
          class="flex items-center justify-between rounded-md px-2.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] uppercase transition-colors"
          :class="route.path.startsWith('/customers') ? 'text-ink' : 'text-faint hover:text-muted'"
          @click="emit('navigate')"
        >
          Müşteriler <UIcon name="i-hugeicons-arrow-right-01" class="size-3.5" />
        </NuxtLink>
        <ul class="space-y-0.5">
          <li v-for="(c, idx) in customers" :key="c.id">
            <NuxtLink
              :to="{ path: '/contents', query: { customer_id: c.id } }"
              class="flex items-center gap-2.5 rounded-[9px] px-2.5 py-2 text-sm transition-colors duration-150"
              :class="customerActive(c.id) ? 'bg-white font-semibold text-ink shadow-[0_0_0_1px_var(--color-line-2)]' : 'text-stone-700 hover:bg-white/60'"
              @click="emit('navigate')"
            >
              <span class="size-2 shrink-0 rounded-full" :style="{ background: DOTS[idx % DOTS.length] }" />
              <span class="truncate">{{ c.name }}</span>
              <span class="ml-auto rounded-md bg-line px-1.5 text-[11px] leading-[18px] font-medium text-muted">{{ c.count }}</span>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </div>

    <ShellUserMenu />
  </nav>
</template>
