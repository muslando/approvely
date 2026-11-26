<script setup lang="ts">
import type { ContentType, Ref as NamedRef } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'

export interface ContentFormState {
  title: string
  type: ContentType
  customer_id: number | undefined
  assignee_id: number | undefined
  due_date: string
  tone: string
  brief: string
  body: string
}

const props = defineProps<{ customers: NamedRef[], managers: NamedRef[], submitting?: boolean }>()
const state = defineModel<ContentFormState>({ required: true })
const emit = defineEmits<{ submit: [] }>()

const { request } = useApi()
const suggestion = ref<{ title: string | null, body: string } | null>(null)
const drafting = ref(false)
const draftError = ref<string | null>(null)

async function draft() {
  if (!state.value.brief.trim()) {
    draftError.value = 'Taslak üretmek için önce brief yazın.'
    return
  }
  drafting.value = true
  draftError.value = null
  try {
    suggestion.value = await request('/api/ai/draft', {
      method: 'POST',
      body: { type: state.value.type, brief: state.value.brief, tone: state.value.tone || null, title: state.value.title || null },
    })
  }
  catch (e) { draftError.value = apiErrorMessage(e, 'AI şu an yanıt veremiyor.') }
  finally { drafting.value = false }
}

function applySuggestion() {
  if (!suggestion.value) return
  if (suggestion.value.title && !state.value.title.trim()) state.value.title = suggestion.value.title
  state.value.body = suggestion.value.body
  suggestion.value = null
}

const customerItems = computed(() => props.customers.map(c => ({ label: c.name, value: c.id })))
const managerItems = computed(() => props.managers.map(m => ({ label: m.name, value: m.id })))
const customerName = computed(() => props.customers.find(c => c.id === state.value.customer_id)?.name)

// Channel limits shown under the text (soft guidance; the API does not enforce them).
const LIMITS: Partial<Record<ContentType, number>> = { instagram: 2200, banner: 150 }
const limit = computed(() => LIMITS[state.value.type])
const chars = computed(() => state.value.body.length)
const words = computed(() => (state.value.body.trim() ? state.value.body.trim().split(/\s+/).length : 0))

const previewMode = ref<'channel' | 'client'>('channel')
const showNotice = useCookie('preview-notice', { default: () => true })
const typeLabel = computed(() => CONTENT_TYPES.find(t => t.value === state.value.type)?.label ?? '')
</script>

<template>
  <UForm :state="state" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]" @submit="emit('submit')">
    <!-- editor -->
    <div class="min-w-0 space-y-5">
      <!-- who & where -->
      <div class="surface flex flex-wrap items-center gap-3 p-3 pl-4">
        <InitialsAvatar :name="customerName" size="md" square />
        <USelect
          v-model="state.customer_id"
          :items="customerItems"
          placeholder="Müşteri seçin"
          variant="none"
          class="min-w-40 flex-1"
          :ui="{ base: 'px-0 text-[14px] font-medium text-ink' }"
          aria-label="Müşteri"
        />
        <div class="flex items-center gap-1" role="radiogroup" aria-label="Kanal">
          <UTooltip v-for="t in CONTENT_TYPES" :key="t.value" :text="t.label" :delay-duration="0">
            <button
              type="button"
              role="radio"
              :aria-checked="state.type === t.value"
              :aria-label="t.label"
              class="press grid size-9 place-items-center rounded-md transition-[background-color,color,box-shadow] duration-150 focus-visible:outline-2 focus-visible:outline-ink"
              :class="state.type === t.value ? 'bg-ink text-white' : 'text-stone-500 ring-1 ring-stone-200 ring-inset hover:bg-stone-50 hover:text-ink'"
              @click="state.type = t.value"
            >
              <UIcon :name="t.icon" class="size-[18px]" />
            </button>
          </UTooltip>
        </div>
      </div>

      <UFormField label="Başlık" name="title" required help="Müşteri onay ekranında içeriği bu adla görür.">
        <UInput v-model="state.title" size="lg" class="w-full" placeholder="Ör. Kış kampanyası lansmanı" />
      </UFormField>

      <UFormField label="Brief" name="brief" help="Müşteriden gelen talep. AI taslağı bundan üretilir.">
        <UTextarea v-model="state.brief" :rows="2" autoresize class="w-full" placeholder="Ör. Erken rezervasyonda %20 indirim, hedef aileler, 15 Aralık'a kadar." />
      </UFormField>

      <div class="flex items-end gap-2">
        <UFormField label="Ton" name="tone" class="flex-1">
          <UInput v-model="state.tone" class="w-full" placeholder="Ör. samimi, kurumsal" />
        </UFormField>
        <UButton variant="outline" icon="i-hugeicons-ai-magic" :loading="drafting" @click="draft">Brief'ten taslak üret</UButton>
      </div>
      <p v-if="draftError" class="-mt-3 text-sm text-red-600">{{ draftError }}</p>

      <AiSuggestion v-if="suggestion" :title="suggestion.title" :body="suggestion.body" @apply="applySuggestion" @discard="suggestion = null" />

      <UFormField label="Metin" name="body">
        <UTextarea v-model="state.body" :rows="9" autoresize class="w-full" :ui="{ base: 'text-[14px] leading-relaxed' }" :placeholder="state.type === 'email' ? 'Konu: …\n\nMerhaba…' : state.type === 'video_script' ? 'Her satır bir sahne…' : 'İçerik metni…'" />
        <template #help>
          <span class="flex justify-between tabular-nums">
            <span>{{ words }} kelime</span>
            <span v-if="limit" :class="chars > limit ? 'font-medium text-red-600' : ''">{{ chars > limit ? `${chars - limit} karakter fazla` : `${limit - chars} karakter kaldı` }}</span>
            <span v-else>{{ chars }} karakter</span>
          </span>
        </template>
      </UFormField>

      <div class="grid grid-cols-2 gap-3">
        <UFormField label="Teslim tarihi" name="due_date" required>
          <UInput v-model="state.due_date" type="date" class="w-full" />
        </UFormField>
        <UFormField label="Sorumlu" name="assignee_id" required>
          <USelect v-model="state.assignee_id" :items="managerItems" class="w-full" />
        </UFormField>
      </div>
    </div>

    <!-- live preview -->
    <aside class="min-w-0 space-y-4 xl:sticky xl:top-0">
      <div v-if="showNotice" class="flex gap-3 rounded-md bg-stone-50 p-3.5 ring-1 ring-stone-200/80 ring-inset">
        <UIcon name="i-hugeicons-information-circle" class="mt-0.5 size-5 shrink-0 text-stone-500" />
        <div class="text-[13px]">
          <p class="font-medium text-ink">Canlı önizleme</p>
          <p class="mt-0.5 text-pretty text-stone-600">İçeriğin kanalda yaklaşık nasıl görüneceği. Müşteri onay ekranında metni aynen bu haliyle okur.</p>
        </div>
        <UButton icon="i-hugeicons-cancel-01" variant="ghost" size="xs" square aria-label="Kapat" class="-m-1 ml-auto self-start" @click="showNotice = false" />
      </div>

      <div class="flex items-center justify-between">
        <Segmented
          v-model="previewMode"
          label="Önizleme"
          :items="[{ label: typeLabel, value: 'channel', icon: CONTENT_TYPES.find(t => t.value === state.type)?.icon }, { label: 'Onay ekranı', value: 'client', icon: 'i-hugeicons-task-done-01' }]"
        />
        <span class="text-xs text-stone-400">Yazdıkça güncellenir</span>
      </div>

      <div class="rounded-lg border border-dashed border-stone-300/80 bg-canvas p-5 sm:p-8">
        <div class="mx-auto" :class="previewMode === 'channel' && state.type === 'instagram' ? 'max-w-[23rem]' : 'max-w-xl'">
          <ContentPreview
            v-if="previewMode === 'channel'"
            :type="state.type"
            :title="state.title"
            :body="state.body"
            :customer="customerName"
            :due="state.due_date"
          />
          <article v-else class="overflow-hidden rounded-lg bg-white shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-12px_rgb(12_10_9/0.16)]">
            <header class="border-b border-stone-100 px-6 pt-5 pb-4">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="chip"><UIcon :name="typeIcon(state.type)" class="size-3.5" />{{ typeLabel }}</span>
                <span class="chip"><UIcon name="i-hugeicons-calendar-03" class="size-3.5" />Teslim {{ state.due_date ? formatDate(state.due_date) : '—' }}</span>
                <span class="chip">v1</span>
              </div>
              <p class="mt-3 text-[19px] leading-tight font-semibold tracking-[-0.02em] text-ink">{{ state.title || 'Başlık' }}</p>
            </header>
            <p class="px-6 py-5 text-[15px] leading-relaxed whitespace-pre-line text-pretty text-stone-800">{{ state.body || 'Metin…' }}</p>
            <footer class="grid grid-cols-2 gap-2 border-t border-stone-100 px-6 py-3">
              <span class="grid h-8 place-items-center rounded-md text-[13px] font-medium text-ink ring-1 ring-stone-200 ring-inset">Revizyon</span>
              <span class="grid h-8 place-items-center rounded-md bg-ink text-[13px] font-medium text-white">Onayla</span>
            </footer>
          </article>
        </div>
      </div>
    </aside>
  </UForm>
</template>
