<script setup lang="ts">
import type { FetchError } from 'ofetch'
import type { ContentDetail, Ref as NamedRef, Status, User } from '~/types/api'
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
useHead({ title: () => `${content.value?.title ?? 'İçerik'} · Onay Platformu` })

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
const revisionOpen = ref(false)
const revisionNote = ref('')

async function transition(action: string, to: Status, note?: string) {
  if (action === 'request_revision' && note === undefined) {
    revisionNote.value = ''
    revisionOpen.value = true
    return
  }
  busy.value = action
  try {
    if (dirty.value && canEdit.value && !(await save(true))) return
    content.value = await request<ContentDetail>(`/api/contents/${id.value}/transitions`, { method: 'POST', body: { to, note: note || null } })
    revisionOpen.value = false
    toast.add({ title: `Durum: ${content.value.status_label}`, color: 'success' })
  }
  catch {
    // 422 (e.g. someone else already changed the status) → show the current state
    await refresh()
  }
  finally { busy.value = null }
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
const lastRevisionNote = computed(() =>
  content.value?.transitions.find(t => t.to === 'revision_requested' && t.note)?.note ?? null,
)

async function aiDraft() {
  if (!draft.brief.trim()) return toast.add({ title: 'Önce brief yazın.', color: 'warning' })
  aiBusy.value = 'draft'
  try {
    suggestion.value = await request('/api/ai/draft', {
      method: 'POST',
      body: { type: content.value!.type, brief: draft.brief, tone: draft.tone || null, title: draft.title || null },
    })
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
  toast.add({ title: 'Öneri editöre uygulandı — kaydetmeyi unutmayın.', color: 'info' })
}

const managerItems = computed(() => (managers.value ?? []).map(m => ({ label: m.name, value: m.id })))
const awaitingMe = computed(() => !isAm.value && content.value?.status === 'in_review')
</script>

<template>
  <UDashboardPanel v-if="content" id="content-detail">
    <template #header>
      <UDashboardNavbar :title="content.title" :ui="{ title: 'truncate' }">
        <template #leading>
          <UButton to="/contents" icon="i-lucide-arrow-left" color="neutral" variant="ghost" aria-label="Geri" />
        </template>
        <template #right>
          <StatusBadge :status="content.status" :overdue="content.is_overdue" size="md" />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="mx-auto grid w-full max-w-6xl gap-6 lg:grid-cols-3">
        <!-- main column -->
        <div class="space-y-4 lg:col-span-2">
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-zinc-500">
            <span class="inline-flex items-center gap-1.5"><UIcon :name="typeIcon(content.type)" class="size-4" />{{ content.type_label }}</span>
            <span>·</span>
            <span>{{ content.customer?.name }}</span>
            <span>·</span>
            <span :class="{ 'font-medium text-red-600': content.is_overdue }">Teslim {{ formatDate(content.due_date) }}</span>
            <span v-if="isAm">· Sorumlu: {{ content.assignee?.name }}</span>
          </div>

          <!-- client's revision note (AM sees it with the AI shortcut) -->
          <div v-if="content.status === 'revision_requested' && lastRevisionNote" class="rounded-xl bg-orange-50 p-4 shadow-[0_0_0_1px_rgb(234_88_12/0.2)]">
            <div class="text-xs font-medium uppercase tracking-wide text-orange-700">Müşteri revizyon notu</div>
            <p class="mt-1 text-sm text-orange-950 text-pretty">“{{ lastRevisionNote }}”</p>
            <UButton
              v-if="canEdit"
              class="mt-3"
              size="sm"
              color="neutral"
              icon="i-lucide-sparkles"
              :loading="aiBusy === 'revise'"
              @click="aiRevise"
            >
              Notu AI ile uygula
            </UButton>
          </div>

          <!-- brief -->
          <div class="rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-medium uppercase tracking-wide text-zinc-500">Brief</span>
              <UButton
                v-if="canEdit"
                size="xs"
                color="neutral"
                variant="outline"
                icon="i-lucide-sparkles"
                :loading="aiBusy === 'draft'"
                @click="aiDraft"
              >
                Brief'ten taslak üret
              </UButton>
            </div>
            <template v-if="canEdit">
              <UTextarea v-model="draft.brief" :rows="2" autoresize variant="none" class="mt-1 w-full" :ui="{ base: 'px-0' }" placeholder="Brief yok" />
              <UInput v-model="draft.tone" size="sm" placeholder="Ton (ör. samimi)" class="mt-2 w-56" />
            </template>
            <p v-else class="mt-1 whitespace-pre-line text-sm text-zinc-700 text-pretty">{{ content.brief || '—' }}</p>
          </div>

          <AiSuggestion v-if="suggestion" :title="suggestion.title" :body="suggestion.body" @apply="applySuggestion" @discard="suggestion = null" />

          <!-- body -->
          <div class="rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                {{ awaitingMe ? 'Onayınıza sunulan metin' : 'Metin' }}
              </span>
              <span v-if="!content.is_editable && content.version" class="inline-flex items-center gap-1 text-xs text-zinc-400">
                <UIcon name="i-lucide-lock" class="size-3.5" /> v{{ content.version }} · kilitli
              </span>
            </div>
            <template v-if="canEdit">
              <UInput v-model="draft.title" class="mt-2 w-full" placeholder="Başlık" />
              <UTextarea v-model="draft.body" :rows="10" autoresize class="mt-2 w-full" placeholder="İçerik metni…" />
            </template>
            <p v-else class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-zinc-900 text-pretty">{{ content.body || '—' }}</p>
          </div>

          <!-- actions -->
          <div class="flex flex-wrap items-center gap-2">
            <UButton
              v-if="canEdit"
              color="neutral"
              variant="outline"
              icon="i-lucide-save"
              :disabled="!dirty"
              :loading="saving"
              @click="save()"
            >
              Kaydet
            </UButton>
            <UButton
              v-if="isAm && content.status === 'draft'"
              color="error"
              variant="ghost"
              icon="i-lucide-trash-2"
              @click="remove"
            >
              Sil
            </UButton>
            <div class="ml-auto flex flex-wrap gap-2">
              <UButton
                v-for="a in content.allowed_actions"
                :key="a.action"
                :color="ACTION_LABELS[a.action]?.color ?? 'primary'"
                :variant="ACTION_LABELS[a.action]?.variant ?? 'solid'"
                :icon="ACTION_LABELS[a.action]?.icon"
                :loading="busy === a.action"
                :disabled="!!busy"
                :size="awaitingMe ? 'lg' : 'md'"
                class="active:scale-[0.96] transition-transform"
                @click="transition(a.action, a.to)"
              >
                {{ ACTION_LABELS[a.action]?.label ?? a.action }}
              </UButton>
            </div>
          </div>
          <p v-if="!content.allowed_actions.length && !canEdit" class="text-right text-xs text-zinc-400">
            Bu durumda sizin için yapılacak bir işlem yok.
          </p>
        </div>

        <!-- side column -->
        <aside class="space-y-4">
          <div v-if="canEdit" class="space-y-3 rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
            <UFormField label="Teslim tarihi">
              <UInput v-model="draft.due_date" type="date" class="w-full" />
            </UFormField>
            <UFormField label="Sorumlu">
              <USelect v-model="draft.assignee_id" :items="managerItems" class="w-full" />
            </UFormField>
          </div>

          <div class="rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
            <h3 class="mb-3 text-xs font-medium uppercase tracking-wide text-zinc-500">Geçmiş</h3>
            <TransitionTimeline :items="content.transitions" />
          </div>
        </aside>
      </div>

      <UModal v-model:open="revisionOpen" title="Revizyon iste" description="Ne değişmeli? Not isteğe bağlıdır ama ekibin işini kolaylaştırır.">
        <template #body>
          <UTextarea v-model="revisionNote" :rows="4" autoresize autofocus class="w-full" placeholder="Ör. Daha kısa olsun, kampanya tarihini ekleyin." :maxlength="2000" />
        </template>
        <template #footer>
          <div class="flex w-full justify-end gap-2">
            <UButton color="neutral" variant="ghost" @click="revisionOpen = false">Vazgeç</UButton>
            <UButton color="warning" icon="i-lucide-rotate-ccw" :loading="busy === 'request_revision'" @click="transition('request_revision', 'revision_requested', revisionNote)">
              Revizyon iste
            </UButton>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
