<script setup lang="ts">
import type { ContentType } from '~/types/api'

/** Channel chips in two groups (social / other); the selected chip gets an ink ring. */
const model = defineModel<ContentType>({ required: true })
const groups = [
  { label: 'Sosyal medya', items: CHANNELS.filter(c => c.group === 'social') },
  { label: 'Diğer', items: CHANNELS.filter(c => c.group === 'other') },
]
</script>

<template>
  <div class="space-y-2.5" role="radiogroup" aria-label="Kanal">
    <div v-for="g in groups" :key="g.label" class="flex flex-wrap items-center gap-1.5">
      <span class="w-[92px] shrink-0 text-xs text-faint">{{ g.label }}</span>
      <button
        v-for="c in g.items"
        :key="c.value"
        type="button"
        role="radio"
        :aria-checked="model === c.value"
        class="press inline-flex h-8 items-center gap-1.5 rounded-[9px] bg-white px-2.5 text-[13px] font-medium transition-shadow focus-visible:outline-2 focus-visible:outline-ink"
        :class="model === c.value ? 'text-ink shadow-[0_0_0_1.5px_var(--color-ink)]' : 'text-stone-600 shadow-[0_0_0_1px_var(--color-line)] hover:text-ink'"
        @click="model = c.value"
      >
        <BaseChannelIcon :type="c.value" :size="15" />{{ c.label }}
      </button>
    </div>
  </div>
</template>
