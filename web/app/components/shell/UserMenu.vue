<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui'
import type { User } from '~/types/api'

/** Sidebar footer: mirror of the brand header (same row height, same hairline, opposite side). */
defineProps<{ collapsed?: boolean }>()
const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const emit = defineEmits<{ navigate: [] }>()
const items: DropdownMenuItem[] = [
  { label: 'Ayarlar', icon: 'i-hugeicons-settings-01', to: '/settings', onSelect: () => emit('navigate') },
  { type: 'separator' },
  { label: 'Çıkış yap', icon: 'i-hugeicons-logout-03', onSelect: () => logout() },
]
</script>

<template>
  <div class="border-t border-line pt-2">
    <UDropdownMenu :items="items" :content="{ side: collapsed ? 'right' : 'top', align: collapsed ? 'end' : 'start' }" :ui="{ viewport: 'divide-y-0', content: collapsed ? 'w-60' : 'w-(--reka-dropdown-menu-trigger-width)' }">
      <template #content-top>
        <div class="flex items-center gap-2.5 px-3 py-3">
          <BaseAvatar :name="user?.name" :src="user?.avatar_url" :tone="user?.role === 'client' ? 'client' : 'am'" :size="36" />
          <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-ink">{{ user?.name }}</p>
            <p class="truncate text-xs text-muted">{{ user?.email }}</p>
          </div>
        </div>
      </template>
      <button
        type="button"
        class="flex h-12 w-full items-center gap-2.5 rounded-[10px] px-2 text-left transition-colors duration-150 hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-ink"
        :class="collapsed && 'justify-center'"
        :aria-label="collapsed ? `${user?.name} · hesap menüsü` : undefined"
      >
        <BaseAvatar :name="user?.name" :src="user?.avatar_url" :tone="user?.role === 'client' ? 'client' : 'am'" :size="30" />
        <template v-if="!collapsed">
          <span class="min-w-0 flex-1 leading-tight">
            <b class="block truncate text-[13px] font-semibold text-ink">{{ user?.name }}</b>
            <small class="block truncate text-xs text-muted">{{ user?.role_label }}</small>
          </span>
          <span class="grid size-[30px] shrink-0 place-items-center">
            <UIcon name="i-hugeicons-more-vertical" class="size-4 text-faint" />
          </span>
        </template>
      </button>
    </UDropdownMenu>
  </div>
</template>
