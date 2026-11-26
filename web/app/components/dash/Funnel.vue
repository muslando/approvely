<script setup lang="ts">
/**
 * Approval funnel, hand-drawn SVG: four bands narrowing left → right
 * (Taslak → Onaya gitti → Onaylandı → Yayında). Band height ∝ count; counts sit
 * in white pills (HTML overlay so the stretched SVG never distorts the text).
 */
const props = defineProps<{ funnel: { created: number, submitted: number, approved: number, published: number } }>()

const FILLS = ['#FDE3D3', '#FBC9AA', '#F7A577', '#F15A0F']
const LABELS = ['Taslak', 'Onaya gitti', 'Onaylandı', 'Yayında']

const values = computed(() => [props.funnel.created, props.funnel.submitted, props.funnel.approved, props.funnel.published])
const half = computed(() => {
  const max = Math.max(1, ...values.value)
  return values.value.map(v => 16 + 64 * (v / max)) // half-height in a 200-high box, never thinner than a pill
})
const paths = computed(() => half.value.map((hL, i) => {
  const hR = half.value[i + 1] ?? hL * 0.86
  const x0 = i * 100
  const x1 = x0 + 100
  const c = x0 + 80
  return `M${x0} ${100 - hL} C${c} ${100 - hL} ${c} ${100 - hR} ${x1} ${100 - hR} L${x1} ${100 + hR} C${c} ${100 + hR} ${c} ${100 + hL} ${x0} ${100 + hL}Z`
}))
</script>

<template>
  <div>
    <div class="relative h-[180px]">
      <svg viewBox="0 0 400 200" preserveAspectRatio="none" class="size-full" role="img" :aria-label="LABELS.map((l, i) => `${l}: ${values[i]}`).join(', ')">
        <path v-for="(d, i) in paths" :key="i" :d="d" :fill="FILLS[i]" />
      </svg>
      <div class="absolute inset-0 grid grid-cols-4 items-center">
        <span v-for="(v, i) in values" :key="i" class="mx-auto grid h-[22px] min-w-12 place-items-center rounded-full bg-white px-2 text-xs font-medium text-ink">{{ v }}</span>
      </div>
    </div>
    <div class="mt-2 grid grid-cols-4 text-center text-xs text-muted">
      <span v-for="l in LABELS" :key="l">{{ l }}</span>
    </div>
  </div>
</template>
