<script setup lang="ts">
import type { ContentType, Customer, MediaItem, Paginated, User } from '~/types/api'
import { backendUrl } from '~/utils/backend'

/**
 * Media: every content's AI image as a gallery, newest first.
 * The AM sees current images; a client sees only what went out for review (server rule).
 * Filters live in the query string (customer_id, type, q) like the contents list.
 */
useHead({ title: 'Medya · Approvely' })

const route = useRoute()
const router = useRouter()
const user = useSanctumUser<User>()
const { request } = useApi()
const isAm = computed(() => user.value?.role === 'account_manager')
const mobile = useIsMobile()

const q = (k: string) => (typeof route.query[k] === 'string' ? route.query[k] as string : '')
const customerId = computed(() => q('customer_id'))
const types = computed(() => q('type').split(',').filter(Boolean) as ContentType[])

function set(patch: Record<string, string | undefined>) {
  const next: Record<string, string> = {}
  for (const [k, v] of Object.entries({ ...route.query, ...patch })) if (typeof v === 'string' && v) next[k] = v
  router.replace({ query: next })
}

const search = ref(q('q'))
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(timer)
  timer = setTimeout(() => set({ q: v.trim() || undefined }), 300)
})

const PER_PAGE = 24
const fetchPage = (page: number) => request<Paginated<MediaItem>>('/api/media', {
  query: {
    page,
    per_page: PER_PAGE,
    customer_id: isAm.value ? customerId.value || undefined : undefined,
    type: types.value.join(',') || undefined,
    q: q('q') || undefined,
  },
})

// First page via useAsyncData (SSR + filter watching); "Daha fazla" appends the next pages.
const { data, status: loadStatus } = await useAsyncData('media-index', () => fetchPage(1), {
  watch: [customerId, () => route.query.type, () => route.query.q],
})
const extra = ref<MediaItem[]>([])
const lastPage = ref<Paginated<MediaItem>['meta'] | null>(null)
watch(data, () => { extra.value = []; lastPage.value = null })
const items = computed(() => [...(data.value?.data ?? []), ...extra.value])
const meta = computed(() => lastPage.value ?? data.value?.meta)
const total = computed(() => data.value?.meta.total ?? 0)
const loadingMore = ref(false)
async function loadMore() {
  if (!meta.value || loadingMore.value) return
  loadingMore.value = true
  try {
    const res = await fetchPage(meta.value.current_page + 1)
    extra.value.push(...res.data)
    lastPage.value = res.meta
  }
  finally { loadingMore.value = false }
}

const { data: customers } = await useAsyncData('media-customers', async () => {
  if (!isAm.value) return [] as Customer[]
  const res = await request<Customer[] | { data: Customer[] }>('/api/customers')
  return Array.isArray(res) ? res : res.data
})

const customerItems = computed(() => [{ label: 'Tümü', value: 'all' }, ...(customers.value ?? []).map(c => ({ label: c.name, value: String(c.id) }))])
const channelItems = CHANNELS.map(c => ({ label: c.label, value: c.value, icon: c.icon }))
const customerModel = computed({ get: () => customerId.value || 'all', set: v => set({ customer_id: v && v !== 'all' ? v : undefined }) })
const typeModel = computed({ get: () => types.value, set: (v: ContentType[]) => set({ type: v.join(',') || undefined }) })
const filtered = computed(() => !!(customerId.value || types.value.length || q('q')))

const subtitle = computed(() => {
  if (!isAm.value) return `Onayınıza gelen ${total.value} görsel`
  const n = new Set(items.value.map(i => i.customer.id)).size
  return customerId.value || !n ? `${total.value} AI görseli` : `${total.value} AI görseli · ${n} müşteri`
})

// Lightbox: arrow keys step through the loaded items.
// Open state is separate from the index: closing keeps the last item rendered while the dialog
// animates out, instead of emptying it first (title and image vanished before the shell did).
const lightbox = ref(false)
const openIndex = ref<number | null>(null)
const open = computed(() => (openIndex.value === null ? null : items.value[openIndex.value] ?? null))
function show(i: number) {
  openIndex.value = i
  lightbox.value = true
}
// Direction of the last step (1 = next, -1 = previous): the slide comes from that side.
const dir = ref(1)
function step(d: number) {
  if (!lightbox.value || openIndex.value === null) return
  const next = openIndex.value + d
  if (next < 0 || next >= items.value.length) return
  dir.value = d
  openIndex.value = next
}
// Warm the neighbours so a step crossfades into a decoded image, not an empty frame.
watch(openIndex, (i) => {
  if (i === null || !import.meta.client) return
  for (const n of [items.value[i - 1], items.value[i + 1]]) if (n) new Image().src = backendUrl(n.url)!
})
defineShortcuts({ arrowleft: () => step(-1), arrowright: () => step(1) })
</script>

<template>
  <UDashboardPanel id="media">
    <template #body>
      <BasePageHeader title="Medya" :subtitle="subtitle" />

      <div class="-mt-2 flex flex-wrap items-center gap-2.5">
        <BaseSearchInput v-model="search" placeholder="İçerik başlığında ara" class="w-full sm:w-64" aria-label="İçerik başlığında ara" />
        <USelectMenu
          v-if="isAm"
          v-model="customerModel"
          :items="customerItems"
          value-key="value"
          :search-input="false"
          class="max-sm:flex-1 sm:w-48"
          aria-label="Müşteri"
        >
          <template #default>
            <span class="truncate">Müşteri: {{ customerItems.find(i => i.value === customerModel)?.label ?? 'Tümü' }}</span>
          </template>
        </USelectMenu>
        <USelectMenu
          v-model="typeModel"
          :items="channelItems"
          value-key="value"
          multiple
          :search-input="false"
          class="max-sm:flex-1 sm:w-44"
          aria-label="Kanal"
        >
          <template #default>
            <span class="truncate">{{ types.length ? `Kanal: ${types.map(t => channel(t).label).join(', ')}` : 'Kanal' }}</span>
          </template>
          <template #item-leading="{ item }">
            <UIcon :name="item.icon" class="size-4" :class="channel(item.value).group === 'other' && 'text-stone-500'" />
          </template>
        </USelectMenu>
      </div>

      <div :aria-busy="loadStatus === 'pending'">
        <ul v-if="items.length" class="mt-1 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
          <li v-for="(m, i) in items" :key="m.id">
            <button
              type="button"
              class="group isolate block w-full overflow-hidden rounded-[14px] bg-white text-left ring-1 ring-line transition-shadow hover:ring-stone-300 focus-visible:outline-2 focus-visible:outline-ink"
              :aria-label="`${m.content.title} görselini aç`"
              @click="show(i)"
            >
              <!-- will-change keeps the image on its own layer: without it the browser promotes it when the
                   hover starts and drops it when it ends, and that 1px re-raster reads as a stutter.
                   Safari does not clip such a layer with the card's overflow + border-radius, so the
                   top corners poked out square; clip-path does clip it. -->
              <span class="block aspect-[4/3] overflow-hidden bg-thead [clip-path:inset(0_round_14px_14px_0_0)]">
                <img
                  :src="backendUrl(m.url)!"
                  alt=""
                  loading="lazy"
                  decoding="async"
                  class="size-full object-cover transition-transform duration-300 ease-out will-change-transform group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                >
              </span>
              <span class="block px-3.5 pt-3 pb-3.5 max-sm:px-3 max-sm:pt-2.5 max-sm:pb-3">
                <b class="block truncate text-[14px] font-semibold text-ink">{{ m.content.title }}</b>
                <span class="mt-1 flex min-w-0 items-center gap-1.5 text-[12.5px] text-muted">
                  <BaseChannelIcon :type="m.content.type" :size="13" class="shrink-0" />
                  <span class="truncate">{{ isAm ? m.customer.name : channel(m.content.type).label }}</span>
                </span>
                <span class="mt-2.5 flex items-center justify-between gap-2 max-sm:hidden">
                  <BaseStatusDot :status="m.content.status" label class="text-[12.5px]" />
                  <span class="text-[12.5px] whitespace-nowrap text-faint tabular-nums">{{ formatDate(m.created_at) }}</span>
                </span>
              </span>
            </button>
          </li>
        </ul>

        <div v-if="meta && meta.current_page < meta.last_page" class="mt-5 flex justify-center">
          <UButton variant="outline" :loading="loadingMore" @click="loadMore">Daha fazla göster</UButton>
        </div>

        <BaseEmpty
          v-if="!items.length && loadStatus !== 'pending'"
          :icon="filtered ? 'i-hugeicons-search-remove' : 'i-hugeicons-image-01'"
          :title="filtered ? 'Filtrelere uyan görsel yok' : 'Henüz görsel yok'"
          :description="filtered ? 'Filtreleri değiştirin ya da temizleyin.' : isAm ? 'Bir içerikte “Görsel oluştur” ile üretilen görseller burada toplanır.' : 'Onayınıza gönderilen içeriklerin görselleri burada görünür.'"
        >
          <template v-if="filtered" #action>
            <UButton variant="outline" @click="search = ''; router.replace({ query: {} })">Filtreleri temizle</UButton>
          </template>
        </BaseEmpty>
      </div>

      <UModal
        v-model:open="lightbox"
        :title="open?.content.title ?? 'Görsel'"
        :fullscreen="mobile"
        :transition="!mobile"
        :ui="{
          // No ring/divider: the image runs edge to edge, so they read as a frame around it; the shadow separates the dialog.
          // Rounded only on desktop: fullscreen on mobile, round corners would leave notches at the top of the screen.
          // Mobile: the default scale-in/out shrinks a fullscreen sheet and drags its header down; a plain fade instead.
          content: ['divide-y-0 ring-0 sm:max-w-[880px] sm:rounded-[14px]', mobile && 'data-[state=open]:animate-[fade-in_150ms_var(--ease-out)] data-[state=closed]:animate-[fade-out_150ms_var(--ease-out)]'].filter(Boolean).join(' '),
          body: 'p-0 sm:p-0',
        }"
      >
        <template #body>
          <div v-if="open" class="flex flex-col">
            <!-- Fixed-height stage: portrait and landscape images letterbox inside it, so stepping never resizes the dialog.
                 Old and new image overlap and crossfade (no out-in gap); the new one slides in from the side you stepped to. -->
            <div class="relative h-[62svh] overflow-hidden bg-thead" :style="{ '--slide': `${16 * dir}px` }">
              <Transition
                enter-active-class="transition-[opacity,translate] duration-[220ms] ease-out motion-reduce:transition-opacity"
                leave-active-class="transition-[opacity,translate] duration-[220ms] ease-out motion-reduce:transition-opacity"
                enter-from-class="opacity-0 translate-x-(--slide) motion-reduce:translate-x-0"
                leave-to-class="opacity-0 -translate-x-(--slide) motion-reduce:translate-x-0"
              >
                <img :key="open.id" :src="backendUrl(open.url)!" :alt="open.content.title" class="absolute inset-0 size-full object-contain">
              </Transition>
              <template v-if="items.length > 1">
                <UButton
                  icon="i-hugeicons-arrow-left-01"
                  color="neutral"
                  variant="outline"
                  class="absolute top-1/2 left-6 -translate-y-1/2 bg-white max-sm:hidden"
                  :disabled="openIndex === 0"
                  aria-label="Önceki görsel"
                  @click="step(-1)"
                />
                <UButton
                  icon="i-hugeicons-arrow-right-01"
                  color="neutral"
                  variant="outline"
                  class="absolute top-1/2 right-6 -translate-y-1/2 bg-white max-sm:hidden"
                  :disabled="openIndex === items.length - 1"
                  aria-label="Sonraki görsel"
                  @click="step(1)"
                />
              </template>
            </div>
            <!-- Same 24px edge as the modal header (p-4 sm:px-6): title, arrows, info and button share one line -->
            <div class="flex flex-wrap items-start justify-between gap-4 p-4 sm:px-6 sm:py-5">
              <dl class="min-w-0 flex-1 space-y-3 text-[13.5px]">
                <!-- min-h-8 = the button's height, so this line centres on it -->
                <div class="flex min-h-8 flex-wrap items-center gap-x-3 gap-y-1.5 text-stone-700">
                  <span v-if="isAm">{{ open.customer.name }}</span>
                  <BaseChannelIcon :type="open.content.type" label :size="14" />
                  <BaseStatusDot :status="open.content.status" label class="text-[13px]" />
                  <span v-if="open.content.version" class="tabular-nums">v{{ open.content.version }}</span>
                  <span class="text-muted tabular-nums">{{ formatDateTime(open.created_at) }}</span>
                </div>
                <div v-if="open.prompt">
                  <dt class="text-xs font-medium text-muted">Görsel promptu</dt>
                  <dd class="mt-1 text-pretty text-ink">{{ open.prompt }}</dd>
                </div>
              </dl>
              <UButton :to="`/contents/${open.content.id}`" trailing-icon="i-hugeicons-arrow-right-02" class="max-sm:w-full max-sm:justify-center">
                İçeriğe git
              </UButton>
            </div>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
