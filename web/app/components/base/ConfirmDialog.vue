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
</script>

<template>
  <UModal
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
