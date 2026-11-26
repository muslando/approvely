<script setup lang="ts">
import type { Content } from '~/types/api'

/**
 * Content list as a table: every column has a fixed track so rows line up
 * exactly; on small screens it folds into a two-line row.
 */
const props = defineProps<{ items: Content[], showCustomer?: boolean, showAssignee?: boolean, empty?: string }>()

const cols = computed(() => [
  'minmax(0,1fr)',
  props.showCustomer ? '10rem' : null,
  props.showAssignee ? '9rem' : null,
  '7.5rem',
  '9.5rem',
].filter(Boolean).join(' '))
</script>

<template>
  <div>
    <EmptyState v-if="!items.length" :title="empty ?? 'Gösterilecek içerik yok.'" />

    <div v-else role="table" class="text-[13px]">
      <div role="row" class="hidden h-10 items-center gap-4 border-b border-stone-100 bg-stone-50/60 px-5 text-xs text-stone-500 md:grid" :style="{ gridTemplateColumns: cols }">
        <span role="columnheader" class="flex items-center gap-1.5"><UIcon name="i-hugeicons-file-02" class="size-3.5" />İçerik</span>
        <span v-if="showCustomer" role="columnheader" class="flex items-center gap-1.5"><UIcon name="i-hugeicons-building-03" class="size-3.5" />Müşteri</span>
        <span v-if="showAssignee" role="columnheader" class="flex items-center gap-1.5"><UIcon name="i-hugeicons-user" class="size-3.5" />Sorumlu</span>
        <span role="columnheader" class="flex items-center gap-1.5"><UIcon name="i-hugeicons-calendar-03" class="size-3.5" />Teslim</span>
        <span role="columnheader" class="flex items-center gap-1.5"><UIcon name="i-hugeicons-loading-03" class="size-3.5" />Durum</span>
      </div>

      <NuxtLink
        v-for="c in items"
        :key="c.id"
        role="row"
        :to="`/contents/${c.id}`"
        class="row-grid grid items-center gap-x-4 gap-y-1.5 border-b border-stone-100 px-5 py-3 transition-colors duration-150 last:border-0 hover:bg-stone-50 md:min-h-14 md:py-2"
        :style="{ '--cols': cols }"
      >
        <div role="cell" class="flex min-w-0 items-center gap-3">
          <span class="grid size-8 shrink-0 place-items-center rounded-md bg-stone-50 text-stone-500 ring-1 ring-stone-200/70 ring-inset">
            <UIcon :name="typeIcon(c.type)" class="size-4" />
          </span>
          <div class="min-w-0">
            <div class="truncate font-medium text-ink">{{ c.title }}</div>
            <div class="truncate text-xs text-stone-500">
              {{ c.type_label }}<template v-if="c.status === 'in_review'"> · <span class="text-brand-600">müşteride {{ waitingFor(c.updated_at) }}</span></template>
              <template v-else-if="c.version"> · v{{ c.version }}</template>
            </div>
          </div>
        </div>
        <div v-if="showCustomer" role="cell" class="hidden min-w-0 md:block">
          <span class="chip max-w-full"><span class="truncate">{{ c.customer?.name }}</span></span>
        </div>
        <div v-if="showAssignee" role="cell" class="hidden min-w-0 items-center gap-2 md:flex">
          <InitialsAvatar :name="c.assignee?.name" size="xs" />
          <span class="truncate text-stone-600">{{ c.assignee?.name }}</span>
        </div>
        <div role="cell" class="flex items-center gap-3 pl-11 md:contents">
          <span class="tabular-nums" :class="c.is_overdue ? 'font-medium text-red-600' : 'text-stone-600'">{{ dueLabel(c.due_date, c.is_overdue) }}</span>
          <span><StatusBadge :status="c.status" /></span>
        </div>
      </NuxtLink>
    </div>
  </div>
</template>

<style scoped>
@media (min-width: 48rem) {
  .row-grid { grid-template-columns: var(--cols); }
}
</style>
