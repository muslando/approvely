<script setup lang="ts">
import type { Content } from '~/types/api'

defineProps<{ items: Content[], showCustomer?: boolean, showAssignee?: boolean, empty?: string }>()
</script>

<template>
  <div class="overflow-hidden rounded-xl bg-white shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
    <div v-if="!items.length" class="px-4 py-10 text-center text-sm text-zinc-500">
      {{ empty ?? 'Gösterilecek içerik yok.' }}
    </div>
    <ul v-else class="divide-y divide-zinc-100">
      <li v-for="c in items" :key="c.id">
        <NuxtLink
          :to="`/contents/${c.id}`"
          class="flex flex-col gap-1.5 px-4 py-3 transition-colors duration-150 hover:bg-zinc-50 sm:flex-row sm:items-center sm:gap-4"
        >
          <div class="flex min-w-0 flex-1 items-center gap-3">
            <UIcon :name="typeIcon(c.type)" class="size-4 shrink-0 text-zinc-400" />
            <div class="min-w-0">
              <div class="truncate text-sm font-medium text-zinc-900">{{ c.title }}</div>
              <div class="truncate text-xs text-zinc-500">
                <span v-if="showCustomer && c.customer">{{ c.customer.name }} · </span>{{ c.type_label }}<span v-if="showAssignee && c.assignee"> · {{ c.assignee.name }}</span>
              </div>
            </div>
          </div>
          <div class="flex items-center gap-3 pl-7 sm:pl-0">
            <span class="w-24 text-xs tabular-nums sm:text-right" :class="c.is_overdue ? 'font-medium text-red-600' : 'text-zinc-500'">
              {{ dueLabel(c.due_date, c.is_overdue) }}
            </span>
            <StatusBadge :status="c.status" />
          </div>
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>
