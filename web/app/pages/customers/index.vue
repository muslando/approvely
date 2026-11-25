<script setup lang="ts">
import type { Customer, Ref as NamedRef, User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'

useHead({ title: 'Müşteriler · Onay Platformu' })

const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}

const { request } = useApi()
const toast = useToast()
const { data: customers, refresh } = await useAsyncData('customers', () => request<Customer[]>('/api/customers'))
const { data: managers } = await useAsyncData('managers-options', () => request<NamedRef[]>('/api/account-managers'))
const managerItems = computed(() => (managers.value ?? []).map(m => ({ label: m.name, value: m.id })))

const open = ref(false)
const editingId = ref<number | null>(null)
const form = reactive<{ name: string, contact_email: string, account_manager_id: number | undefined }>({ name: '', contact_email: '', account_manager_id: undefined })
const saving = ref(false)

function openForm(c?: Customer) {
  editingId.value = c?.id ?? null
  Object.assign(form, { name: c?.name ?? '', contact_email: c?.contact_email ?? '', account_manager_id: c?.account_manager?.id ?? user.value?.id })
  open.value = true
}

async function save() {
  saving.value = true
  try {
    await request(editingId.value ? `/api/customers/${editingId.value}` : '/api/customers', {
      method: editingId.value ? 'PATCH' : 'POST',
      body: { ...form, contact_email: form.contact_email || null },
    })
    open.value = false
    toast.add({ title: editingId.value ? 'Müşteri güncellendi' : 'Müşteri eklendi', color: 'success' })
    await refresh()
  }
  catch (e) { toast.add({ title: apiErrorMessage(e), color: 'error' }) }
  finally { saving.value = false }
}

async function remove(c: Customer) {
  if (!confirm(`${c.name} silinsin mi?`)) return
  try {
    await request(`/api/customers/${c.id}`, { method: 'DELETE' })
    toast.add({ title: 'Müşteri silindi', color: 'success' })
    await refresh()
  }
  catch { /* toast shown by useApi */ }
}
</script>

<template>
  <UDashboardPanel id="customers">
    <template #header>
      <UDashboardNavbar title="Müşteriler">
        <template #right>
          <UButton icon="i-lucide-plus" size="sm" @click="openForm()">Yeni müşteri</UButton>
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="mx-auto w-full max-w-5xl overflow-hidden rounded-xl bg-white shadow-[0_0_0_1px_rgb(0_0_0/0.06)]">
        <div v-if="!customers?.length" class="px-4 py-10 text-center text-sm text-zinc-500">Henüz müşteri yok.</div>
        <ul v-else class="divide-y divide-zinc-100">
          <li v-for="c in customers" :key="c.id" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
              <NuxtLink :to="`/contents?customer_id=${c.id}`" class="text-sm font-medium text-zinc-900 hover:underline">{{ c.name }}</NuxtLink>
              <div class="truncate text-xs text-zinc-500">
                {{ c.contact_email || 'E-posta yok' }}
                <template v-if="c.approvers.length"> · Onaycı: {{ c.approvers.map(a => a.name).join(', ') }}</template>
              </div>
            </div>
            <div class="flex items-center gap-4 text-xs text-zinc-500">
              <span>Sorumlu: {{ c.account_manager?.name ?? '—' }}</span>
              <span class="tabular-nums">{{ c.contents_count }} içerik</span>
              <div class="flex">
                <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Düzenle" @click="openForm(c)" />
                <UButton icon="i-lucide-trash-2" color="error" variant="ghost" size="sm" aria-label="Sil" @click="remove(c)" />
              </div>
            </div>
          </li>
        </ul>
      </div>

      <UModal v-model:open="open" :title="editingId ? 'Müşteriyi düzenle' : 'Yeni müşteri'">
        <template #body>
          <UForm :state="form" class="space-y-4" @submit="save">
            <UFormField label="Firma adı" name="name" required>
              <UInput v-model="form.name" class="w-full" autofocus />
            </UFormField>
            <UFormField label="İletişim e-postası" name="contact_email">
              <UInput v-model="form.contact_email" type="email" class="w-full" />
            </UFormField>
            <UFormField label="Sorumlu hesap yöneticisi" name="account_manager_id">
              <USelect v-model="form.account_manager_id" :items="managerItems" class="w-full" />
            </UFormField>
            <div class="flex justify-end gap-2">
              <UButton color="neutral" variant="ghost" @click="open = false">Vazgeç</UButton>
              <UButton type="submit" :loading="saving">Kaydet</UButton>
            </div>
          </UForm>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
