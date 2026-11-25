<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'
import type { User } from '~/types/api'

const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const isAm = computed(() => user.value?.role === 'account_manager')

const items = computed<NavigationMenuItem[]>(() => [
  { label: 'Özet', icon: 'i-lucide-layout-dashboard', to: '/', exact: true },
  { label: 'İçerikler', icon: 'i-lucide-files', to: '/contents' },
  ...(isAm.value ? [{ label: 'Müşteriler', icon: 'i-lucide-building-2', to: '/customers' }] : []),
])
</script>

<template>
  <UDashboardGroup unit="rem">
    <UDashboardSidebar collapsible :ui="{ footer: 'border-t border-default' }">
      <template #header="{ collapsed }">
        <NuxtLink to="/" class="flex items-center gap-2 px-1">
          <span class="grid size-7 shrink-0 place-items-center rounded-md bg-zinc-900 text-xs font-bold text-white">◆</span>
          <span v-if="!collapsed" class="truncate text-sm font-semibold text-zinc-900">Onay Platformu</span>
        </NuxtLink>
      </template>

      <template #default="{ collapsed }">
        <UNavigationMenu :collapsed="collapsed" :items="items" orientation="vertical" />
      </template>

      <template #footer="{ collapsed }">
        <div class="flex w-full items-center gap-2">
          <UUser
            v-if="!collapsed"
            :name="user?.name"
            :description="user?.customer ? `${user.customer.name} · Onaycı` : user?.role_label"
            :avatar="{ text: user?.name?.slice(0, 1) }"
            size="sm"
            class="min-w-0 flex-1"
          />
          <UTooltip text="Çıkış yap">
            <UButton icon="i-lucide-log-out" color="neutral" variant="ghost" aria-label="Çıkış yap" @click="logout()" />
          </UTooltip>
        </div>
      </template>
    </UDashboardSidebar>

    <slot />
  </UDashboardGroup>
</template>
