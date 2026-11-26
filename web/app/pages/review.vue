<script setup lang="ts">
import type { Content, ContentDetail, Paginated, User } from '~/types/api'
import type { AnchoredNote } from '~/utils/revisionNote'

/**
 * Client approval desk: one content at a time, read → decide → next.
 * ←/→ move through the queue; decisions use the same workflow endpoint.
 */
useHead({ title: 'Onay masası · Approvely' })

const user = useSanctumUser<User>()
if (user.value?.role === 'account_manager') await navigateTo('/contents?status=in_review', { replace: true })

const { request } = useApi()
const toast = useToast()

const { data: queueData, refresh: refreshQueue } = await useAsyncData('review-queue', () =>
  request<Paginated<Content>>('/api/contents', { query: { status: 'in_review', per_page: 100 } }))
const queue = computed(() => [...(queueData.value?.data ?? [])].sort((a, b) => a.due_date.localeCompare(b.due_date)))

const index = ref(0)
const decided = ref<{ id: number, title: string, outcome: 'approved' | 'revision_requested' }[]>([])
const currentId = computed(() => queue.value[index.value]?.id)

const { data: current, status } = await useAsyncData(
  () => `review-${currentId.value ?? 'none'}`,
  () => currentId.value ? request<ContentDetail>(`/api/contents/${currentId.value}`) : Promise.resolve(null),
  { watch: [currentId] },
)

const notes = ref<AnchoredNote[]>([])
const general = ref('')
const revising = ref(false)
const focusNote = ref<number | null>(null)
const busy = ref<'approve' | 'request_revision' | null>(null)
watch(currentId, () => { notes.value = []; general.value = ''; revising.value = false })

function go(step: number) {
  const n = queue.value.length
  if (!n) return
  index.value = (index.value + step + n) % n
}
defineShortcuts({
  arrowleft: () => go(-1),
  arrowright: () => go(1),
})

async function decide(action: 'approve' | 'request_revision', note?: string) {
  const c = current.value
  if (!c) return
  const to = action === 'approve' ? 'approved' : 'revision_requested'
  busy.value = action
  try {
    await request(`/api/contents/${c.id}/transitions`, { method: 'POST', body: { to, note: note || null } })
    decided.value.push({ id: c.id, title: c.title, outcome: to })
    toast.add({ title: action === 'approve' ? `Onaylandı: ${c.title}` : `Revizyon istendi: ${c.title}`, color: 'success' })
    await refreshQueue()
    if (index.value >= queue.value.length) index.value = Math.max(0, queue.value.length - 1)
  }
  catch { await refreshQueue() }
  finally { busy.value = null }
}

const enteredAt = computed(() => current.value?.transitions.find(t => t.to === 'in_review')?.created_at ?? current.value?.updated_at)
const prevVersionNote = computed(() => current.value?.transitions.find(t => t.to === 'revision_requested' && t.note)?.note ?? null)
</script>

<template>
  <UDashboardPanel id="review">
    <template #header>
      <TopBar :crumbs="[{ label: 'Onay masası' }]" />
    </template>

    <template #body>
      <PageTitle
        title="Onay masası"
        :description="queue.length ? `${queue.length} içerik onayınızı bekliyor. Okuyun, gerekirse cümle seçip not bırakın, karar verin.` : 'Onayınızı bekleyen içerik kalmadı.'"
      >
        <template v-if="queue.length" #toolbar>
          <div class="flex items-center gap-1.5" role="tablist" aria-label="Sıra">
            <button
              v-for="(q, i) in queue"
              :key="q.id"
              type="button"
              role="tab"
              :aria-selected="i === index"
              :aria-label="q.title"
              class="press h-2 rounded-full transition-[width,background-color] duration-200 ease-[cubic-bezier(0.23,1,0.32,1)]"
              :class="i === index ? 'w-6 bg-ink' : 'w-2 bg-stone-300 hover:bg-stone-400'"
              @click="index = i"
            />
            <span class="ml-2 text-[13px] text-stone-500 tabular-nums">{{ index + 1 }} / {{ queue.length }}</span>
          </div>
          <div class="flex items-center gap-2">
            <span class="hidden text-xs text-stone-400 sm:inline">← → ile gezin</span>
            <UFieldGroup>
              <UButton variant="outline" icon="i-hugeicons-arrow-left-01" aria-label="Önceki" :disabled="queue.length < 2" @click="go(-1)" />
              <UButton variant="outline" icon="i-hugeicons-arrow-right-01" aria-label="Sonraki" :disabled="queue.length < 2" @click="go(1)" />
            </UFieldGroup>
          </div>
        </template>
      </PageTitle>

      <div v-if="!queue.length" class="surface">
        <EmptyState icon="i-hugeicons-checkmark-circle-02" title="Hepsi tamam" :description="decided.length ? `Bu oturumda ${decided.length} içerik için karar verdiniz.` : 'Ajansınız yeni içerik gönderdiğinde burada göreceksiniz.'">
          <UButton to="/contents" variant="outline">Tüm içerikler</UButton>
        </EmptyState>
      </div>

      <div v-else-if="current" class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <article class="surface overflow-hidden" :class="{ 'opacity-60': status === 'pending' }">
          <header class="border-b border-stone-100 px-6 pt-6 pb-5 sm:px-10 sm:pt-8">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="chip"><UIcon :name="typeIcon(current.type)" class="size-3.5" />{{ current.type_label }}</span>
              <span class="chip" :class="current.is_overdue ? 'text-red-600' : ''"><UIcon name="i-hugeicons-calendar-03" class="size-3.5" />Teslim {{ formatDate(current.due_date) }}</span>
              <span class="chip">v{{ current.version }}</span>
              <span class="chip text-brand-600"><UIcon name="i-hugeicons-hourglass" class="size-3.5" />{{ waitingFor(enteredAt!) }} bekliyor</span>
            </div>
            <h2 class="mt-4 text-[24px] leading-tight font-semibold tracking-[-0.02em] text-balance text-ink">{{ current.title }}</h2>
            <p v-if="current.brief" class="mt-2 text-[13px] text-stone-500"><span class="font-medium text-stone-700">Brief:</span> {{ current.brief }}</p>
          </header>
          <div class="px-6 py-6 sm:px-10 sm:py-8">
            <ReviewText v-model:notes="notes" :text="current.body || '—'" annotatable large @added="id => { revising = true; focusNote = id }" />
          </div>
          <footer v-if="current.version > 1" class="flex items-center gap-2 border-t border-stone-100 bg-stone-50/60 px-6 py-3 text-[13px] text-stone-500 sm:px-10">
            <UIcon name="i-hugeicons-git-compare" class="size-4" />
            Bu, revizyon sonrası v{{ current.version }}.
            <NuxtLink :to="`/contents/${current.id}`" class="ml-auto font-medium text-ink hover:underline">Değişiklikleri gör</NuxtLink>
          </footer>
        </article>

        <aside class="space-y-4 lg:sticky lg:top-0">
          <section class="surface p-4">
            <h2 class="text-[15px] font-semibold text-ink">Kararınız</h2>
            <p class="mt-1 text-[13px] text-stone-500">Onaylarsanız metin bu haliyle kilitlenir.</p>

            <div v-if="!revising && !notes.length" class="mt-4 grid grid-cols-2 gap-2">
              <UButton variant="outline" block icon="i-hugeicons-arrow-turn-backward" :disabled="!!busy" @click="revising = true">Revizyon</UButton>
              <UButton block icon="i-hugeicons-tick-02" :loading="busy === 'approve'" :disabled="!!busy" @click="decide('approve')">Onayla</UButton>
            </div>
            <RevisionComposer
              v-else
              v-model:notes="notes"
              v-model:general="general"
              class="mt-4"
              :focus-id="focusNote"
              :busy="busy === 'request_revision'"
              @submit="n => decide('request_revision', n)"
              @cancel="revising = false; notes = []; general = ''"
            />
          </section>

          <section v-if="prevVersionNote" class="surface p-4">
            <h2 class="text-[13px] font-medium text-stone-500">Önceki revizyon notunuz</h2>
            <p class="mt-2 border-l-2 border-rose-300 pl-2.5 text-[13px] whitespace-pre-line text-stone-700 text-pretty">{{ prevVersionNote }}</p>
          </section>
        </aside>
      </div>
    </template>
  </UDashboardPanel>
</template>
