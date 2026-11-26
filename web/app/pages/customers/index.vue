<script setup lang="ts">
import type { Customer, Ref as NamedRef, User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'

useHead({ title: 'Müşteriler · Approvely' })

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
      <TopBar :crumbs="[{ label: 'Müşteriler' }]" />
    </template>

    <template #body>
      <PageTitle title="Müşteriler" :description="`${customers?.length ?? 0} firma · onaycıları ve sorumlu hesap yöneticileri`">
        <template #actions>
          <UButton variant="outline" icon="i-hugeicons-files-02" to="/contents">İçerikler</UButton>
          <UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni müşteri</UButton>
        </template>
      </PageTitle>
      <div>
        <div v-if="!customers?.length" class="surface flex flex-col items-center gap-3 px-4 py-16 text-center">
          <span class="grid size-10 place-items-center rounded-full bg-stone-100 text-stone-400"><UIcon name="i-hugeicons-building-03" class="size-5" /></span>
          <p class="text-sm text-stone-500">Henüz müşteri yok.</p>
          <UButton icon="i-hugeicons-add-01" size="sm" @click="openForm()">İlk müşteriyi ekle</UButton>
        </div>
        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <article v-for="c in customers" :key="c.id" class="surface group flex flex-col p-5">
            <div class="flex items-start gap-3">
              <InitialsAvatar :name="c.name" size="lg" square />
              <div class="min-w-0 flex-1">
                <NuxtLink :to="`/contents?customer_id=${c.id}`" class="block truncate font-semibold text-stone-900 hover:underline">{{ c.name }}</NuxtLink>
                <p class="truncate text-xs text-stone-500">{{ c.contact_email || 'E-posta yok' }}</p>
              </div>
              <UDropdownMenu
                :items="[[{ label: 'Düzenle', icon: 'i-hugeicons-pencil-edit-02', onSelect: () => openForm(c) }, { label: 'İçerikleri gör', icon: 'i-hugeicons-files-02', to: `/contents?customer_id=${c.id}` }, { label: 'Yeni içerik', icon: 'i-hugeicons-add-01', to: `/contents/new?customer_id=${c.id}` }], [{ label: 'Sil', icon: 'i-hugeicons-delete-02', color: 'error', onSelect: () => remove(c) }]]"
                :content="{ align: 'end' }"
              >
                <UButton icon="i-hugeicons-more-horizontal" color="neutral" variant="ghost" size="sm" aria-label="İşlemler" />
              </UDropdownMenu>
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-stone-100 pt-4 text-xs">
              <div>
                <dt class="text-stone-400">İçerik</dt>
                <dd class="mt-0.5 text-xl font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ c.contents_count }}</dd>
              </div>
              <div class="min-w-0">
                <dt class="text-stone-400">Sorumlu</dt>
                <dd class="mt-1 flex items-center gap-1.5 text-stone-700">
                  <InitialsAvatar :name="c.account_manager?.name" size="xs" />
                  <span class="truncate">{{ c.account_manager?.name ?? '—' }}</span>
                </dd>
              </div>
            </dl>

            <div class="mt-4 flex items-center gap-2 text-xs text-stone-500">
              <UIcon name="i-hugeicons-checkmark-badge-01" class="size-4 text-stone-400" />
              <span v-if="c.approvers.length" class="truncate">Onaycı: {{ c.approvers.map(a => a.name).join(', ') }}</span>
              <span v-else class="text-stone-400">Onaycı tanımlı değil</span>
            </div>
          </article>
        </div>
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
              <UButton variant="outline" @click="open = false">Vazgeç</UButton>
              <UButton type="submit" :loading="saving">Kaydet</UButton>
            </div>
          </UForm>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
