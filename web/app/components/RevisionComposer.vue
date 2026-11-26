<script setup lang="ts">
import type { AnchoredNote } from '~/utils/revisionNote'

/**
 * Builds a revision request from passage-anchored notes plus an optional
 * general note. Emits the composed text; the parent performs the transition.
 */
const props = defineProps<{ busy?: boolean, focusId?: number | null }>()
const notes = defineModel<AnchoredNote[]>('notes', { default: () => [] })
const general = defineModel<string>('general', { default: '' })
const emit = defineEmits<{ submit: [note: string], cancel: [] }>()

const composed = computed(() => composeRevisionNote(notes.value, general.value))
const tooLong = computed(() => composed.value.length > NOTE_LIMIT)

function remove(id: number) {
  notes.value = notes.value.filter(n => n.id !== id)
}

const list = ref<HTMLElement>()
watch(() => props.focusId, async (id) => {
  if (!id) return
  await nextTick()
  list.value?.querySelector<HTMLTextAreaElement>(`[data-note="${id}"] textarea`)?.focus()
}, { immediate: true, flush: 'post' })
</script>

<template>
  <div class="space-y-3">
    <p v-if="!notes.length" class="rounded-md border border-dashed border-stone-300/80 px-3 py-4 text-[13px] text-pretty text-stone-500">
      <UIcon name="i-hugeicons-cursor-text" class="mr-1 -mt-0.5 inline size-4 align-middle text-stone-400" />
      Metinde değişmesini istediğiniz bölümü seçin, <b class="font-medium text-ink">Not ekle</b>'ye basın.
    </p>

    <ol ref="list" class="space-y-2">
      <li v-for="(n, i) in notes" :key="n.id" :data-note="n.id" class="rounded-md bg-stone-50 p-2.5 ring-1 ring-stone-200/70 ring-inset">
        <div class="flex items-start gap-2">
          <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md bg-brand-500 text-[11px] font-semibold text-white">{{ i + 1 }}</span>
          <q class="line-clamp-2 flex-1 text-[13px] text-stone-600 italic">{{ n.quote }}</q>
          <UButton icon="i-hugeicons-cancel-01" variant="ghost" size="xs" square aria-label="Notu kaldır" class="-m-1" @click="remove(n.id)" />
        </div>
        <UTextarea v-model="n.note" :rows="1" autoresize placeholder="Ne değişmeli?" class="mt-2 w-full" :ui="{ base: 'bg-white' }" />
      </li>
    </ol>

    <UTextarea v-model="general" :rows="2" autoresize placeholder="Genel not (isteğe bağlı)" class="w-full" />

    <p v-if="tooLong" class="text-xs text-red-600">Not {{ NOTE_LIMIT }} karakteri aşıyor; kısaltın.</p>

    <div class="grid grid-cols-2 gap-2">
      <UButton variant="outline" block @click="emit('cancel')">Vazgeç</UButton>
      <UButton block icon="i-hugeicons-arrow-turn-backward" :loading="busy" :disabled="tooLong || !composed" @click="emit('submit', composed)">
        Revizyon iste
      </UButton>
    </div>
  </div>
</template>
