<script setup lang="ts">
import type { ContentDetail, Ref as NamedRef, User } from '~/types/api'
import type { ContentFormState } from '~/components/ContentForm.vue'
import { apiErrorMessage } from '~/composables/useApi'

useHead({ title: 'Yeni içerik · Approvely' })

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
      <TopBar :crumbs="[{ label: 'İçerikler', to: '/contents' }, { label: 'Yeni içerik' }]" />
    </template>
    <template #body>
      <PageTitle title="Yeni içerik" description="Brief'i yazın, isterseniz AI ile taslak üretin; içerik taslak olarak kaydedilir.">
        <template #actions>
          <UButton variant="outline" to="/contents">Vazgeç</UButton>
          <UButton icon="i-hugeicons-floppy-disk" :loading="submitting" form="content-form" type="submit">Taslak olarak kaydet</UButton>
        </template>
      </PageTitle>
      <ContentForm id="content-form" v-model="state" :customers="customers ?? []" :managers="managers ?? []" @submit="submit" />
    </template>
  </UDashboardPanel>
</template>
