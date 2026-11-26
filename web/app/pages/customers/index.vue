<script setup lang="ts">
import type { AmDashboard, Customer, NamedRef, StatusCounts, User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'

/** Customer cards (kalan-ekranlar-v1 §2): status mix, owner AM, approvers. */
useHead({ title: 'Müşteriler · Approvely' })

const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}

const { request } = useApi()
const toast = useToast()
const nav = useNavCounts()

const { data: customers, refresh } = await useAsyncData('customers', async () => {
  const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
  return Array.isArray(res) ? res : res.data
})
const { data: dash, refresh: refreshDash } = await useAsyncData('customers-counts', () => request<AmDashboard>('/api/dashboard', { query: { scope: 'all' } }))
const { data: managers } = await useAsyncData('managers-options', () => request<NamedRef[]>('/api/account-managers'))
const managerItems = computed(() => (managers.value ?? []).map(m => ({ label: m.name, value: m.id })))

const EMPTY: StatusCounts = { draft: 0, in_review: 0, revision_requested: 0, approved: 0, published: 0 }
const countsFor = (id: number) => dash.value?.by_customer.find(r => r.customer.id === id)?.counts ?? EMPTY


// ---- create / edit
const open = ref(false)
const editingId = ref<number | null>(null)
const form = reactive({ name: '', contact_email: '', account_manager_id: 0 })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function openForm(c?: Customer) {
  editingId.value = c?.id ?? null
  errors.value = {}
  Object.assign(form, { name: c?.name ?? '', contact_email: c?.contact_email ?? '', account_manager_id: c?.account_manager?.id ?? user.value?.id ?? 0 })
  open.value = true
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    await request(editingId.value ? `/api/customers/${editingId.value}` : '/api/customers', {
      method: editingId.value ? 'PATCH' : 'POST',
      body: { ...form, contact_email: form.contact_email || null },
    })
    open.value = false
    toast.add({ title: editingId.value ? 'Müşteri güncellendi' : 'Müşteri eklendi', color: 'success' })
    await Promise.all([refresh(), nav.refresh()])
  }
  catch (e) {
    const data = (e as { data?: { errors?: Record<string, string[]> } }).data
    if (data?.errors) errors.value = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0] ?? '']))
    else toast.add({ title: apiErrorMessage(e), color: 'error' })
  }
  finally { saving.value = false }
}

async function remove(c: Customer) {
  if (!confirm(`${c.name} silinsin mi?`)) return
  try {
    await request(`/api/customers/${c.id}`, { method: 'DELETE' })
    toast.add({ title: 'Müşteri silindi', color: 'success' })
    await Promise.all([refresh(), refreshDash(), nav.refresh()])
  }
  catch { /* toast shown by useApi */ }
}

const menu = (c: Customer) => [[
  { label: 'Düzenle', icon: 'i-hugeicons-edit-02', onSelect: () => openForm(c) },
  { label: 'İçerikleri gör', icon: 'i-hugeicons-files-02', to: `/contents?customer_id=${c.id}` },
  { label: 'Yeni içerik', icon: 'i-hugeicons-add-01', to: `/contents/new?customer_id=${c.id}` },
], [
  { label: c.contents_count ? 'Sil (içeriği var)' : 'Sil', icon: 'i-hugeicons-delete-02', color: 'error' as const, disabled: c.contents_count > 0, onSelect: () => remove(c) },
]]
</script>

<template>
  <UDashboardPanel id="customers">
    <template #body>
      <BasePageHeader title="Müşteriler" :subtitle="`${customers?.length ?? 0} firma · sorumlu hesap yöneticileri ve onaycılar`">
        <template #actions>
          <UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni müşteri</UButton>
        </template>
      </BasePageHeader>

      <BaseCard v-if="!customers?.length">
        <BaseEmpty icon="i-hugeicons-building-03" title="Henüz müşteri yok" description="İlk müşteriyi ekleyin; içerikleri ona bağlayabilirsiniz.">
          <template #action><UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni müşteri</UButton></template>
        </BaseEmpty>
      </BaseCard>

      <div v-else class="grid gap-3.5 md:grid-cols-2 xl:grid-cols-3">
        <article v-for="c in customers" :key="c.id" class="flex flex-col rounded-[14px] bg-white p-[18px] ring-1 ring-line">
          <header class="flex items-center gap-3">
            <span class="grid size-[38px] shrink-0 place-items-center rounded-full text-[15px] font-bold text-white" :style="{ background: customerTone(c.name) }">{{ c.name.charAt(0).toLocaleUpperCase('tr') }}</span>
            <div class="min-w-0 flex-1">
              <NuxtLink :to="`/contents?customer_id=${c.id}`" class="block truncate text-[15px] font-semibold text-ink hover:underline">{{ c.name }}</NuxtLink>
              <small class="block truncate text-xs text-muted">{{ c.contact_email || 'E-posta yok' }}</small>
            </div>
            <UDropdownMenu :items="menu(c)" :content="{ align: 'end' }">
              <UButton variant="ghost" icon="i-hugeicons-more-horizontal" square :aria-label="`${c.name} menüsü`" />
            </UDropdownMenu>
          </header>

          <div class="mt-4 flex h-1.5 gap-0.5 overflow-hidden rounded bg-line-2">
            <i v-for="s in STATUS_ORDER.filter(s => countsFor(c.id)[s])" :key="s" :style="{ flex: countsFor(c.id)[s], background: STATUS_META[s].hex }" />
          </div>
          <dl class="mt-3.5 grid grid-cols-4 text-xs text-muted">
            <div><dd class="text-lg font-semibold text-ink">{{ countsFor(c.id).draft }}</dd><dt>Taslak</dt></div>
            <div><dd class="text-lg font-semibold text-ink">{{ countsFor(c.id).in_review }}</dd><dt>Onayda</dt></div>
            <div><dd class="text-lg font-semibold" :class="countsFor(c.id).revision_requested ? 'text-flame-500' : 'text-ink'">{{ countsFor(c.id).revision_requested }}</dd><dt>Revizyon</dt></div>
            <div><dd class="text-lg font-semibold text-ink">{{ countsFor(c.id).published }}</dd><dt>Yayında</dt></div>
          </dl>

          <footer class="mt-4 flex items-center justify-between gap-3 border-t border-line-2 pt-3.5 text-[12.5px] text-muted">
            <span class="truncate">Sorumlu: <b class="font-medium text-ink">{{ c.account_manager?.name ?? '—' }}</b></span>
            <span v-if="c.approvers.length" class="flex shrink-0 -space-x-1.5" :title="c.approvers.map(a => a.name).join(', ')">
              <BaseAvatar v-for="a in c.approvers.slice(0, 4)" :key="a.id" :name="a.name" tone="client" :size="24" class="rounded-full ring-2 ring-white" />
            </span>
            <span v-else class="shrink-0 text-faint">Onaycı yok</span>
          </footer>
        </article>
      </div>

      <UModal v-model:open="open" :title="editingId ? 'Müşteriyi düzenle' : 'Yeni müşteri'">
        <template #body>
          <form id="customer-form" class="space-y-4" @submit.prevent="save">
            <UFormField label="Firma adı" :error="errors.name" required>
              <UInput v-model="form.name" class="w-full" autofocus />
            </UFormField>
            <UFormField label="İletişim e-postası" :error="errors.contact_email">
              <UInput v-model="form.contact_email" type="email" class="w-full" placeholder="iletisim@firma.com" />
            </UFormField>
            <UFormField label="Sorumlu hesap yöneticisi" :error="errors.account_manager_id" required>
              <USelect v-model="form.account_manager_id" :items="managerItems" class="w-full" />
            </UFormField>
          </form>
        </template>
        <template #footer>
          <div class="flex w-full justify-end gap-2">
            <UButton variant="ghost" @click="open = false">Vazgeç</UButton>
            <UButton type="submit" form="customer-form" :loading="saving">{{ editingId ? 'Kaydet' : 'Müşteri ekle' }}</UButton>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
