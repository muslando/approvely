<script setup lang="ts">
import type { FetchError } from 'ofetch'
import type { ContentDetail, Ref as NamedRef, Status, User } from '~/types/api'
import type { AnchoredNote } from '~/utils/revisionNote'
import { apiErrorMessage } from '~/composables/useApi'

const route = useRoute()
const id = computed(() => Number(route.params.id))
const user = useSanctumUser<User>()
const isAm = computed(() => user.value?.role === 'account_manager')
const { request } = useApi()
const toast = useToast()

const { data: content, error, refresh } = await useAsyncData(
  () => `content-${id.value}`,
  () => request<ContentDetail>(`/api/contents/${id.value}`),
)
if (error.value) {
  const status = (error.value as unknown as FetchError)?.statusCode ?? 404
  throw createError({ statusCode: status === 403 ? 403 : 404, statusMessage: 'İçerik bulunamadı.', fatal: true })
}
useHead({ title: () => `${content.value?.title ?? 'İçerik'} · Approvely` })

const { data: managers } = await useAsyncData('managers-options', () =>
  isAm.value ? request<NamedRef[]>('/api/account-managers') : Promise.resolve([] as NamedRef[]),
)

// ---- editing (AM, editable states only; server enforces the lock too)
const draft = reactive({ title: '', brief: '', tone: '', body: '', due_date: '', assignee_id: 0 })
function resetDraft() {
  const c = content.value
  if (!c) return
  Object.assign(draft, { title: c.title, brief: c.brief ?? '', tone: c.tone ?? '', body: c.body ?? '', due_date: c.due_date, assignee_id: c.assignee?.id ?? 0 })
}
watch(content, resetDraft, { immediate: true })

const canEdit = computed(() => isAm.value && !!content.value?.is_editable)
const dirty = computed(() => {
  const c = content.value
  if (!c) return false
  return draft.title !== c.title || draft.brief !== (c.brief ?? '') || draft.tone !== (c.tone ?? '')
    || draft.body !== (c.body ?? '') || draft.due_date !== c.due_date || draft.assignee_id !== (c.assignee?.id ?? 0)
})

const saving = ref(false)
async function save(silent = false) {
  saving.value = true
  try {
    content.value = await request<ContentDetail>(`/api/contents/${id.value}`, { method: 'PATCH', body: { ...draft } })
    if (!silent) toast.add({ title: 'Kaydedildi', color: 'success' })
    return true
  }
  catch (e) {
    if ((e as FetchError).statusCode === 422) await refresh()
    else toast.add({ title: apiErrorMessage(e), color: 'error' })
    return false
  }
  finally { saving.value = false }
}

// ---- transitions (buttons come from allowed_actions)
const busy = ref<string | null>(null)
const actions = computed(() => [...(content.value?.allowed_actions ?? [])]
  .sort((a, b) => (ACTION_LABELS[a.action]?.order ?? 1) - (ACTION_LABELS[b.action]?.order ?? 1)))

async function transition(action: string, to: Status, note?: string) {
  if (action === 'request_revision' && note === undefined) {
    revising.value = true
    tab.value = 'text'
    return
  }
  busy.value = action
  try {
    if (dirty.value && canEdit.value && !(await save(true))) return
    content.value = await request<ContentDetail>(`/api/contents/${id.value}/transitions`, { method: 'POST', body: { to, note: note || null } })
    revising.value = false
    notes.value = []
    generalNote.value = ''
    toast.add({ title: ACTION_LABELS[action]?.label ? `${content.value.status_label}` : 'Durum güncellendi', color: 'success' })
  }
  catch {
    await refresh() // 422: someone else already moved it → show current state
  }
  finally { busy.value = null }
}

// ---- passage-anchored revision (client)
const awaitingMe = computed(() => !isAm.value && content.value?.status === 'in_review')
const revising = ref(false)
const notes = ref<AnchoredNote[]>([])
const generalNote = ref('')
const focusNote = ref<number | null>(null)
function onNoteAdded(nid: number) {
  revising.value = true
  focusNote.value = nid
}

// ---- delete (AM, drafts only)
async function remove() {
  if (!confirm('Bu taslak silinsin mi?')) return
  try {
    await request(`/api/contents/${id.value}`, { method: 'DELETE' })
    toast.add({ title: 'Taslak silindi', color: 'success' })
    await navigateTo('/contents')
  }
  catch { /* toast shown by useApi */ }
}

// ---- AI
const suggestion = ref<{ title: string | null, body: string } | null>(null)
const aiBusy = ref<'draft' | 'revise' | null>(null)
const lastRevisionNote = computed(() => content.value?.transitions.find(t => t.to === 'revision_requested' && t.note)?.note ?? null)

async function aiDraft() {
  if (!draft.brief.trim()) return toast.add({ title: 'Önce brief yazın.', color: 'warning' })
  aiBusy.value = 'draft'
  try {
    suggestion.value = await request('/api/ai/draft', { method: 'POST', body: { type: content.value!.type, brief: draft.brief, tone: draft.tone || null, title: draft.title || null } })
  }
  catch { /* toast shown by useApi */ }
  finally { aiBusy.value = null }
}
async function aiRevise() {
  aiBusy.value = 'revise'
  try {
    suggestion.value = await request(`/api/contents/${id.value}/ai/revise`, { method: 'POST', body: { body: draft.body } })
  }
  catch { /* toast shown by useApi */ }
  finally { aiBusy.value = null }
}
function applySuggestion() {
  if (!suggestion.value) return
  draft.body = suggestion.value.body
  suggestion.value = null
  toast.add({ title: 'Öneri metne uygulandı. Kaydetmeyi unutmayın.', color: 'info' })
}

// ---- tabs, meta
const tab = ref<'text' | 'changes'>('text')
const snapshotCount = computed(() => new Set(content.value?.transitions.filter(t => t.to === 'in_review' && t.body_snapshot != null).map(t => t.version)).size)
const enteredStatusAt = computed(() => content.value?.transitions.find(t => t.to === content.value?.status)?.created_at ?? content.value?.updated_at)
const managerItems = computed(() => (managers.value ?? []).map(m => ({ label: m.name, value: m.id })))
</script>

<template>
  <UDashboardPanel v-if="content" id="content-detail">
    <template #header>
      <TopBar :crumbs="[{ label: 'İçerikler', to: '/contents' }, { label: content.title }]" />
    </template>

    <template #body>
      <PageTitle :title="content.title">
        <template #description>
          <span class="flex flex-wrap items-center gap-1.5 text-[13px]">
            <StatusBadge :status="content.status" :overdue="content.is_overdue" />
            <span class="chip">{{ content.customer?.name }}</span>
            <span class="chip"><UIcon :name="typeIcon(content.type)" class="size-3.5" />{{ content.type_label }}</span>
            <span class="chip" :class="content.is_overdue ? 'text-red-600' : ''"><UIcon name="i-hugeicons-calendar-03" class="size-3.5" />{{ formatDate(content.due_date) }}</span>
          </span>
        </template>

        <template #actions>
          <UButton v-if="isAm && content.status === 'draft'" variant="outline" icon="i-hugeicons-delete-02" @click="remove">Sil</UButton>
          <UButton v-if="canEdit" variant="outline" icon="i-hugeicons-floppy-disk" :disabled="!dirty" :loading="saving" @click="save()">Kaydet</UButton>
          <UButton
            v-for="a in actions"
            :key="a.action"
            :variant="ACTION_LABELS[a.action]?.variant ?? 'solid'"
            :icon="ACTION_LABELS[a.action]?.icon"
            :loading="busy === a.action"
            :disabled="!!busy || (a.action === 'request_revision' && revising)"
            @click="transition(a.action, a.to)"
          >
            {{ ACTION_LABELS[a.action]?.label ?? a.action }}
          </UButton>
        </template>

        <template #toolbar>
          <Segmented
            v-model="tab"
            label="Bölüm"
            :items="[{ label: 'Metin', value: 'text', icon: 'i-hugeicons-note-01' }, { label: 'Değişiklikler', value: 'changes', icon: 'i-hugeicons-git-compare', count: snapshotCount }]"
          />
          <span class="flex items-center gap-1.5 text-[13px] text-stone-500">
            <template v-if="content.status === 'in_review'">
              <UIcon name="i-hugeicons-hourglass" class="size-4 text-brand-600" />
              <span>{{ isAm ? 'Müşteride' : 'Onayınızda' }} <b class="font-medium text-ink">{{ waitingFor(enteredStatusAt!) }}</b></span>
            </template>
            <template v-else-if="!content.is_editable && content.version">
              <UIcon name="i-hugeicons-square-lock-02" class="size-4" /> v{{ content.version }} kilitli
            </template>
            <template v-else-if="content.version">v{{ content.version }}</template>
          </span>
        </template>
      </PageTitle>

      <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <!-- main -->
        <div class="min-w-0 space-y-4">
          <template v-if="tab === 'text'">
            <div v-if="isAm && content.status === 'revision_requested' && lastRevisionNote" class="surface p-5">
              <div class="flex items-center gap-2">
                <UIcon name="i-hugeicons-arrow-turn-backward" class="size-[18px] text-rose-600" />
                <h2 class="text-[15px] font-semibold text-ink">Müşteri revizyon istedi</h2>
                <UButton v-if="canEdit" class="ml-auto" variant="outline" size="xs" icon="i-hugeicons-ai-magic" :loading="aiBusy === 'revise'" @click="aiRevise">AI ile uygula</UButton>
              </div>
              <p class="mt-3 border-l-2 border-rose-300 pl-3 text-[14px] leading-relaxed whitespace-pre-line text-pretty text-stone-700">{{ lastRevisionNote }}</p>
            </div>

            <div v-if="canEdit" class="surface p-5">
              <div class="flex items-center gap-2">
                <h2 class="text-[15px] font-semibold text-ink">Brief</h2>
                <UButton class="ml-auto" variant="outline" size="xs" icon="i-hugeicons-ai-magic" :loading="aiBusy === 'draft'" @click="aiDraft">Taslak üret</UButton>
              </div>
              <UTextarea v-model="draft.brief" :rows="2" autoresize variant="none" class="mt-2 w-full" :ui="{ base: 'px-0 text-[14px]' }" placeholder="Brief yok" />
              <UInput v-model="draft.tone" placeholder="Ton (ör. samimi)" class="mt-2 w-56" />
            </div>

            <AiSuggestion v-if="suggestion" :title="suggestion.title" :body="suggestion.body" @apply="applySuggestion" @discard="suggestion = null" />

            <div class="surface p-5 sm:p-6">
              <template v-if="canEdit">
                <UInput v-model="draft.title" placeholder="Başlık" class="w-full" />
                <UTextarea v-model="draft.body" :rows="12" autoresize class="mt-3 w-full" :ui="{ base: 'text-[15px] leading-relaxed' }" placeholder="İçerik metni…" />
              </template>
              <template v-else>
                <div v-if="!isAm && content.brief" class="mb-5 border-b border-stone-100 pb-4 text-[13px] text-stone-500">
                  <span class="font-medium text-stone-700">Brief:</span> {{ content.brief }}
                </div>
                <ReviewText
                  v-model:notes="notes"
                  :text="content.body || '—'"
                  :annotatable="awaitingMe"
                  large
                  @added="onNoteAdded"
                />
              </template>
            </div>
          </template>

          <div v-else class="surface overflow-hidden">
            <VersionDiff :transitions="content.transitions" :current-body="content.body ?? ''" :current-version="content.version" />
          </div>
        </div>

        <!-- side -->
        <aside class="space-y-4 lg:sticky lg:top-0">
          <section v-if="awaitingMe" class="surface p-4">
            <div class="mb-3 flex items-center gap-2">
              <UIcon name="i-hugeicons-comment-01" class="size-[18px] text-stone-500" />
              <h2 class="text-[15px] font-semibold text-ink">Revizyon notları</h2>
              <span v-if="notes.length" class="ml-auto grid h-5 min-w-5 place-items-center rounded-md bg-brand-500 px-1 text-[11px] font-semibold text-white tabular-nums">{{ notes.length }}</span>
            </div>
            <RevisionComposer
              v-if="revising || notes.length"
              v-model:notes="notes"
              v-model:general="generalNote"
              :focus-id="focusNote"
              :busy="busy === 'request_revision'"
              @submit="n => transition('request_revision', 'revision_requested', n)"
              @cancel="revising = false; notes = []; generalNote = ''"
            />
            <p v-else class="text-[13px] text-pretty text-stone-500">
              Bir değişiklik isterseniz metinde ilgili bölümü seçip not ekleyin; notlar seçtiğiniz cümleyle birlikte ajansa gider.
            </p>
          </section>

          <section class="surface">
            <h2 class="px-4 pt-4 text-[15px] font-semibold text-ink">Bilgiler</h2>
            <dl class="mt-2 divide-y divide-stone-100 text-[13px]">
              <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                <dt class="text-stone-500">Müşteri</dt><dd class="truncate font-medium text-ink">{{ content.customer?.name }}</dd>
              </div>
              <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                <dt class="text-stone-500">Tür</dt><dd class="text-ink">{{ content.type_label }}</dd>
              </div>
              <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                <dt class="text-stone-500">Teslim</dt>
                <dd v-if="canEdit"><UInput v-model="draft.due_date" type="date" size="xs" class="w-36" /></dd>
                <dd v-else :class="content.is_overdue ? 'font-medium text-red-600' : 'text-ink'">{{ dueLabel(content.due_date, content.is_overdue) }}</dd>
              </div>
              <div v-if="isAm" class="flex items-center justify-between gap-3 px-4 py-2.5">
                <dt class="text-stone-500">Sorumlu</dt>
                <dd v-if="canEdit"><USelect v-model="draft.assignee_id" :items="managerItems" size="xs" class="w-36" /></dd>
                <dd v-else class="flex items-center gap-1.5 text-ink"><InitialsAvatar :name="content.assignee?.name" size="xs" />{{ content.assignee?.name }}</dd>
              </div>
              <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                <dt class="text-stone-500">Sürüm</dt><dd class="text-ink tabular-nums">{{ content.version ? `v${content.version}` : 'Henüz gönderilmedi' }}</dd>
              </div>
            </dl>
          </section>

          <section class="surface p-4">
            <h2 class="mb-4 text-[15px] font-semibold text-ink">Geçmiş</h2>
            <TransitionTimeline :items="content.transitions" />
          </section>
        </aside>
      </div>
    </template>
  </UDashboardPanel>
</template>
