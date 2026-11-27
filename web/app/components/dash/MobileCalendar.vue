<script setup lang="ts">
import type { Content } from '~/types/api'

/**
 * Mobile calendar: compact month grid (44px day buttons, status dots), the picked day's
 * contents listed underneath as cards. Nothing scrolls sideways.
 */
const props = defineProps<{ cells: { date: string, inMonth: boolean, isToday: boolean }[], byDay: Map<string, Content[]>, showCustomer?: boolean }>()
const selected = defineModel<string>('selected', { required: true })
const initials = ['Pt', 'Sa', 'Ça', 'Pe', 'Cu', 'Ct', 'Pz']
const dayFmt = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', weekday: 'long', timeZone: 'UTC' })
const items = computed(() => props.byDay.get(selected.value) ?? [])
</script>

<template>
  <div>
    <div class="rounded-[14px] bg-white p-2 ring-1 ring-line">
      <div class="grid grid-cols-7 pb-1">
        <span v-for="d in initials" :key="d" class="py-1.5 text-center text-[12px] font-medium text-faint">{{ d }}</span>
      </div>
      <div class="grid grid-cols-7 gap-y-1">
        <button
          v-for="c in cells"
          :key="c.date"
          type="button"
          class="mx-auto flex h-12 w-11 flex-col items-center justify-center gap-1 rounded-[10px] transition-colors"
          :class="[
            c.date === selected ? 'bg-ink text-white' : c.isToday ? 'bg-flame-50 text-flame-600' : 'active:bg-side',
            !c.inMonth && c.date !== selected && 'text-st-draft',
          ]"
          :aria-pressed="c.date === selected"
          :aria-label="`${dayFmt.format(new Date(`${c.date}T00:00:00Z`))}${byDay.get(c.date)?.length ? `, ${byDay.get(c.date)!.length} içerik` : ''}`"
          @click="selected = c.date"
        >
          <span class="text-[15px] leading-none font-medium tabular-nums">{{ Number(c.date.slice(8)) }}</span>
          <span class="flex h-1.5 gap-[3px]">
            <i
              v-for="item in (byDay.get(c.date) ?? []).slice(0, 3)"
              :key="item.id"
              class="size-1.5 rounded-full"
              :style="{ background: c.date === selected ? '#fff' : STATUS_META[item.status].hex }"
            />
          </span>
        </button>
      </div>
    </div>

    <h2 class="mt-6 mb-3 text-[15px] font-semibold text-ink first-letter:uppercase">{{ dayFmt.format(new Date(`${selected}T00:00:00Z`)) }}</h2>
    <ApprovalCardList v-if="items.length" :items="items" :show-customer="showCustomer" />
    <p v-else class="rounded-[14px] bg-thead px-4 py-5 text-center text-[14px] text-muted">Bu gün teslim yok.</p>
  </div>
</template>
