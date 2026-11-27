<script setup lang="ts" generic="T extends string">
/** Pill segmented control (32px, sm 28px; full-width 44px below lg): fully rounded outer + items, side background, selected item white + ring. */
const props = withDefaults(defineProps<{ options: { value: T, label: string, icon?: string }[], size?: 'sm' | 'md', label?: string }>(), { size: 'md' })
const model = defineModel<T>({ required: true })
</script>

<template>
  <div role="radiogroup" :aria-label="props.label" class="inline-flex shrink-0 items-center rounded-full bg-side p-[3px] max-lg:flex max-lg:h-[50px] max-lg:w-full" :class="size === 'sm' ? 'h-7' : 'h-8'">
    <button
      v-for="o in options"
      :key="o.value"
      type="button"
      role="radio"
      :aria-checked="model === o.value"
      class="inline-flex items-center gap-1.5 h-full rounded-full font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-ink max-lg:flex-1 max-lg:justify-center max-lg:text-[14px]"
      :class="[
        size === 'sm' ? 'px-2.5 text-xs' : 'px-3 text-[13px]',
        model === o.value ? 'bg-white text-ink shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(0_0_0/0.05)]' : 'text-muted hover:text-ink',
      ]"
      @click="model = o.value"
    >
      <UIcon v-if="o.icon" :name="o.icon" class="size-3.5" />{{ o.label }}
    </button>
  </div>
</template>
