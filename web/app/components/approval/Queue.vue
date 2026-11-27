<script setup lang="ts">
import type { QueueGroup } from '~/utils/queue'

/**
 * Queue column next to the detail: click to switch. On lg+ a fixed column;
 * below lg a collapsible list above the detail.
 */
const props = defineProps<{ groups: QueueGroup[], activeId?: number | null, title: string }>()
const emit = defineEmits<{ select: [id: number] }>()

const open = ref(false)
const total = computed(() => props.groups.reduce((n, g) => n + g.rows.length, 0))
const active = computed(() => props.groups.flatMap(g => g.rows).find(r => r.id === props.activeId))

function pick(id: number) {
  open.value = false
  emit('select', id)
}
</script>

<template>
  <nav :aria-label="title" class="border-b border-[#e5e5e5] bg-[#fafafa] lg:h-full lg:overflow-y-auto lg:[scrollbar-gutter:stable] lg:border-r lg:border-b-0">
    <button
      type="button"
      class="flex w-full items-center gap-2 px-4 py-3 text-left lg:hidden"
      :aria-expanded="open"
      @click="open = !open"
    >
      <b class="text-sm font-semibold text-ink">{{ title }}</b>
      <span class="text-xs text-muted">{{ total }}</span>
      <span v-if="active && !open" class="ml-2 min-w-0 flex-1 truncate text-xs text-muted">{{ active.title }}</span>
      <UIcon name="i-hugeicons-arrow-down-01" class="ml-auto size-4 shrink-0 text-muted transition-transform" :class="open && 'rotate-180'" />
    </button>

    <div class="px-3 pb-4 lg:block lg:pt-[18px]" :class="open ? 'block' : 'hidden'">
      <p class="hidden px-2 pb-1 text-[15px] font-semibold text-ink lg:block">{{ title }}</p>
      <section v-for="g in groups" :key="g.label">
        <h6 class="px-2 pt-3.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">{{ g.label }}</h6>
        <ul class="space-y-1.5">
          <li v-for="r in g.rows" :key="r.id">
            <button
              type="button"
              class="grid w-full grid-cols-[1fr_auto] gap-x-2 gap-y-[3px] rounded-[10px] p-2.5 text-left transition-colors"
              :class="r.id === activeId ? 'bg-white shadow-[0_0_0_1px_var(--color-line),0_1px_2px_rgb(0_0_0/0.04)]' : 'hover:bg-[#f3f3f3]'"
              :aria-current="r.id === activeId ? 'true' : undefined"
              @click="pick(r.id)"
            >
              <b class="text-[13.5px] leading-[1.3] font-medium text-ink">{{ r.title }}</b>
              <span class="text-xs whitespace-nowrap" :class="r.late ? 'text-late' : 'text-muted'">{{ r.date }}</span>
              <small class="col-span-2 flex min-w-0 items-center gap-1.5 text-xs text-muted">
                <span class="size-[7px] shrink-0 rounded-full" :style="{ background: r.dot }" aria-hidden="true" />
                <span class="truncate">{{ r.sub }}</span>
              </small>
            </button>
          </li>
        </ul>
      </section>
      <p v-if="!total" class="px-2 pt-3 text-[13px] text-muted">Kuyruk boş.</p>
    </div>
  </nav>
</template>
