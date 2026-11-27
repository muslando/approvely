<script setup lang="ts">
import type { FetchError } from 'ofetch'
import type { ContentDetail, InfoDraft, NamedRef, Status } from '~/types/api'
import type { AnchoredNote } from '~/utils/revisionNote'

/**
 * One content, both sides of the approval (spec: detay-v1 / musteri-v4).
 * Workflow buttons come from the server's allowed_actions; after any transition
 * (or a 422 because someone else moved it) the detail is reloaded and `changed` fires.
 */
const props = defineProps<{ id: number, mode: 'am' | 'client' }>()
const emit = defineEmits<{ changed: [status?: Status] }>()

const { request } = useApi()
const toast = useToast()
const nav = useNavCounts()
const isAm = computed(() => props.mode === 'am')

const { data: content, error, refresh, status: loadStatus } = await useAsyncData(
  () => `approval-${props.id}`,
  () => request<ContentDetail>(`/api/contents/${props.id}`),
)
const dimmed = useSlowPending(loadStatus)
// Assignee options: the session-wide list, loaded without blocking the page.
const { items: managers, load: loadManagers } = useAccountManagers()
if (isAm.value) onMounted(() => { loadManagers().catch(() => {}) })

// ---- local state, reset whenever we switch content
const tab = ref<'text' | 'preview'>('text')
const editing = ref(false)
const info = ref<InfoDraft>({ title: '', due_date: '', assignee_id: 0 })
const body = ref('')
const brief = ref('')
const notes = ref<AnchoredNote[]>([])
const general = ref('')
const focusNote = ref<number | null>(null)
const suggestion = ref<{ body: string, label: string } | null>(null)
const busy = ref<string | null>(null)
const justApprovedId = ref<number | null>(null)
const notesPanel = ref<{ focusGeneral: () => void }>()
const imagePrompt = ref('')
const preview = ref<{ generate: () => Promise<void> }>()
const mobile = useIsMobile()
const notesSheet = ref(false) // mobile: the notes panel lives in a bottom sheet

/** "Burada oluştur" in the prompt box: show the preview and generate there. */
async function generateInPreview() {
  tab.value = 'preview'
  await nextTick()
  preview.value?.generate()
}

function resetLocal() {
  const c = content.value
  editing.value = false
  suggestion.value = null
  if (!c) return
  info.value = { title: c.title, due_date: c.due_date, assignee_id: c.assignee?.id ?? 0 }
  body.value = c.body ?? ''
  brief.value = c.brief ?? ''
}
// Selecting a sentence adds a note; on mobile show it in the sheet right away.
watch(focusNote, id => { if (id != null && mobile.value) notesSheet.value = true })
watch(() => props.id, () => { notesSheet.value = false; justApprovedId.value = null; notes.value = []; general.value = ''; imagePrompt.value = ''; tab.value = 'text' })

// ---- derived
const canEdit = computed(() => isAm.value && !!content.value?.is_editable)

// open straight into the editor when there's nothing to read yet (Vazgeç still closes it)
watch(content, () => {
  resetLocal()
  if (canEdit.value && !content.value?.body) editing.value = true
}, { immediate: true })

const awaitingMe = computed(() => !isAm.value && content.value?.status === 'in_review')
const actions = computed(() => [...(content.value?.allowed_actions ?? [])]
  .sort((a, b) => (ACTION_LABELS[a.action]?.order ?? 1) - (ACTION_LABELS[b.action]?.order ?? 1)))
const lastRevision = computed(() => content.value?.transitions.find(t => t.to === 'revision_requested' && t.note) ?? null)
const snapshots = computed(() => {
  const map = new Map<number, string>()
  for (const t of [...(content.value?.transitions ?? [])].reverse()) if (t.to === 'in_review' && t.body_snapshot != null) map.set(t.version, t.body_snapshot)
  return [...map.entries()].sort((a, b) => a[0] - b[0])
})
const hasDiff = computed(() => snapshots.value.length >= 2 || (isAm.value && snapshots.value.length === 1 && snapshots.value[0]![1] !== (content.value?.body ?? '')))
const changeSummary = computed(() => {
  const s = snapshots.value
  if (s.length < 2) return null
  const [pv, pb] = s.at(-2)!
  const [cv, cb] = s.at(-1)!
  return { from: pv, to: cv, sameText: pb === cb, ...diffStats(wordDiff(pb, cb)) }
})

const PILL: Record<Status, string> = {
  draft: 'bg-side text-ink-2',
  in_review: 'bg-[#FFF1E6] text-[#9a3412]',
  revision_requested: 'bg-flame-50 text-flame-500',
  approved: 'bg-[#eff6ff] text-[#1d4ed8]',
  published: 'bg-[#f0fdf4] text-[#15803d]',
}
const pillLabel = computed(() => (awaitingMe.value ? 'Onayını bekliyor' : STATUS_META[content.value!.status].label))

// ---- server calls
async function after(updated?: ContentDetail) {
  if (updated) content.value = updated
  else await refresh()
  emit('changed', content.value?.status)
  nav.refresh().catch(() => {})
}

async function transition(action: string, to: Status, note?: string) {
  if (action === 'request_revision' && note === undefined) {
    tab.value = 'text'
    if (mobile.value) notesSheet.value = true
    else notesPanel.value?.focusGeneral()
    return
  }
  if (action === 'request_revision') notesSheet.value = false
  if (busy.value) return
  busy.value = action === 'approve' ? 'confirming-approval' : action
  try {
    if (action === 'approve') {
      const id = props.id
      const accepted = await confirm({
        title: 'İçeriği onaylıyor musun?',
        description: `“${content.value?.title}” için onay vereceksin. Ardından ajans bu içeriği yayımlayabilir.`,
        confirmLabel: 'İçeriği onayla',
        tone: 'neutral',
      })
      if (!accepted || id !== props.id) return
      busy.value = action
    }
    if (editing.value && !(await save(true))) return
    const updated = await request<ContentDetail>(`/api/contents/${props.id}/transitions`, { method: 'POST', body: { to, note: note || null } })
    if (action === 'approve' && updated.id === props.id) justApprovedId.value = updated.id
    notes.value = []
    general.value = ''
    toast.add({ title: updated.status_label, color: 'success' })
    await after(updated)
  }
  catch {
    await after() // 422: someone else already moved it → show the current state
  }
  finally { busy.value = null }
}

async function save(silent = false, patch?: Record<string, unknown>): Promise<boolean> {
  busy.value ??= 'save'
  try {
    const updated = await request<ContentDetail>(`/api/contents/${props.id}`, {
      method: 'PATCH',
      body: patch ?? { ...info.value, body: body.value, brief: brief.value || null },
    })
    if (!silent) toast.add({ title: 'Kaydedildi', color: 'success' })
    content.value = updated
    return true
  }
  catch (e) {
    if ((e as FetchError).statusCode === 422) await after()
    return false
  }
  finally { if (busy.value === 'save') busy.value = null }
}

async function ai(kind: 'revise' | 'draft') {
  busy.value = `ai-${kind}`
  try {
    const res = kind === 'revise'
      ? await request<{ body: string }>(`/api/contents/${props.id}/ai/revise`, { method: 'POST', body: { body: content.value!.body ?? '' } })
      : await request<{ body: string }>('/api/ai/draft', { method: 'POST', body: { type: content.value!.type, brief: brief.value, tone: content.value!.tone, title: info.value.title } })
    suggestion.value = { body: res.body, label: kind === 'revise' ? 'notu uyguladı · kaydedilmedi' : 'brief\'ten yazıldı · kaydedilmedi' }
    editing.value = false
    tab.value = 'text'
  }
  catch { /* toast shown by useApi */ }
  finally { busy.value = null }
}

async function applySuggestion() {
  if (!suggestion.value) return
  busy.value = 'apply'
  if (await save(true, { body: suggestion.value.body })) toast.add({ title: 'Öneri uygulandı', color: 'success' })
  busy.value = null
}
function editSuggestion() {
  if (!suggestion.value) return
  body.value = suggestion.value.body
  suggestion.value = null
  editing.value = true
}

const confirm = useConfirm()
async function remove() {
  if (!(await confirm({ title: 'Taslak silinsin mi?', description: `“${content.value?.title}” kalıcı olarak silinecek. Bu işlem geri alınamaz.`, confirmLabel: 'Sil' }))) return
  try {
    await request(`/api/contents/${props.id}`, { method: 'DELETE' })
    toast.add({ title: 'Taslak silindi', color: 'success' })
    nav.refresh().catch(() => {})
    await navigateTo('/contents')
  }
  catch { /* toast shown by useApi */ }
}
</script>

<template>
  <div v-if="error && !content" class="px-6 py-10">
    <BaseEmpty icon="i-hugeicons-file-not-found" title="İçerik bulunamadı" description="Silinmiş olabilir ya da erişiminiz yok." />
  </div>

  <article v-else-if="content" class="@container px-5 pt-5 pb-10 max-lg:pb-0 sm:px-8 lg:px-[34px] lg:pt-6" :class="['transition-opacity duration-200', dimmed && 'opacity-60']">
    <!-- head -->
    <header>
      <span class="inline-flex items-center gap-[7px] rounded-full px-2.5 py-1 text-xs font-medium" :class="PILL[content.status]">
        <span class="size-[7px] rounded-full" :style="{ background: STATUS_META[content.status].hex }" />{{ pillLabel }}
      </span>
      <h1 class="mt-3 text-[28px] leading-[1.1] font-bold tracking-[-0.03em] text-balance text-ink sm:text-[34px]">{{ content.title }}</h1>
      <div class="mt-3.5 flex flex-wrap gap-2">
        <BaseChip v-if="isAm" :avatar="!!content.customer"><BaseCustomerMark v-if="content.customer" :id="content.customer.id" :size="18" />{{ content.customer?.name }}</BaseChip>
        <BaseChip><BaseChannelIcon :type="content.type" :size="14" label /></BaseChip>
        <BaseChip v-if="content.version">v{{ content.version }}</BaseChip>
        <BaseChip :tone="content.is_overdue ? 'danger' : 'default'">
          {{ isAm ? 'Teslim' : 'Yayın' }} {{ formatDate(content.due_date) }}<template v-if="content.is_overdue"> · {{ dueLabel(content.due_date, true) }}</template>
        </BaseChip>
        <BaseChip avatar><BaseAvatar :name="content.assignee?.name" :src="content.assignee?.avatar_url" :size="18" />{{ content.assignee?.name }}<template v-if="!isAm"> · ajans</template></BaseChip>
      </div>
    </header>

    <!-- actions -->
    <div class="mt-5 flex flex-wrap items-center gap-2 border-b border-line-2 pb-5 max-lg:gap-2.5 lg:mt-[22px] lg:pb-[22px]" :class="!isAm && !changeSummary && 'max-lg:hidden'">
      <template v-if="isAm">
        <UButton
          v-if="canEdit && content.status === 'revision_requested' && lastRevision"
          color="primary"
          icon="i-hugeicons-ai-magic"
          :loading="busy === 'ai-revise'"
          :disabled="!!busy"
          @click="ai('revise')"
        >
          Notu AI ile uygula
        </UButton>
        <UButton v-if="canEdit" variant="outline" icon="i-hugeicons-edit-02" :disabled="editing" @click="editing = true; tab = 'text'">Metni düzenle</UButton>
        <UButton v-if="content.status === 'draft'" color="error" variant="ghost" icon="i-hugeicons-delete-02" @click="remove">Sil</UButton>
        <span v-if="content.status === 'in_review'" class="inline-flex items-center gap-1.5 text-[13px] text-muted">
          <UIcon name="i-hugeicons-hourglass" class="size-4 text-flame-400" />Müşteri onayında, {{ waitingFor(content.updated_at) }}
        </span>
      </template>
      <span v-else-if="changeSummary" class="flex flex-wrap gap-x-2 text-[12.5px] text-muted">
        <span v-if="changeSummary.sameText">v{{ changeSummary.to }} · Önceki sürümle aynı metin.</span>
        <template v-else>
          <span>v{{ changeSummary.from }} → v{{ changeSummary.to }}:</span>
          <b class="font-medium text-[#15803d]">+{{ changeSummary.added }} kelime</b>
          <span class="text-[#b91c1c]">−{{ changeSummary.removed }} kelime</span>
        </template>
      </span>

      <div class="ml-auto flex flex-wrap gap-2 max-lg:hidden">
        <slot v-if="content.status === 'approved' && justApprovedId === content.id" name="after-approval" />
        <UButton
          v-for="a in actions"
          :key="a.action"
          :variant="ACTION_LABELS[a.action]?.variant ?? 'solid'"
          :icon="ACTION_LABELS[a.action]?.icon"
          :loading="busy === a.action"
          :disabled="!!busy && busy !== a.action"
          @click="transition(a.action, a.to)"
        >
          {{ ACTION_LABELS[a.action]?.label ?? a.action }}
        </UButton>
      </div>
    </div>

    <!-- Two columns only when the detail itself is wide enough (tablet landscape squeezes it next to sidebar + queue). -->
    <div class="mt-6 grid items-start gap-4 lg:@3xl:grid-cols-[minmax(0,1fr)_280px]">
      <!-- main -->
      <div class="flex min-w-0 flex-col gap-4">
        <section v-if="isAm && content.status === 'revision_requested' && lastRevision" class="rounded-[14px] border border-[#fde0cc] bg-flame-50 px-[18px] py-4">
          <div class="flex items-center gap-2.5">
            <BaseAvatar :name="lastRevision.user?.name" :src="lastRevision.user?.avatar_url" tone="client" :size="24" class="rounded-full ring-2 ring-white" />
            <p class="text-xs text-muted">
              <b class="text-[13px] font-semibold text-ink">{{ lastRevision.user?.name }}</b>
              · {{ content.customer?.name }} · {{ formatDateTime(lastRevision.created_at) }} · v{{ lastRevision.version }} için
            </p>
          </div>
          <p class="mt-2.5 text-[15px] leading-[1.55] whitespace-pre-line text-pretty text-[#5c2a0e]">{{ lastRevision.note }}</p>
        </section>

        <ApprovalAiSuggestion
          v-if="suggestion"
          :current="content.body ?? ''"
          :body="suggestion.body"
          :label="suggestion.label"
          :busy="busy === 'apply'"
          @apply="applySuggestion"
          @edit="editSuggestion"
          @discard="suggestion = null"
        />

        <BaseCard>
          <template #header>
            <BaseSegmented
              v-model="tab"
              label="Görünüm"
              :options="[{ value: 'text', label: 'Metin', icon: 'i-hugeicons-text-align-left' }, { value: 'preview', label: 'Önizleme', icon: 'i-hugeicons-view' }]"
            />
            <span class="text-right text-xs text-muted max-lg:w-full max-lg:text-left">
              <template v-if="tab === 'preview'">{{ channel(content.type).label }} önizlemesi</template>
              <template v-else-if="awaitingMe">Değişiklik istediğin cümleyi seç</template>
              <UTooltip v-else-if="isAm && content.version && !content.is_editable" text="Onaya gönderildi; metin ve görsel yalnızca revizyonda değişir">
                <span class="inline-flex items-center gap-1 tabular-nums" aria-label="Kilitli sürüm">
                  <UIcon name="i-hugeicons-square-lock-02" class="size-3.5" />v{{ content.version }}
                </span>
              </UTooltip>
              <template v-else-if="isAm && content.version">v{{ content.version }}</template>
            </span>
          </template>

          <ApprovalPreview
            v-if="tab === 'preview'"
            :type="content.type"
            :title="editing ? info.title : content.title"
            :body="editing ? body : (content.body ?? '')"
            :customer="content.customer?.name"
            :due="content.due_date"
            ref="preview"
            :ai="canEdit"
            :brief="brief"
            :tone="content.tone"
            :image-prompt="imagePrompt"
            :content-id="content.id"
            :saved-image="content.image_url"
            @saved="c => content = c"
          />
          <div v-else-if="editing" class="space-y-3">
            <div v-if="content.status === 'draft'" class="flex items-end gap-2 @max-xl:flex-col @max-xl:items-start @max-xl:gap-2.5">
              <UFormField label="Brief" size="sm" class="flex-1 @max-xl:w-full">
                <UTextarea v-model="brief" :rows="1" autoresize size="md" placeholder="Ne anlatılmalı?" class="w-full" />
              </UFormField>
              <UButton variant="outline" icon="i-hugeicons-ai-magic" class="max-lg:@max-xl:w-full max-lg:@max-xl:justify-center" :disabled="!brief.trim()" :loading="busy === 'ai-draft'" @click="ai('draft')">AI ile yaz</UButton>
            </div>
            <UTextarea v-model="body" :rows="10" autoresize class="w-full" :ui="{ base: 'text-[15px] leading-[1.7]' }" placeholder="İçerik metni…" />
            <ComposeImagePrompt :key="content.id" :type="content.type" :brief="brief" :body="body" :title="info.title" :tone="content.tone" :note="lastRevision?.note" v-model="imagePrompt" @generate="generateInPreview" />
            <div class="flex justify-end gap-2">
              <UButton variant="ghost" @click="resetLocal">Vazgeç</UButton>
              <UButton :loading="busy === 'save'" @click="save().then(ok => ok && (editing = false))">Kaydet</UButton>
            </div>
          </div>
          <template v-else>
            <p v-if="!isAm && content.brief" class="mb-4 border-b border-line-2 pb-3 text-[13px] text-muted"><b class="font-medium text-ink-2">Brief:</b> {{ content.brief }}</p>
            <ApprovalReviewText
              v-if="content.body"
              v-model:notes="notes"
              :text="content.body"
              :annotatable="awaitingMe"
              @added="id => focusNote = id"
            />
            <p v-else class="text-[15px] text-faint">Henüz metin yok.<template v-if="canEdit"> “Metni düzenle” ile yazın ya da brief'ten AI ile üretin.</template></p>
          </template>
        </BaseCard>

        <BaseCard v-if="hasDiff && (isAm || !changeSummary?.sameText)" :title="isAm ? 'Sürümler' : 'Önceki sürümden farklar'" class="bg-[#FCFCFB]">
          <ApprovalVersionDiff :transitions="content.transitions" :current-body="content.body ?? ''" />
        </BaseCard>
      </div>

      <!-- side -->
      <aside class="flex flex-col gap-4">
        <ApprovalNotesPanel
          v-if="awaitingMe && !mobile"
          ref="notesPanel"
          v-model:notes="notes"
          v-model:general="general"
          :focus-id="focusNote"
          :busy="busy === 'request_revision'"
          @submit="n => transition('request_revision', 'revision_requested', n)"
        />
        <ApprovalInfo v-if="isAm" v-model:draft="info" :content="content" :mode="mode" :editing="editing" :managers="managers ?? []" />
        <BaseCard title="Geçmiş" :meta="`${content.transitions.length} kayıt`">
          <ApprovalTimeline :items="content.transitions" />
        </BaseCard>
      </aside>
    </div>

    <!-- Mobile: workflow actions pinned to the bottom of the screen, thumb-sized. -->
    <div
      v-if="actions.length || (content.status === 'approved' && justApprovedId === content.id)"
      class="sticky bottom-0 z-10 -mx-5 mt-6 flex gap-3 border-t border-line-2 bg-white/95 px-5 py-3 backdrop-blur-md sm:-mx-8 sm:px-8 lg:hidden"
    >
      <slot v-if="content.status === 'approved' && justApprovedId === content.id" name="after-approval" />
      <UButton
        v-for="a in actions"
        :key="a.action"
        size="xl"
        class="h-12 flex-1"
        :variant="ACTION_LABELS[a.action]?.variant ?? 'solid'"
        :icon="ACTION_LABELS[a.action]?.icon"
        :loading="busy === a.action"
        :disabled="!!busy && busy !== a.action"
        @click="transition(a.action, a.to)"
      >
        {{ ACTION_LABELS[a.action]?.label ?? a.action }}
      </UButton>
    </div>
    <div v-else class="h-10 lg:hidden" />

    <UDrawer v-if="awaitingMe && mobile" v-model:open="notesSheet" title="Revizyon notların" :ui="{ content: 'max-h-[88svh]' }">
      <template #content>
        <div class="overflow-y-auto px-4 pt-2 pb-[calc(env(safe-area-inset-bottom)+16px)]">
          <ApprovalNotesPanel
            v-model:notes="notes"
            v-model:general="general"
            :focus-id="focusNote"
            :busy="busy === 'request_revision'"
            class="ring-0!"
            @submit="n => transition('request_revision', 'revision_requested', n)"
          />
        </div>
      </template>
    </UDrawer>
  </article>
</template>
