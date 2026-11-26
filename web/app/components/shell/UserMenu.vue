<script setup lang="ts">
import type { DropdownMenuItem } from '@nuxt/ui'
import type { User } from '~/types/api'

/** Sidebar footer: no background, top hairline; name + e-mail (no role label). */
const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const items: DropdownMenuItem[][] = [[{ label: 'Çıkış yap', icon: 'i-hugeicons-logout-03', onSelect: () => logout() }]]
</script>

<template>
  <div class="border-t border-line pt-2">
    <UDropdownMenu :items="items" :content="{ side: 'top', align: 'start' }" :ui="{ content: 'w-(--reka-dropdown-menu-trigger-width)' }">
      <button type="button" class="flex w-full items-center gap-2.5 rounded-[10px] px-2 py-2 text-left transition-colors duration-150 hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-ink">
        <BaseAvatar :name="user?.name" :tone="user?.role === 'client' ? 'client' : 'am'" :size="30" />
        <span class="min-w-0 flex-1 leading-tight">
          <b class="block truncate text-[13px] font-semibold text-ink">{{ user?.name }}</b>
          <small class="block truncate text-xs text-muted">{{ user?.email }}</small>
        </span>
        <UIcon name="i-hugeicons-more-vertical" class="size-4 text-faint" />
      </button>
    </UDropdownMenu>
  </div>
</template>
