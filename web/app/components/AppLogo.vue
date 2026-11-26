<script setup lang="ts">
/**
 * Approvely mark: an approval seal carrying a check.
 * Variants come from the logo sheet (A–F); `LOGO_VARIANT` picks the house one.
 */
type Variant = 'A' | 'B' | 'C' | 'D' | 'E' | 'F'
const LOGO_VARIANT: Variant = 'C'

const props = withDefaults(defineProps<{ size?: number, wordmark?: boolean, inverted?: boolean, variant?: Variant }>(), { size: 28 })

const SEAL_10 = 'M12.00 2.60Q15.67 0.71 17.53 4.40Q21.60 5.02 20.94 9.10Q23.87 12.00 20.94 14.90Q21.60 18.98 17.53 19.60Q15.67 23.29 12.00 21.40Q8.33 23.29 6.47 19.60Q2.40 18.98 3.06 14.90Q0.13 12.00 3.06 9.10Q2.40 5.02 6.47 4.40Q8.33 0.71 12.00 2.60Z'
const SEAL_8 = 'M12.00 2.80Q16.59 0.91 18.51 5.49Q23.09 7.41 21.20 12.00Q23.09 16.59 18.51 18.51Q16.59 23.09 12.00 21.20Q7.41 23.09 5.49 18.51Q0.91 16.59 2.80 12.00Q0.91 7.41 5.49 5.49Q7.41 0.91 12.00 2.80Z'

const v = computed(() => props.variant ?? LOGO_VARIANT)
const ink = computed(() => (props.inverted ? '#ffffff' : '#0a0a0a'))
const paper = computed(() => (props.inverted ? '#0a0a0a' : '#ffffff'))
const seal = computed(() => (v.value === 'E' ? SEAL_8 : SEAL_10))
const fill = computed(() => (v.value === 'B' ? '#ff5b14' : v.value === 'D' ? 'none' : ink.value))
const check = computed(() => (v.value === 'C' ? '#ff5b14' : v.value === 'D' ? ink.value : v.value === 'B' ? '#ffffff' : paper.value))
const checkWidth = computed(() => (v.value === 'E' ? 2.6 : v.value === 'C' ? 2.2 : v.value === 'D' ? 1.8 : 2))
</script>

<template>
  <span class="inline-flex items-center gap-2">
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="shrink-0">
      <path :d="seal" :fill="fill" :stroke="v === 'D' ? ink : undefined" :stroke-width="v === 'D' ? 1.5 : undefined" />
      <path d="M8.6 12.2l2.3 2.3 4.6-4.9" :stroke="check" :stroke-width="checkWidth" stroke-linecap="round" stroke-linejoin="round" />
      <circle v-if="v === 'F'" cx="19.6" cy="4.4" r="2.6" fill="#ff5b14" :stroke="paper" stroke-width="1.2" />
    </svg>
    <span
      v-if="wordmark"
      class="text-[17px] font-semibold tracking-[-0.03em]"
      :class="inverted ? 'text-white' : 'text-ink'"
    >Approvely</span>
  </span>
</template>
