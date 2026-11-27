<script setup lang="ts">
import type { AmDashboard, Customer, NamedRef, StatusCounts, User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'
const mobile = useIsMobile()

/** Customer cards (kalan-ekranlar-v1 §2): status mix, owner AM, approvers. */
useHead({ title: 'Müşteriler · Approvely' })

const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}

const { request } = useApi()
const toast = useToast()
const nav = useNavCounts()

// Independent requests: run them in parallel.
const [{ data: customers, refresh }, { data: dash, refresh: refreshDash }, { data: managers }] = await Promise.all([
  useAsyncData('customers', async () => {
    const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
    return Array.isArray(res) ? res : res.data
  }),
  useAsyncData('customers-counts', () => request<AmDashboard>('/api/dashboard', { query: { scope: 'all' } })),
  useAsyncData('managers-options', () => request<NamedRef[]>('/api/account-managers')),
])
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

const confirm = useConfirm()
async function remove(c: Customer) {
  if (!(await confirm({ title: `${c.name} silinsin mi?`, description: 'Müşteri kalıcı olarak silinecek. İçeriği veya yetkilisi olan müşteriler silinemez.', confirmLabel: 'Sil' }))) return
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
      <BasePageHeader title="Müşteriler" :subtitle="`${customers?.length ?? 0} firma`">
        <template #actions>
          <UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni müşteri</UButton>
        </template>
      </BasePageHeader>

      <BaseCard v-if="!customers?.length">
        <BaseEmpty icon="i-hugeicons-building-03" title="Henüz müşteri yok" description="İlk müşteriyi ekleyin; içerikleri ona bağlayabilirsiniz.">
          <template #action><UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni müşteri</UButton></template>
        </BaseEmpty>
      </BaseCard>

      <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article v-for="c in customers" :key="c.id" class="flex flex-col rounded-[14px] bg-white p-[18px] ring-1 ring-line">
          <header class="flex items-center gap-3">
            <BaseCustomerMark :id="c.id" :size="38" />
            <div class="min-w-0 flex-1">
              <NuxtLink :to="`/contents?customer_id=${c.id}`" class="block truncate text-[15px] font-semibold text-ink hover:underline max-lg:-my-3 max-lg:py-3">{{ c.name }}</NuxtLink>
              <small class="block truncate text-xs text-muted">{{ c.contact_email || 'E-posta yok' }}</small>
            </div>
            <UDropdownMenu :items="menu(c)" :content="{ align: 'end' }">
              <UButton variant="ghost" icon="i-hugeicons-more-horizontal" square :aria-label="`${c.name} menüsü`" />
            </UDropdownMenu>
          </header>

          <div class="mt-2 flex h-6 items-stretch gap-0.5">
            <UTooltip
              v-for="s in STATUS_ORDER.filter(s => countsFor(c.id)[s])"
              :key="s"
              :text="`${STATUS_META[s].label} · ${countsFor(c.id)[s]} içerik`"
            >
              <span
                class="flex items-center first:rounded-l last:rounded-r"
                :style="{ flex: countsFor(c.id)[s] }"
              >
                <i class="h-1.5 w-full rounded-[inherit]" :style="{ background: STATUS_META[s].hex }" />
              </span>
            </UTooltip>
          </div>
          <dl class="mt-1 grid grid-cols-5 gap-1 text-xs text-muted">
            <div v-for="s in STATUS_ORDER" :key="s" class="flex flex-col">
              <dt>{{ s === 'revision_requested' ? 'Revizyon' : STATUS_META[s].label }}</dt>
              <dd class="order-first text-lg font-semibold" :class="s === 'revision_requested' && countsFor(c.id)[s] ? 'text-flame-500' : 'text-ink'">
                {{ countsFor(c.id)[s] }}
              </dd>
            </div>
          </dl>

          <!-- Two named sides so "Sorumlu" can't be read as the client's person -->
          <dl class="mt-4 grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-4 gap-y-2.5 border-t border-line-2 pt-3.5 text-[12.5px]">
            <dt class="text-muted">Hesap yöneticisi</dt>
            <dd class="flex min-w-0 items-center gap-2 font-medium text-ink">
              <template v-if="c.account_manager">
                <BaseAvatar :name="c.account_manager.name" :src="c.account_manager.avatar_url" :size="22" />
                <span class="truncate">{{ c.account_manager.name }}</span>
              </template>
              <span v-else class="font-normal text-faint">Atanmadı</span>
            </dd>

            <dt class="text-muted">{{ c.approvers.length > 1 ? 'Müşteri yetkilileri' : 'Müşteri yetkilisi' }}</dt>
            <dd class="flex min-w-0 items-center gap-2 font-medium text-ink">
              <template v-if="c.approvers.length">
                <span class="flex shrink-0 -space-x-1.5">
                  <BaseAvatar v-for="a in c.approvers.slice(0, 3)" :key="a.id" :name="a.name" :src="a.avatar_url" tone="client" :size="22" class="rounded-full ring-2 ring-white" />
                </span>
                <span class="truncate" :title="c.approvers.map(a => a.name).join(', ')">
                  {{ c.approvers[0]!.name }}<span v-if="c.approvers.length > 1" class="font-normal text-muted"> +{{ c.approvers.length - 1 }}</span>
                </span>
              </template>
              <span v-else class="font-normal text-faint">Yok</span>
            </dd>
          </dl>
        </article>
      </div>

      <UModal v-model:open="open" :title="editingId ? 'Müşteriyi düzenle' : 'Yeni müşteri'" :fullscreen="mobile">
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
          <div class="flex w-full justify-end gap-2 max-lg:gap-3 max-lg:pb-[env(safe-area-inset-bottom)] max-lg:*:flex-1">
            <UButton variant="ghost" :size="mobile ? 'xl' : 'md'" @click="open = false">Vazgeç</UButton>
            <UButton type="submit" form="customer-form" :size="mobile ? 'xl' : 'md'" :loading="saving">{{ editingId ? 'Kaydet' : 'Müşteri ekle' }}</UButton>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
