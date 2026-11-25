<script setup lang="ts">
import type { Content, Status } from '~/types/api'

const props = defineProps<{ items: Content[], columns: Status[] }>()
const { label, dot } = useStatus()

const grouped = computed(() => Object.fromEntries(
  props.columns.map(s => [s, props.items.filter(c => c.status === s)]),
) as Record<Status, Content[]>)
</script>

<template>
  <div class="-mx-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
    <div class="grid min-w-[56rem] gap-3" :style="{ gridTemplateColumns: `repeat(${columns.length}, minmax(0, 1fr))` }">
      <section v-for="s in columns" :key="s" class="rounded-xl bg-zinc-100/70 p-2">
        <header class="flex items-center gap-2 px-2 py-1.5 text-xs font-medium text-zinc-600">
          <span class="size-2 rounded-full" :class="dot(s)" />
          {{ label(s) }}
          <span class="ml-auto tabular-nums text-zinc-400">{{ grouped[s].length }}</span>
        </header>
        <div class="mt-1 space-y-2">
          <NuxtLink
            v-for="c in grouped[s]"
            :key="c.id"
            :to="`/contents/${c.id}`"
            class="block rounded-lg bg-white p-3 shadow-[0_0_0_1px_rgb(0_0_0/0.06),0_1px_2px_rgb(0_0_0/0.04)] transition-shadow duration-150 hover:shadow-[0_0_0_1px_rgb(0_0_0/0.12),0_2px_6px_rgb(0_0_0/0.06)]"
            :class="{ 'border-l-2 border-red-500': c.is_overdue }"
          >
            <div class="text-sm font-medium text-zinc-900 text-pretty">{{ c.title }}</div>
            <div class="mt-1 flex items-center justify-between gap-2 text-xs text-zinc-500">
              <span class="truncate">{{ c.customer?.name }}</span>
              <span class="shrink-0 tabular-nums" :class="{ 'font-medium text-red-600': c.is_overdue }">
                {{ dueLabel(c.due_date, c.is_overdue) }}
              </span>
            </div>
          </NuxtLink>
          <p v-if="!grouped[s].length" class="px-2 py-4 text-center text-xs text-zinc-400">Boş</p>
        </div>
      </section>
    </div>
  </div>
</template>
