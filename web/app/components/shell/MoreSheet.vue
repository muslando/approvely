<script setup lang="ts">
import type { User } from '~/types/api'

/** "Daha fazla" bottom sheet (AM, mobile): account, admin pages, customer shortcuts, sign out. */
const open = defineModel<boolean>('open', { default: false })
const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const { customers } = useNavCounts()
const mobile = useIsMobile()
watch(mobile, m => { if (!m) open.value = false })

const links = [
  { label: 'Medya', icon: 'i-hugeicons-image-02', to: '/media' },
  { label: 'Müşteriler', icon: 'i-hugeicons-building-03', to: '/customers' },
  { label: 'Kullanıcılar', icon: 'i-hugeicons-user-group', to: '/users' },
  { label: 'Hareketler', icon: 'i-hugeicons-timeline-list', to: '/activity' },
  { label: 'Ayarlar', icon: 'i-hugeicons-settings-01', to: '/settings' },
]
const row = 'flex min-h-[52px] w-full items-center gap-3.5 rounded-[10px] px-3 text-left text-[15px] text-ink transition-colors active:bg-side'
</script>

<template>
  <UDrawer v-model:open="open" :ui="{ content: 'max-h-[88svh]', body: 'p-0' }" title="Daha fazla" :handle="true">
    <template #content>
      <div class="overflow-y-auto px-4 pt-2 pb-[calc(env(safe-area-inset-bottom)+16px)]">
        <div class="flex items-center gap-3 px-3 py-3">
          <BaseAvatar :name="user?.name" :src="user?.avatar_url" tone="am" :size="44" />
          <div class="min-w-0">
            <p class="truncate text-[16px] font-semibold text-ink">{{ user?.name }}</p>
            <p class="truncate text-[13px] text-muted">{{ user?.email }}</p>
          </div>
        </div>

        <ul class="mt-2 border-t border-line-2 pt-2">
          <li v-for="l in links" :key="l.to">
            <NuxtLink :to="l.to" :class="row" @click="open = false">
              <UIcon :name="l.icon" class="size-[22px] text-stone-500" />
              <span class="flex-1">{{ l.label }}</span>
              <UIcon name="i-hugeicons-arrow-right-01" class="size-4 text-faint" />
            </NuxtLink>
          </li>
        </ul>

        <template v-if="customers.length">
          <p class="mt-4 px-3 pb-1 text-[12px] font-medium tracking-[0.06em] text-faint uppercase">Müşteriler</p>
          <ul>
            <li v-for="c in customers" :key="c.id">
              <NuxtLink :to="{ path: '/contents', query: { customer_id: c.id } }" :class="row" @click="open = false">
                <BaseCustomerMark :id="c.id" :size="22" />
                <span class="flex-1 truncate">{{ c.name }}</span>
                <span class="text-[13px] text-muted tabular-nums">{{ c.count }}</span>
              </NuxtLink>
            </li>
          </ul>
        </template>

        <div class="mt-3 border-t border-line-2 pt-2">
          <button type="button" :class="row" class="text-late" @click="open = false; logout()">
            <UIcon name="i-hugeicons-logout-03" class="size-[22px]" />
            <span>Çıkış yap</span>
          </button>
        </div>
      </div>
    </template>
  </UDrawer>
</template>
