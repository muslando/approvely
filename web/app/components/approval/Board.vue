<script setup lang="ts">
import type { Content, ContentDetail, Status } from '~/types/api'

/**
 * Status lanes with rule-aware drag & drop.
 * A card can only be dropped on a lane listed in its server-provided allowed_actions,
 * so the board never offers a move the workflow would reject. The move is optimistic:
 * the card jumps lanes at once and snaps back if the server refuses (useApi toasts the reason).
 * Dropping on "revision requested" asks for the note first (the server requires one).
 * Native HTML5 DnD: desktop only; on touch the cards stay plain links to the detail.
 */
const props = defineProps<{ items: Content[], columns: Status[] }>()
const emit = defineEmits<{ changed: [] }>()

const { request } = useApi()
const toast = useToast()
const nav = useNavCounts()

// Optimistic lane per content id while a move is in flight / until the parent refreshes.
const moved = ref<Record<number, Status>>({})
watch(() => props.items, () => { moved.value = {} })

const laneOf = (c: Content) => moved.value[c.id] ?? c.status
const byStatus = computed(() => Object.fromEntries(props.columns.map(s => [s, props.items.filter(c => laneOf(c) === s)])) as Record<Status, Content[]>)
const firstLine = (note?: string | null) => note?.split('\n').map(l => l.trim()).find(Boolean) ?? ''

const dragging = ref<Content | null>(null)
const over = ref<Status | null>(null)
const pending = ref<number | null>(null)

const targetsOf = (c: Content) => (moved.value[c.id] ? [] : c.allowed_actions.map(a => a.to))
const canDrag = (c: Content) => targetsOf(c).length > 0 && pending.value !== c.id
const canDrop = (s: Status) => !!dragging.value && targetsOf(dragging.value).includes(s)

function onDragStart(e: DragEvent, c: Content) {
  dragging.value = c
  e.dataTransfer?.setData('text/plain', String(c.id))
  if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move'
}
function onDragEnd() {
  dragging.value = null
  over.value = null
}
function onDragOver(e: DragEvent, s: Status) {
  if (!canDrop(s)) return
  e.preventDefault()
  if (e.dataTransfer) e.dataTransfer.dropEffect = 'move'
  over.value = s
}
function onDragLeave(e: DragEvent, s: Status) {
  const next = e.relatedTarget as Node | null
  if (over.value === s && !(e.currentTarget as HTMLElement).contains(next)) over.value = null
}
function onDrop(e: DragEvent, s: Status) {
  e.preventDefault()
  const c = dragging.value
  onDragEnd()
  if (!c || !targetsOf(c).includes(s)) return
  if (s === 'revision_requested') {
    revision.value = { content: c, note: '' }
    return
  }
  move(c, s)
}

async function move(c: Content, to: Status, note?: string) {
  moved.value = { ...moved.value, [c.id]: to }
  pending.value = c.id
  try {
    const updated = await request<ContentDetail>(`/api/contents/${c.id}/transitions`, { method: 'POST', body: { to, note: note || null } })
    toast.add({ title: `${c.title} · ${updated.status_label}`, color: 'success' })
    nav.refresh().catch(() => {})
    emit('changed')
  }
  catch {
    const { [c.id]: _, ...rest } = moved.value
    moved.value = rest
  }
  finally { pending.value = null }
}

// Revision note prompt (drop on "revision requested").
const revision = ref<{ content: Content, note: string } | null>(null)
const revisionOpen = computed({ get: () => !!revision.value, set: (v) => { if (!v) revision.value = null } })
function submitRevision() {
  const r = revision.value
  if (!r || !r.note.trim()) return
  revision.value = null
  move(r.content, 'revision_requested', r.note.trim())
}
</script>

<template>
  <div class="-mx-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
    <div class="grid gap-3" :style="{ gridTemplateColumns: `repeat(${columns.length}, minmax(196px, 1fr))` }">
      <!-- Whole lane (title + cards) sits on one grey surface; grid stretch keeps lanes equal height -->
      <section
        v-for="s in columns"
        :key="s"
        class="flex flex-col rounded-[12px] bg-side p-1.5 transition-opacity duration-150"
        :class="[
          // While dragging: valid lane = dashed outline, hovered valid lane = solid ink, every other lane fades.
          dragging && !canDrop(s) && laneOf(dragging) !== s && 'opacity-50',
          canDrop(s) && '-outline-offset-[1.5px] outline-[1.5px]',
          canDrop(s) && (over === s ? 'outline-solid outline-ink' : 'outline-dashed outline-faint'),
        ]"
        :aria-label="STATUS_META[s].label"
        @dragover="onDragOver($event, s)"
        @dragleave="onDragLeave($event, s)"
        @drop="onDrop($event, s)"
      >
        <h5 class="flex h-8 items-center gap-2 px-2 text-[13px] font-medium text-ink">
          <span class="size-[7px] rounded-full" :style="{ background: STATUS_META[s].hex }" />{{ STATUS_META[s].label }}
          <em class="text-xs font-normal text-faint not-italic tabular-nums">{{ byStatus[s].length }}</em>
        </h5>
        <div class="mt-1 flex min-h-20 flex-1 flex-col gap-1.5">
          <NuxtLink
            v-for="c in byStatus[s]"
            :key="c.id"
            :to="`/contents/${c.id}`"
            :draggable="canDrag(c) ? 'true' : 'false'"
            class="block rounded-[10px] bg-white p-3 shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(0_0_0/0.03)] transition-[box-shadow,opacity] hover:shadow-[0_0_0_1px_var(--color-line),0_2px_6px_rgb(0_0_0/0.06)]"
            :class="[
              canDrag(c) && 'cursor-grab active:cursor-grabbing',
              dragging?.id === c.id && 'opacity-40',
              pending === c.id && 'pointer-events-none opacity-60',
            ]"
            @dragstart="onDragStart($event, c)"
            @dragend="onDragEnd"
          >
            <div class="flex items-start gap-2">
              <b class="line-clamp-2 flex-1 text-[13.5px] leading-[1.35] font-medium break-words text-ink" :title="c.title">{{ c.title }}</b>
              <BaseChannelIcon :type="c.type" :size="15" class="mt-0.5" />
            </div>
            <p v-if="laneOf(c) === 'revision_requested' && firstLine(c.revision_note)" class="mt-1.5 rounded-[8px] bg-side px-2.5 py-1.5 text-xs leading-snug text-stone-600">
              <span class="line-clamp-2">{{ firstLine(c.revision_note) }}</span>
            </p>
            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-muted">
              <span class="truncate">{{ c.customer?.name }}<template v-if="c.version"> · v{{ c.version }}</template></span>
              <span class="shrink-0" :class="c.is_overdue && 'text-late'">{{ formatDate(c.due_date) }}</span>
            </div>
          </NuxtLink>
          <p v-if="!byStatus[s].length" class="px-2 py-3 text-center text-xs text-faint">{{ canDrop(s) ? 'Buraya bırak' : 'Boş' }}</p>
        </div>
      </section>
    </div>

    <UModal v-model:open="revisionOpen" title="Revizyon iste" :description="revision?.content.title" :ui="{ content: 'sm:max-w-[440px] rounded-[14px]' }">
      <template #body>
        <form class="space-y-4" @submit.prevent="submitRevision">
          <UTextarea v-if="revision" v-model="revision.note" :rows="4" autoresize autofocus placeholder="Neyin değişmesini istiyorsun?" class="w-full" />
          <div class="flex justify-end gap-2">
            <UButton variant="outline" @click="revision = null">Vazgeç</UButton>
            <UButton type="submit" color="primary" :disabled="!revision?.note.trim()">Revizyon iste</UButton>
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
