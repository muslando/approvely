<script setup lang="ts">
/** Due this week, Mon–Sun (Istanbul). Today's bar is flame, the rest neutral. No targets/capacity lines. */
const props = defineProps<{ days: { date: string, count: number }[] }>()
const LABELS = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz']
const today = istanbulDate(new Date())
const max = computed(() => Math.max(1, ...props.days.map(d => d.count)))
const total = computed(() => props.days.reduce((n, d) => n + d.count, 0))
</script>

<template>
  <div>
    <p class="flex items-baseline gap-2">
      <span class="text-[26px] leading-none font-semibold tracking-[-0.02em] text-ink">{{ total }}</span>
      <span class="text-[13px] text-muted">içerik</span>
    </p>
    <div class="mt-4 flex h-[120px] items-end gap-2.5" role="img" :aria-label="days.map((d, i) => `${LABELS[i]} ${d.count}`).join(', ')">
      <div v-for="d in days" :key="d.date" class="relative flex h-full flex-1 flex-col justify-end">
        <span v-if="d.count" class="mb-1 text-center text-[11px] text-muted">{{ d.count }}</span>
        <div
          class="rounded-t-md rounded-b-[2px]"
          :class="d.date === today ? 'bg-flame-500' : 'bg-line-2'"
          :style="{ height: `${Math.max(4, (d.count / max) * 100)}%` }"
          :title="`${formatDate(d.date)}: ${d.count}`"
        />
      </div>
    </div>
    <div class="mt-2 flex gap-2.5 text-center text-[11px] text-muted">
      <span v-for="(d, i) in days" :key="d.date" class="flex-1" :class="d.date === today && 'font-semibold text-ink'">{{ LABELS[i] }}</span>
    </div>
  </div>
</template>
