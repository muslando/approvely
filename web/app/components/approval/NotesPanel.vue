<script setup lang="ts">
import type { AnchoredNote } from '~/utils/revisionNote'
const mobile = useIsMobile()

/**
 * Client's revision request: passage-anchored notes + an optional general note.
 * Emits the composed text; the parent performs the transition.
 */
const props = defineProps<{ busy?: boolean, focusId?: number | null }>()
const notes = defineModel<AnchoredNote[]>('notes', { default: () => [] })
const general = defineModel<string>('general', { default: '' })
const emit = defineEmits<{ submit: [note: string] }>()

const composed = computed(() => composeRevisionNote(notes.value, general.value))
const tooLong = computed(() => composed.value.length > NOTE_LIMIT)

const list = ref<HTMLElement>()
watch(() => props.focusId, async (id) => {
  if (!id) return
  await nextTick()
  list.value?.querySelector<HTMLTextAreaElement>(`[data-note="${id}"] textarea`)?.focus()
}, { immediate: true, flush: 'post' })

const generalBox = ref<{ textareaRef?: HTMLTextAreaElement }>()
defineExpose({ focusGeneral: () => generalBox.value?.textareaRef?.focus() })
</script>

<template>
  <BaseCard title="Notların" :meta="notes.length ? `${notes.length} not · henüz gönderilmedi` : undefined">
    <p v-if="!notes.length" class="text-[13px] text-pretty text-muted">
      Değişmesini istediğin bölümü metinde seç, <b class="font-medium text-ink">Not ekle</b>'ye bas. Notlar seçtiğin cümleyle birlikte ajansa gider.
    </p>

    <ol ref="list">
      <li v-for="(n, i) in notes" :key="n.id" :data-note="n.id" class="flex gap-2.5 border-t border-line-2 py-3 first:border-t-0 first:pt-1">
        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md bg-flame-500 text-[11px] font-semibold text-white">{{ i + 1 }}</span>
        <div class="min-w-0 flex-1">
          <div class="flex items-start gap-1">
            <q class="line-clamp-2 flex-1 text-[12.5px] text-muted italic">{{ n.quote }}</q>
            <UButton icon="i-hugeicons-cancel-01" variant="ghost" size="xs" square aria-label="Notu kaldır" class="-mt-1 -mr-1" @click="notes = notes.filter(x => x.id !== n.id)" />
          </div>
          <UTextarea v-model="n.note" :rows="mobile ? 2 : 1" autoresize placeholder="Ne değişmeli?" class="mt-1.5 w-full" />
        </div>
      </li>
    </ol>

    <UTextarea ref="generalBox" v-model="general" :rows="mobile ? 4 : 2" autoresize placeholder="Genel not ekle (isteğe bağlı)…" class="mt-3 w-full" />
    <p v-if="tooLong" class="mt-2 text-xs text-late">Not {{ NOTE_LIMIT }} karakteri aşıyor; kısaltın.</p>

    <UButton
      block
      color="primary"
      class="mt-3"
      icon="i-hugeicons-sent"
      :loading="busy"
      :disabled="tooLong || !composed"
      @click="emit('submit', composed)"
    >
      Revizyon talebini gönder
    </UButton>
  </BaseCard>
</template>
