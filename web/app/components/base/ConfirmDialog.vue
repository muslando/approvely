<script setup lang="ts">
/**
 * In-app confirmation (replaces window.confirm). Opened through useConfirm();
 * emits close(true) on confirm, close(false) on cancel / Esc / outside click.
 */
withDefaults(defineProps<{
  title: string
  description?: string
  confirmLabel?: string
  tone?: 'danger' | 'neutral'
}>(), { confirmLabel: 'Onayla', tone: 'danger' })

const emit = defineEmits<{ close: [value: boolean] }>()
const mobile = useIsMobile()
</script>

<template>
  <!-- Mobile: bottom sheet, stacked thumb-sized buttons (confirm on top). -->
  <UDrawer
    v-if="mobile"
    :dismissible="true"
    :title="title"
    @update:open="(open: boolean) => { if (!open) emit('close', false) }"
  >
    <template #content>
      <div class="px-5 pt-3 pb-[calc(env(safe-area-inset-bottom)+16px)]">
        <span
          class="grid size-11 place-items-center rounded-full"
          :class="tone === 'danger' ? 'bg-late-bg text-late' : 'bg-side text-ink'"
          aria-hidden="true"
        >
          <UIcon :name="tone === 'danger' ? 'i-hugeicons-delete-02' : 'i-hugeicons-alert-02'" class="size-[22px]" />
        </span>
        <h2 class="mt-4 text-[18px] font-semibold text-ink">{{ title }}</h2>
        <p v-if="description" class="mt-1.5 text-[15px] leading-relaxed text-pretty text-muted">{{ description }}</p>
        <div class="mt-6 flex flex-col gap-2.5">
          <UButton size="xl" block class="h-12" :color="tone === 'danger' ? 'error' : 'neutral'" @click="emit('close', true)">{{ confirmLabel }}</UButton>
          <UButton size="xl" block class="h-12" variant="outline" @click="emit('close', false)">Vazgeç</UButton>
        </div>
      </div>
    </template>
  </UDrawer>
  <UModal
    v-else
    :close="false"
    :dismissible="true"
    :ui="{ content: 'sm:max-w-[400px] rounded-[14px] ring-1 ring-line-2 shadow-[0_24px_48px_-12px_rgb(22_19_15/0.18)]', body: 'p-5 sm:p-5' }"
    @update:open="(open: boolean) => { if (!open) emit('close', false) }"
  >
    <template #body>
      <div class="flex gap-3.5">
        <span
          class="grid size-9 shrink-0 place-items-center rounded-full"
          :class="tone === 'danger' ? 'bg-late-bg text-late' : 'bg-side text-ink'"
          aria-hidden="true"
        >
          <UIcon :name="tone === 'danger' ? 'i-hugeicons-delete-02' : 'i-hugeicons-alert-02'" class="size-[18px]" />
        </span>
        <div class="min-w-0 pt-0.5">
          <h2 class="text-[15px] font-semibold text-ink">{{ title }}</h2>
          <p v-if="description" class="mt-1 text-[13px] leading-relaxed text-pretty text-muted">{{ description }}</p>
        </div>
      </div>
      <div class="mt-5 flex justify-end gap-2">
        <UButton variant="outline" @click="emit('close', false)">Vazgeç</UButton>
        <UButton :color="tone === 'danger' ? 'error' : 'neutral'" autofocus @click="emit('close', true)">{{ confirmLabel }}</UButton>
      </div>
    </template>
  </UModal>
</template>
