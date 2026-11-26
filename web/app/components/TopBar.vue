<script setup lang="ts">
/**
 * Panel top bar, identical on every page:
 * [menu (mobile)] breadcrumb ……………… [search] [notifications]
 */
defineProps<{ crumbs: { label: string, to?: string }[] }>()
const { open, unread } = useActivity()
const searchOpen = useState('search-open', () => false)
const toggleSearch = () => { searchOpen.value = !searchOpen.value }
</script>

<template>
  <div class="flex h-14 shrink-0 items-center gap-2 border-b border-stone-200/70 px-4 sm:px-8">
    <UDashboardSidebarToggle color="neutral" variant="ghost" class="-ml-1.5 lg:hidden" />

    <nav aria-label="Konum" class="flex min-w-0 items-center gap-1.5 text-[13px]">
      <template v-for="(c, i) in crumbs" :key="i">
        <UIcon v-if="i" name="i-hugeicons-arrow-right-01" class="size-3.5 shrink-0 text-stone-300" />
        <NuxtLink
          v-if="c.to && i < crumbs.length - 1"
          :to="c.to"
          class="truncate text-stone-500 transition-colors hover:text-ink"
        >{{ c.label }}</NuxtLink>
        <span v-else class="truncate font-medium text-ink" aria-current="page">{{ c.label }}</span>
      </template>
    </nav>

    <div class="ml-auto flex items-center gap-2">
      <button
        type="button"
        class="press hidden h-8 w-56 items-center gap-2 rounded-md bg-stone-100/80 px-2.5 text-[13px] text-stone-500 ring-1 ring-stone-200/70 ring-inset transition-colors hover:bg-stone-100 md:flex"
        @click="toggleSearch"
      >
        <UIcon name="i-hugeicons-search-01" class="size-4" />
        Ara…
        <span class="ml-auto flex gap-0.5"><UKbd value="meta" size="sm" /><UKbd value="K" size="sm" /></span>
      </button>
      <UButton icon="i-hugeicons-search-01" variant="outline" square aria-label="Ara" class="md:hidden" @click="toggleSearch" />
      <UButton variant="outline" square aria-label="Bildirimler" class="relative" @click="open = true">
        <UIcon name="i-hugeicons-notification-03" class="size-4" />
        <span v-if="unread" class="absolute top-1.5 right-1.5 size-2 rounded-full bg-brand-500 ring-2 ring-white" />
      </UButton>
    </div>
  </div>
</template>
