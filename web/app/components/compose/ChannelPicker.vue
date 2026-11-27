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
    <div v-for="g in groups" :key="g.label" class="flex flex-wrap items-center gap-1.5 max-lg:gap-2">
      <span class="w-[92px] shrink-0 text-xs text-faint max-lg:w-full max-lg:pt-1">{{ g.label }}</span>
      <button
        v-for="c in g.items"
        :key="c.value"
        type="button"
        role="radio"
        :aria-checked="model === c.value"
        class="compose-choice"
        :class="model === c.value ? 'bg-side text-ink shadow-[0_0_0_1px_var(--color-ink)]' : 'bg-white text-stone-600 shadow-[0_0_0_1px_var(--color-line)] hover:text-ink'"
        @click="model = c.value"
      >
        <BaseChannelIcon :type="c.value" :size="15" /><span>{{ c.label }}</span>
      </button>
    </div>
  </div>
</template>
