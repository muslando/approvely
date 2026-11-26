<script setup lang="ts">
import type { Content, Status } from '~/types/api'

/** Kanban: one column per status, rich cards (customer, waiting time, version, due). */
const props = defineProps<{ items: Content[], columns: Status[], showAssignee?: boolean }>()
const { label, dot } = useStatus()

const grouped = computed(() => Object.fromEntries(
  props.columns.map(s => [s, props.items.filter(c => c.status === s)]),
) as Record<Status, Content[]>)

function excerpt(c: Content) {
  const t = (c.brief || c.body || '').replace(/\s+/g, ' ').trim()
  return t.length > 90 ? `${t.slice(0, 90)}…` : t
}
</script>

<template>
  <div class="-mx-4 overflow-x-auto px-4 pb-2 sm:-mx-8 sm:px-8">
    <div class="grid min-w-[68rem] gap-3" :style="{ gridTemplateColumns: `repeat(${columns.length}, minmax(0, 1fr))` }">
      <section v-for="s in columns" :key="s" class="flex flex-col rounded-lg bg-stone-100/80 p-1.5 ring-1 ring-stone-200/50 ring-inset">
        <header class="flex h-9 items-center gap-2 px-2.5 text-[13px]">
          <span class="size-2 rounded-full" :class="dot(s)" />
          <span class="font-medium text-ink">{{ label(s) }}</span>
          <span class="text-stone-400 tabular-nums">{{ grouped[s].length }}</span>
        </header>

        <div class="flex flex-1 flex-col gap-1.5">
          <NuxtLink
            v-for="c in grouped[s]"
            :key="c.id"
            :to="`/contents/${c.id}`"
            class="press block rounded-md bg-white p-3 shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_1px_2px_rgb(12_10_9/0.04)] transition-shadow duration-150 hover:shadow-[0_0_0_1px_rgb(12_10_9/0.1),0_2px_6px_rgb(12_10_9/0.06)]"
          >
            <div class="flex items-center gap-1.5">
              <span class="chip min-w-0"><span class="truncate">{{ c.customer?.name }}</span></span>
              <span v-if="c.is_overdue" class="chip text-red-600 shadow-[inset_0_0_0_1px_var(--color-red-200)]">Gecikti</span>
            </div>
            <div class="mt-2.5 text-[13.5px] leading-snug font-semibold text-pretty text-ink">{{ c.title }}</div>
            <p v-if="excerpt(c)" class="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-500">{{ excerpt(c) }}</p>

            <div v-if="c.status === 'in_review'" class="mt-2.5 flex items-center gap-1.5 text-xs text-brand-600">
              <UIcon name="i-hugeicons-hourglass" class="size-3.5" />
              Müşteride {{ waitingFor(c.updated_at) }}
            </div>

            <div class="mt-3 flex items-center gap-1.5 border-t border-stone-100 pt-2.5">
              <InitialsAvatar v-if="showAssignee" :name="c.assignee?.name" size="xs" />
              <UIcon :name="typeIcon(c.type)" class="size-3.5 text-stone-400" />
              <span v-if="c.version" class="text-[11px] text-stone-400 tabular-nums">v{{ c.version }}</span>
              <span class="chip ml-auto" :class="c.is_overdue ? 'text-red-600' : ''">
                <UIcon name="i-hugeicons-calendar-03" class="size-3" />{{ formatDate(c.due_date) }}
              </span>
            </div>
          </NuxtLink>
          <p v-if="!grouped[s].length" class="rounded-md border border-dashed border-stone-300/70 px-2 py-6 text-center text-xs text-stone-400">Boş</p>
        </div>
      </section>
    </div>
  </div>
</template>
