<script setup lang="ts">
import type { Content, Status } from '~/types/api'

/** Status columns; revision cards get a flame ring and the first line of the client's note. */
const props = defineProps<{ items: Content[], columns: Status[] }>()
const byStatus = computed(() => Object.fromEntries(props.columns.map(s => [s, props.items.filter(c => c.status === s)])) as Record<Status, Content[]>)
const firstLine = (note?: string | null) => note?.split('\n').map(l => l.trim()).find(Boolean) ?? ''
</script>

<template>
  <div class="-mx-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
    <div class="grid gap-3" :style="{ gridTemplateColumns: `repeat(${columns.length}, minmax(196px, 1fr))` }">
      <section v-for="s in columns" :key="s" :aria-label="STATUS_META[s].label">
        <h5 class="flex items-center gap-2 px-1 pb-2.5 text-[13px] font-medium text-ink">
          <span class="size-[7px] rounded-full" :style="{ background: STATUS_META[s].hex }" />{{ STATUS_META[s].label }}
          <em class="text-xs font-normal text-faint not-italic">{{ byStatus[s].length }}</em>
        </h5>
        <div class="min-h-24 space-y-2 rounded-xl bg-side/60 p-1.5">
          <NuxtLink
            v-for="c in byStatus[s]"
            :key="c.id"
            :to="`/contents/${c.id}`"
            class="block rounded-[10px] bg-white p-3 transition-shadow hover:shadow-[0_0_0_1px_var(--color-line),0_2px_6px_rgb(0_0_0/0.06)]"
            :class="s === 'revision_requested' ? 'shadow-[0_0_0_1.5px_var(--color-flame-500)]' : 'shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(0_0_0/0.03)]'"
          >
            <div class="flex items-start gap-2">
              <b class="line-clamp-2 flex-1 text-[13.5px] leading-[1.35] font-medium break-words text-ink" :title="c.title">{{ c.title }}</b>
              <BaseChannelIcon :type="c.type" :size="15" class="mt-0.5" />
            </div>
            <p v-if="s === 'revision_requested' && firstLine(c.revision_note)" class="mt-2 truncate rounded-[7px] bg-flame-50 px-2 py-1.5 text-xs text-[#7c2d0a]">“{{ firstLine(c.revision_note) }}”</p>
            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-muted">
              <span class="truncate">{{ c.customer?.name }}<template v-if="c.version"> · v{{ c.version }}</template></span>
              <span class="shrink-0" :class="c.is_overdue && 'text-late'">{{ formatDate(c.due_date) }}</span>
            </div>
          </NuxtLink>
          <p v-if="!byStatus[s].length" class="px-2 py-3 text-center text-xs text-faint">Boş</p>
        </div>
      </section>
    </div>
  </div>
</template>
