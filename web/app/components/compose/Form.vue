<script setup lang="ts">
import type { FetchError } from 'ofetch'
import type { ContentDetail, ContentType, Customer, DraftImage, NamedRef, User } from '~/types/api'
import type { ApiErrorBody } from '~/composables/useApi'
import { apiErrorMessage } from '~/composables/useApi'

/**
 * New content (create only; editing lives in ApprovalDetail). Live channel
 * preview on the right. "Kaydet ve onaya gönder" = create, then the submit transition.
 */
const emit = defineEmits<{ saved: [content: ContentDetail] }>()

const route = useRoute()
const user = useSanctumUser<User>()
const { request } = useApi()
const toast = useToast()
const nav = useNavCounts()

const [{ data: customers }, { data: managers }] = await Promise.all([
  useAsyncData('compose-customers', async () => {
    const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
    return (Array.isArray(res) ? res : res.data).map(c => ({ id: c.id, name: c.name }))
  }),
  useAsyncData('managers-options', () => request<NamedRef[]>('/api/account-managers')),
])

const inAWeek = istanbulDate(new Date(Date.now() + 7 * 86_400_000))
const state = reactive({
  customer_id: Number(route.query.customer_id) || customers.value?.[0]?.id || 0,
  type: 'instagram' as ContentType,
  title: '',
  brief: '',
  tone: 'Samimi',
  body: '',
  due_date: inAWeek,
  assignee_id: user.value?.id ?? 0,
})
const errors = ref<Record<string, string>>({})
const busy = ref<'draft' | 'submit' | 'ai' | null>(null)
const suggestion = ref<string | null>(null)
const imagePrompt = ref('')
const draftImage = ref<DraftImage | null>(null)
const preview = ref<{ generate: () => Promise<void> }>()
// The prompt describes the previous customer's campaign; start over when the customer changes.
watch(() => state.customer_id, () => { imagePrompt.value = '' })

const TONES = ['Samimi', 'Kurumsal', 'Enerjik', 'Lüks']
const managerItems = computed(() => (managers.value ?? []).map(m => ({ label: m.name, value: m.id })))
const customerName = computed(() => customers.value?.find(c => c.id === state.customer_id)?.name)

async function generate() {
  if (!state.brief.trim()) {
    errors.value = { ...errors.value, brief: 'Taslak üretmek için önce brief yazın.' }
    return
  }
  busy.value = 'ai'
  try {
    const res = await request<{ title: string | null, body: string }>('/api/ai/draft', {
      method: 'POST',
      body: { type: state.type, brief: state.brief, tone: state.tone || null, title: state.title || null },
    })
    if (res.title && !state.title.trim()) state.title = res.title
    suggestion.value = res.body
  }
  catch { /* toast shown by useApi */ }
  finally { busy.value = null }
}

async function save(andSubmit: boolean) {
  busy.value = andSubmit ? 'submit' : 'draft'
  errors.value = {}
  try {
    const created = await request<ContentDetail>('/api/contents', {
      method: 'POST',
      body: {
        ...state, brief: state.brief || null, body: state.body || null, tone: state.tone || null,
        image: draftImage.value?.image ?? null, image_prompt: draftImage.value?.prompt ?? null,
      },
    })
    let result = created
    if (andSubmit) {
      try {
        result = await request<ContentDetail>(`/api/contents/${created.id}/transitions`, { method: 'POST', body: { to: 'in_review', note: null } })
      }
      catch { /* saved as draft; useApi already toasted why it could not be sent */ }
    }
    toast.add({ title: result.status === 'in_review' ? 'Onaya gönderildi' : 'Taslak kaydedildi', color: 'success' })
    nav.refresh().catch(() => {})
    emit('saved', result)
  }
  catch (e) {
    const data = (e as FetchError<ApiErrorBody>).data
    if (data?.errors) errors.value = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0] ?? '']))
    else toast.add({ title: apiErrorMessage(e), color: 'error' })
  }
  finally { busy.value = null }
}
</script>

<template>
  <form class="grid grid-cols-[minmax(0,1fr)] items-start gap-8 xl:grid-cols-[minmax(0,1fr)_400px]" @submit.prevent="save(false)">
    <div class="min-w-0 space-y-5">
      <UFormField label="Müşteri" :error="errors.customer_id">
        <!-- Same chip + leading-column grid as ComposeChannelPicker so both pickers start on one line -->
        <div class="flex flex-wrap items-center gap-1.5 max-lg:gap-2" role="radiogroup" aria-label="Müşteri">
          <span class="w-[92px] shrink-0 text-xs text-faint max-lg:w-full max-lg:pt-1">Firma</span>
          <button
            v-for="c in customers ?? []"
            :key="c.id"
            type="button"
            role="radio"
            :aria-checked="state.customer_id === c.id"
            class="compose-choice"
            :class="state.customer_id === c.id ? 'bg-side text-ink shadow-[0_0_0_1px_var(--color-ink)]' : 'bg-white text-stone-600 shadow-[0_0_0_1px_var(--color-line)] hover:text-ink'"
            @click="state.customer_id = c.id"
          >
            <BaseCustomerMark :id="c.id" :size="15" /><span>{{ c.name }}</span>
          </button>
        </div>
      </UFormField>

      <UFormField label="Kanal" :error="errors.type">
        <ComposeChannelPicker v-model="state.type" />
      </UFormField>

      <UFormField label="Başlık" help="Müşteri onay ekranında içeriği bu adla görür." :error="errors.title" required>
        <UInput v-model="state.title" class="w-full" placeholder="Ör. Yılbaşı galası davetiyesi" />
      </UFormField>

      <UFormField label="Brief" :error="errors.brief">
        <UTextarea v-model="state.brief" :rows="3" autoresize class="w-full" placeholder="Ne anlatılmalı? Tarih, fiyat, vurgulanacaklar…" />
      </UFormField>

      <div class="flex flex-wrap items-center gap-3 rounded-[12px] border border-[#fde0cc] bg-flame-50 px-3.5 py-3 text-[13px] text-[#7c2d0a] max-lg:px-4 max-lg:py-4 max-lg:text-[14px]">
        <UIcon name="i-hugeicons-ai-magic" class="size-4 text-flame-500" />
        <span>Brief'ten taslak metin üret · ton</span>
        <USelect v-model="state.tone" :items="TONES" size="sm" class="h-8 w-32 max-lg:h-11 max-lg:flex-1" aria-label="Ton" />
        <UButton color="primary" class="ml-auto max-lg:flex-1" :loading="busy === 'ai'" :disabled="!!busy && busy !== 'ai'" @click="generate">Taslak üret</UButton>
      </div>

      <ApprovalAiSuggestion
        v-if="suggestion"
        :current="state.body"
        :body="suggestion"
        label="brief'ten yazıldı · kaydedilmedi"
        @apply="state.body = suggestion ?? ''; suggestion = null"
        @edit="state.body = suggestion ?? ''; suggestion = null"
        @discard="suggestion = null"
      />

      <ComposeImagePrompt :key="state.customer_id" v-model="imagePrompt" @generate="preview?.generate()" :type="state.type" :brief="state.brief" :body="state.body" :title="state.title" :tone="state.tone" />

      <UFormField label="Metin" :error="errors.body">
        <UTextarea v-model="state.body" :rows="8" autoresize class="w-full" :ui="{ base: 'text-[15px] leading-[1.7]' }" placeholder="Metni yaz ya da AI ile üret…" />
      </UFormField>

      <div class="grid gap-4 sm:grid-cols-2">
        <UFormField label="Teslim tarihi" :error="errors.due_date" required>
          <BaseDatePicker v-model="state.due_date" />
        </UFormField>
        <UFormField label="Sorumlu" :error="errors.assignee_id" required>
          <USelect v-model="state.assignee_id" :items="managerItems" class="w-full" />
        </UFormField>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line-2 pt-5 max-lg:hidden">
        <UButton variant="ghost" to="/contents">Vazgeç</UButton>
        <UButton variant="outline" type="submit" :loading="busy === 'draft'" :disabled="!!busy">Taslak kaydet</UButton>
        <UButton icon="i-hugeicons-sent" :loading="busy === 'submit'" :disabled="!!busy" @click="save(true)">Kaydet ve onaya gönder</UButton>
      </div>
    </div>

    <BaseCard class="xl:sticky xl:top-0" title="Önizleme" :meta="channel(state.type).label">
      <ApprovalPreview :type="state.type" :title="state.title" :body="state.body" :customer="customerName" :due="state.due_date" ai :brief="state.brief" :tone="state.tone" :image-prompt="imagePrompt" ref="preview" v-model:draft-image="draftImage" />
    </BaseCard>

    <!-- Mobile: save bar pinned above the tab bar for the whole form (last grid child, so it outlives the preview too);
         "Vazgeç" is the back button. Negative bottom = the panel body's bottom padding, which sticky otherwise keeps clear. -->
    <div class="sticky -bottom-8 z-10 -mx-5 -mt-4 flex gap-3 border-t border-line-2 bg-white/95 px-5 py-3 backdrop-blur-md sm:-bottom-12 sm:-mx-8 sm:px-8 lg:hidden">
      <UButton variant="outline" type="submit" size="xl" class="h-12 flex-1" :loading="busy === 'draft'" :disabled="!!busy">Taslak kaydet</UButton>
      <UButton icon="i-hugeicons-sent" size="xl" class="h-12 flex-[1.4]" :loading="busy === 'submit'" :disabled="!!busy" @click="save(true)">Onaya gönder</UButton>
    </div>
  </form>
</template>
