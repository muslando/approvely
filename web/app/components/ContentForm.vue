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

const props = defineProps<{ customers: NamedRef[], managers: NamedRef[], submitting?: boolean, submitLabel: string }>()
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

const typeItems = CONTENT_TYPES.map(t => ({ label: t.label, value: t.value, icon: t.icon }))
const customerItems = computed(() => props.customers.map(c => ({ label: c.name, value: c.id })))
const managerItems = computed(() => props.managers.map(m => ({ label: m.name, value: m.id })))
</script>

<template>
  <UForm :state="state" class="grid gap-6 lg:grid-cols-5" @submit="emit('submit')">
    <div class="space-y-4 lg:col-span-3">
      <UFormField label="Başlık" name="title" required>
        <UInput v-model="state.title" class="w-full" placeholder="Ör. Kış kampanyası — Instagram" />
      </UFormField>

      <UFormField label="Brief" name="brief" description="Müşteriden gelen talep; AI taslağı bundan üretilir.">
        <UTextarea v-model="state.brief" :rows="3" autoresize class="w-full" />
      </UFormField>

      <div class="flex flex-wrap items-end gap-2">
        <UFormField label="Ton" name="tone" class="min-w-48 flex-1">
          <UInput v-model="state.tone" class="w-full" placeholder="Ör. Samimi, kurumsal…" />
        </UFormField>
        <UButton color="neutral" variant="outline" icon="i-lucide-sparkles" :loading="drafting" @click="draft">
          Brief'ten taslak üret
        </UButton>
      </div>
      <p v-if="draftError" class="text-sm text-red-600">{{ draftError }}</p>

      <AiSuggestion v-if="suggestion" :title="suggestion.title" :body="suggestion.body" @apply="applySuggestion" @discard="suggestion = null" />

      <UFormField label="Metin" name="body">
        <UTextarea v-model="state.body" :rows="10" autoresize class="w-full" />
      </UFormField>
    </div>

    <aside class="space-y-4 lg:col-span-2">
      <div class="space-y-4 rounded-xl bg-white p-4 shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
        <UFormField label="Müşteri" name="customer_id" required>
          <USelect v-model="state.customer_id" :items="customerItems" placeholder="Seçin" class="w-full" />
        </UFormField>
        <UFormField label="Tür" name="type" required>
          <USelect v-model="state.type" :items="typeItems" class="w-full" />
        </UFormField>
        <UFormField label="Teslim tarihi" name="due_date" required>
          <UInput v-model="state.due_date" type="date" class="w-full" />
        </UFormField>
        <UFormField label="Sorumlu" name="assignee_id" required>
          <USelect v-model="state.assignee_id" :items="managerItems" class="w-full" />
        </UFormField>
      </div>
      <UButton type="submit" block :loading="submitting">{{ submitLabel }}</UButton>
    </aside>
  </UForm>
</template>
