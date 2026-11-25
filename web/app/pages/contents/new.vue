<script setup lang="ts">
import type { ContentDetail, Ref as NamedRef, User } from '~/types/api'
import type { ContentFormState } from '~/components/ContentForm.vue'
import { apiErrorMessage } from '~/composables/useApi'

useHead({ title: 'Yeni içerik · Onay Platformu' })

const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}

const route = useRoute()
const { request } = useApi()
const toast = useToast()

const [{ data: customers }, { data: managers }] = await Promise.all([
  useAsyncData('customers-options', () => request<NamedRef[]>('/api/customers')),
  useAsyncData('managers-options', () => request<NamedRef[]>('/api/account-managers')),
])

const inAWeek = new Date(Date.now() + 7 * 86_400_000).toISOString().slice(0, 10)
const state = ref<ContentFormState>({
  title: '',
  type: 'instagram',
  customer_id: route.query.customer_id ? Number(route.query.customer_id) : undefined,
  assignee_id: user.value?.id,
  due_date: inAWeek,
  tone: '',
  brief: '',
  body: '',
})

const submitting = ref(false)
async function submit() {
  submitting.value = true
  try {
    const created = await request<ContentDetail>('/api/contents', { method: 'POST', body: state.value })
    toast.add({ title: 'Taslak oluşturuldu', color: 'success' })
    await navigateTo(`/contents/${created.id}`)
  }
  catch (e) { toast.add({ title: apiErrorMessage(e), color: 'error' }) }
  finally { submitting.value = false }
}
</script>

<template>
  <UDashboardPanel id="content-new">
    <template #header>
      <UDashboardNavbar title="Yeni içerik">
        <template #leading>
          <UButton to="/contents" icon="i-lucide-arrow-left" color="neutral" variant="ghost" aria-label="Geri" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <div class="mx-auto w-full max-w-5xl">
        <ContentForm v-model="state" :customers="customers ?? []" :managers="managers ?? []" :submitting="submitting" submit-label="Taslak olarak kaydet" @submit="submit" />
      </div>
    </template>
  </UDashboardPanel>
</template>
