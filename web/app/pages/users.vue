<script setup lang="ts">
import type { Customer, Role, TeamMember, User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'
const mobile = useIsMobile()

/** Team directory: agency account managers and client approvers, with photo, contact and load. */
useHead({ title: 'Kullanıcılar · Approvely' })

const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}

const { request } = useApi()
const toast = useToast()
// Team list and the customer options for the form load in parallel.
const [{ data: users, refresh }, { data: customers }] = await Promise.all([
  useAsyncData('users', async () => {
    const res = await request<TeamMember[] | { data: TeamMember[] }>('/api/users')
    return Array.isArray(res) ? res : res.data
  }),
  useAsyncData('users-customer-options', async () => {
    const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
    return Array.isArray(res) ? res : res.data
  }),
])

type Filter = 'all' | Role
const filter = ref<Filter>('all')
const q = ref('')

const counts = computed(() => ({
  am: users.value?.filter(u => u.role === 'account_manager').length ?? 0,
  client: users.value?.filter(u => u.role === 'client').length ?? 0,
}))

const filterOptions = computed(() => [
  { value: 'all' as const, label: `Tümü · ${users.value?.length ?? 0}` },
  { value: 'account_manager' as const, label: `Ajans · ${counts.value.am}` },
  { value: 'client' as const, label: `Müşteri · ${counts.value.client}` },
])

const norm = (s: string) => s.toLocaleLowerCase('tr')
const visible = computed(() => {
  const needle = norm(q.value.trim())
  return (users.value ?? []).filter(u =>
    (filter.value === 'all' || u.role === filter.value)
    && (!needle || [u.name, u.email, u.customer?.name ?? ''].some(v => norm(v).includes(needle))),
  )
})

const groups = computed(() => ([
  { role: 'account_manager' as const, title: 'Ajans ekibi', rows: visible.value.filter(u => u.role === 'account_manager') },
  { role: 'client' as const, title: 'Müşteri yetkilileri', rows: visible.value.filter(u => u.role === 'client') },
]).filter(g => g.rows.length))

// ---- create / edit
const customerItems = computed(() => (customers.value ?? []).map(c => ({ label: c.name, value: c.id })))
const roleItems = [
  { label: 'Hesap yöneticisi (ajans)', value: 'account_manager' as const },
  { label: 'Onay yetkilisi (müşteri)', value: 'client' as const },
]

const open = ref(false)
const editing = ref<TeamMember | null>(null)
const form = reactive({ name: '', email: '', role: 'account_manager' as Role, customer_id: undefined as number | undefined, avatar_url: '', password: '' })
const showPassword = ref(false)
const errors = ref<Record<string, string>>({})
const saving = ref(false)
const isSelf = computed(() => editing.value?.id === user.value?.id)

/** Readable random password: no look-alike chars (0/O, 1/l/I), crypto-backed. */
function generatePassword(length = 8) {
  const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
  return Array.from(crypto.getRandomValues(new Uint32Array(length)), n => chars[n % chars.length]).join('')
}

function regeneratePassword() {
  form.password = generatePassword()
  showPassword.value = true
}

async function copyPassword() {
  await navigator.clipboard.writeText(form.password)
  toast.add({ title: 'Şifre kopyalandı', color: 'success' })
}

function openForm(u?: TeamMember) {
  editing.value = u ?? null
  errors.value = {}
  showPassword.value = !u
  Object.assign(form, {
    name: u?.name ?? '',
    email: u?.email ?? '',
    role: u?.role ?? (filter.value === 'client' ? 'client' : 'account_manager'),
    customer_id: u?.customer?.id,
    avatar_url: u?.avatar_url ?? '',
    password: u ? '' : generatePassword(),
  })
  open.value = true
}

async function save() {
  saving.value = true
  errors.value = {}
  const body: Record<string, unknown> = {
    name: form.name,
    email: form.email,
    role: form.role,
    customer_id: form.role === 'client' ? form.customer_id ?? null : null,
    avatar_url: form.avatar_url || null,
  }
  if (!editing.value || form.password) body.password = form.password
  try {
    await request(editing.value ? `/api/users/${editing.value.id}` : '/api/users', {
      method: editing.value ? 'PATCH' : 'POST',
      body,
    })
    open.value = false
    toast.add({ title: editing.value ? 'Kullanıcı güncellendi' : 'Kullanıcı eklendi', color: 'success' })
    await refresh()
  }
  catch (e) {
    const data = (e as { data?: { errors?: Record<string, string[]> } }).data
    if (data?.errors) errors.value = Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0] ?? '']))
    else toast.add({ title: apiErrorMessage(e), color: 'error' })
  }
  finally { saving.value = false }
}

const joined = (iso: string) => new Intl.DateTimeFormat('tr-TR', { month: 'long', year: 'numeric' }).format(new Date(iso))
</script>

<template>
  <UDashboardPanel id="users">
    <template #body>
      <BasePageHeader class="w-full max-w-3xl" title="Kullanıcılar" :subtitle="`${counts.am} hesap yöneticisi · ${counts.client} müşteri yetkilisi`">
        <template #actions>
          <UButton icon="i-hugeicons-add-01" @click="openForm()">Yeni kullanıcı</UButton>
        </template>
      </BasePageHeader>

      <div class="w-full max-w-3xl space-y-7">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <BaseSegmented v-model="filter" label="Rol" :options="filterOptions" />
          <BaseSearchInput v-model="q" placeholder="İsim, e-posta ya da müşteri…" class="w-full sm:w-72" />
        </div>

        <BaseCard v-if="!groups.length">
          <BaseEmpty icon="i-hugeicons-user-search-01" title="Kullanıcı bulunamadı" description="Aramayı ya da rol filtresini değiştirin." />
        </BaseCard>

        <section v-for="g in groups" :key="g.role" class="space-y-2.5 max-lg:space-y-3">
          <h2 class="flex items-baseline gap-2 px-1 text-[13px] font-semibold text-ink">
            {{ g.title }}<span class="font-normal text-muted tabular-nums">{{ g.rows.length }}</span>
          </h2>

          <ul class="divide-y divide-line-2 overflow-hidden rounded-[14px] bg-white ring-1 ring-line">
            <li v-for="u in g.rows" :key="u.id" class="flex items-center gap-3.5 px-4 py-3.5 sm:px-[18px] sm:py-3">
              <BaseAvatar :name="u.name" :src="u.avatar_url" :tone="u.role === 'client' ? 'client' : 'am'" :size="40" />

              <div class="min-w-0 flex-1">
                <p class="flex items-center gap-2 truncate text-sm font-semibold text-ink">
                  {{ u.name }}
                  <span v-if="u.id === user?.id" class="rounded-md bg-line px-1.5 text-[11px] leading-[18px] font-medium text-muted">Sen</span>
                </p>
                <a :href="`mailto:${u.email}`" class="block truncate text-[13px] text-muted hover:text-ink hover:underline max-lg:hidden">{{ u.email }}</a>
                <p class="truncate text-[13px] text-muted lg:hidden">{{ u.email }}</p>
              </div>

              <!-- Context: client → their company; AM → open workload -->
              <div class="hidden w-48 shrink-0 md:block">
                <NuxtLink
                  v-if="u.customer"
                  :to="`/contents?customer_id=${u.customer.id}`"
                  class="inline-flex max-w-full items-center gap-2 truncate text-[13px] text-ink hover:underline max-lg:min-h-11"
                >
                  <BaseCustomerMark :id="u.customer.id" :size="16" />
                  <span class="truncate">{{ u.customer.name }}</span>
                </NuxtLink>
                <NuxtLink
                  v-else
                  :to="{ path: '/contents', query: { assignee: u.id } }"
                  class="text-[13px] text-ink tabular-nums hover:underline max-lg:inline-flex max-lg:min-h-11 max-lg:items-center"
                >
                  {{ u.assigned_contents_count }} içerik
                </NuxtLink>
              </div>

              <span class="hidden w-28 shrink-0 text-right text-xs text-muted lg:block">{{ joined(u.created_at) }}</span>

              <UButton variant="ghost" icon="i-hugeicons-edit-02" square :aria-label="`${u.name} düzenle`" @click="openForm(u)" />
            </li>
          </ul>
        </section>
      </div>

      <UModal v-model:open="open" :title="editing ? 'Kullanıcıyı düzenle' : 'Yeni kullanıcı'" :fullscreen="mobile">
        <template #body>
          <form id="user-form" class="space-y-4" autocomplete="off" @submit.prevent="save">
            <UFormField label="Ad soyad" :error="errors.name" required>
              <UInput v-model="form.name" class="w-full" autofocus />
            </UFormField>
            <UFormField label="E-posta" :error="errors.email" required>
              <UInput v-model="form.email" type="email" class="w-full" placeholder="ad@firma.com" autocomplete="off" />
            </UFormField>
            <UFormField label="Rol" :error="errors.role" :help="isSelf ? 'Kendi rolünüzü değiştiremezsiniz.' : undefined" required>
              <USelect v-model="form.role" :items="roleItems" :disabled="isSelf" class="w-full" />
            </UFormField>
            <UFormField v-if="form.role === 'client'" label="Müşteri" :error="errors.customer_id" required>
              <USelect v-model="form.customer_id" :items="customerItems" placeholder="Müşteri seçin" class="w-full" />
            </UFormField>
            <UFormField label="Profil fotoğrafı URL" :error="errors.avatar_url">
              <UInput v-model="form.avatar_url" type="url" class="w-full" placeholder="https://…" />
            </UFormField>
            <UFormField
              :label="editing ? 'Yeni şifre' : 'Şifre'"
              :error="errors.password"
              :help="editing ? 'Değiştirmek istemiyorsanız boş bırakın.' : 'Rastgele üretildi; kullanıcıyla paylaşmadan önce kopyalayın.'"
              :required="!editing"
            >
              <UInput v-model="form.password" :type="showPassword ? 'text' : 'password'" class="w-full" autocomplete="new-password" :ui="{ trailing: 'pe-1' }">
                <template #trailing>
                  <UButton
                    v-if="form.password"
                    variant="link"
                    size="sm"
                    color="neutral"
                    icon="i-hugeicons-copy-01"
                    aria-label="Şifreyi kopyala"
                    @click="copyPassword"
                  />
                  <UButton
                    variant="link"
                    size="sm"
                    color="neutral"
                    icon="i-hugeicons-refresh"
                    aria-label="Yeni rastgele şifre üret"
                    @click="regeneratePassword"
                  />
                  <UButton
                    variant="link"
                    size="sm"
                    color="neutral"
                    :icon="showPassword ? 'i-hugeicons-view-off-slash' : 'i-hugeicons-view'"
                    :aria-label="showPassword ? 'Şifreyi gizle' : 'Şifreyi göster'"
                    @click="showPassword = !showPassword"
                  />
                </template>
              </UInput>
            </UFormField>
          </form>
        </template>
        <template #footer>
          <div class="flex w-full justify-end gap-2 max-lg:gap-3 max-lg:pb-[env(safe-area-inset-bottom)] max-lg:*:flex-1">
            <UButton variant="ghost" :size="mobile ? 'xl' : 'md'" @click="open = false">Vazgeç</UButton>
            <UButton type="submit" form="user-form" :size="mobile ? 'xl' : 'md'" :loading="saving">{{ editing ? 'Kaydet' : 'Kullanıcı ekle' }}</UButton>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
