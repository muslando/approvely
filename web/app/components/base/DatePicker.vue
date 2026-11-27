<script setup lang="ts">
import { CalendarDate, parseDate } from '@internationalized/date'

/** Date field backed by a 'YYYY-MM-DD' string; popover calendar instead of the native input. */
const props = withDefaults(defineProps<{
  size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl'
  placeholder?: string
}>(), { size: 'md', placeholder: 'Tarih seç' })

const model = defineModel<string>()
const open = ref(false)

const value = computed<CalendarDate | undefined>({
  get() {
    if (!model.value) return undefined
    try { return parseDate(model.value.slice(0, 10)) }
    catch { return undefined }
  },
  set(v) {
    // due date is required: re-clicking the selected day must not clear it
    if (v) model.value = v.toString()
    open.value = false
  },
})

const label = computed(() => (model.value ? formatDateLong(model.value) : ''))
</script>

<template>
  <UPopover v-model:open="open" :content="{ align: 'start', sideOffset: 6 }">
    <UButton
      color="neutral"
      variant="outline"
      :size="props.size"
      icon="i-hugeicons-calendar-03"
      class="w-full justify-start tabular-nums"
      :class="label ? 'text-ink' : 'text-muted'"
    >
      {{ label || placeholder }}
    </UButton>

    <template #content>
      <UCalendar
        v-model="value"
        class="p-2"
        color="neutral"
        weekday-format="short"
        :week-starts-on="1"
        :ui="{ headCell: 'text-stone-500', cellTrigger: 'data-selected:bg-stone-600 data-selected:text-white' }"
        fixed-weeks
      />
    </template>
  </UPopover>
</template>
