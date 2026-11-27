<script setup lang="ts">
import type { QueueGroup } from '~/utils/queue'

/**
 * Queue column next to the detail: click to switch. On lg+ a fixed column;
 * below lg a collapsible list above the detail (animated open/close).
 */
const props = defineProps<{ groups: QueueGroup[], activeId?: number | null, title: string }>()
const emit = defineEmits<{ select: [id: number] }>()

const open = ref(false)
const mobile = useIsMobile()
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
      class="flex min-h-[52px] w-full items-center gap-2 px-5 text-left active:bg-[#f3f3f3] lg:hidden"
      :aria-expanded="open"
      @click="open = !open"
    >
      <b class="text-[15px] font-semibold text-ink">{{ title }}</b>
      <span class="text-[13px] text-muted tabular-nums">{{ total }}</span>
      <span class="ml-2 min-w-0 flex-1 truncate text-[13px] text-muted transition-opacity duration-200" :class="(!active || open) && 'opacity-0'">{{ active?.title }}</span>
      <UIcon name="i-hugeicons-arrow-down-01" class="ml-auto size-5 shrink-0 text-muted transition-transform duration-[220ms] ease-(--ease-out)" :class="open && 'rotate-180'" />
    </button>

    <!-- Mobile: height animates via grid rows 0fr → 1fr; lg+: always-open column. -->
    <div
      class="grid transition-[grid-template-rows,opacity] duration-[220ms] ease-(--ease-out) lg:block"
      :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 lg:opacity-100'"
      :inert="mobile && !open ? true : undefined"
    >
    <div class="min-h-0 overflow-hidden lg:overflow-visible">
    <div class="px-3 pb-4 lg:pt-[18px]">
      <p class="hidden px-2 pb-1 text-[15px] font-semibold text-ink lg:block">{{ title }}</p>
      <section v-for="g in groups" :key="g.label">
        <h6 class="px-2 pt-3.5 pb-1.5 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">{{ g.label }}</h6>
        <ul class="space-y-1.5">
          <li v-for="r in g.rows" :key="r.id">
            <button
              type="button"
              class="grid w-full grid-cols-[1fr_auto] gap-x-2 gap-y-[3px] rounded-[10px] p-2.5 text-left transition-colors max-lg:min-h-14 max-lg:gap-y-1 max-lg:p-3"
              :class="r.id === activeId ? 'bg-white shadow-[0_0_0_1px_var(--color-line),0_1px_2px_rgb(0_0_0/0.04)]' : 'hover:bg-[#f3f3f3]'"
              :aria-current="r.id === activeId ? 'true' : undefined"
              @click="pick(r.id)"
            >
              <b class="text-[13.5px] leading-[1.3] font-medium text-ink max-lg:text-[15px]">{{ r.title }}</b>
              <span class="text-xs whitespace-nowrap max-lg:text-[13px]" :class="r.late ? 'text-late' : 'text-muted'">{{ r.date }}</span>
              <small class="col-span-2 flex min-w-0 items-center gap-1.5 text-xs text-muted max-lg:text-[13px]">
                <span class="size-[7px] shrink-0 rounded-full" :style="{ background: r.dot }" aria-hidden="true" />
                <span class="truncate">{{ r.sub }}</span>
              </small>
            </button>
          </li>
        </ul>
      </section>
      <p v-if="!total" class="px-2 pt-3 text-[13px] text-muted">Kuyruk boş.</p>
    </div>
    </div>
    </div>
  </nav>
</template>
