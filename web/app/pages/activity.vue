<script setup lang="ts">
import type { Transition, User } from '~/types/api'

useHead({ title: 'Aktivite · Approvely' })

const user = useSanctumUser<User>()
const isAm = computed(() => user.value?.role === 'account_manager')
const { request } = useApi()

const scope = ref<'mine' | 'all'>('all')
const filter = ref<string>('all')

const { data, status } = await useAsyncData(
  'activity-page',
  () => request<Transition[]>('/api/activity', { query: { limit: 100, scope: isAm.value ? scope.value : undefined } }),
  { watch: [scope] },
)

const items = computed(() => (data.value ?? []).filter(t => filter.value === 'all' || t.to === filter.value))

// Group by calendar day: Bugün / Dün / date.
const groups = computed(() => {
  const fmt = new Intl.DateTimeFormat('tr-TR', { weekday: 'long', day: 'numeric', month: 'long' })
  const today = new Date().toDateString()
  const yesterday = new Date(Date.now() - 86_400_000).toDateString()
  const out: { label: string, items: Transition[] }[] = []
  for (const t of items.value) {
    const d = new Date(t.created_at)
    const key = d.toDateString() === today ? 'Bugün' : d.toDateString() === yesterday ? 'Dün' : fmt.format(d)
    const last = out.at(-1)
    if (last?.label === key) last.items.push(t)
    else out.push({ label: key, items: [t] })
  }
  return out
})

const filters = [
  { label: 'Tümü', value: 'all' },
  { label: 'Onaya', value: 'in_review' },
  { label: 'Revizyon', value: 'revision_requested' },
  { label: 'Onaylanan', value: 'approved' },
  { label: 'Yayınlanan', value: 'published' },
]
</script>

<template>
  <UDashboardPanel id="activity">
    <template #header>
      <TopBar :crumbs="[{ label: 'Aktivite' }]" />
    </template>

    <template #body>
      <PageTitle title="Aktivite" description="Kim, hangi içeriği, ne zaman ilerletti.">
        <template #actions>
          <UButton variant="outline" icon="i-hugeicons-calendar-03" to="/calendar">Takvim</UButton>
          <UButton to="/contents" icon="i-hugeicons-files-02">İçerikler</UButton>
        </template>
        <template #toolbar>
          <Segmented v-model="filter" label="Olay türü" :items="filters" />
          <Segmented
            v-if="isAm"
            v-model="scope"
            label="Kapsam"
            :items="[{ label: 'Bana atananlar', value: 'mine' }, { label: 'Tüm ajans', value: 'all' }]"
          />
        </template>
      </PageTitle>

      <div v-if="status === 'pending' && !data" class="space-y-3">
        <USkeleton v-for="i in 6" :key="i" class="h-16 rounded-md" />
      </div>

      <div v-else-if="!groups.length" class="surface">
        <EmptyState icon="i-hugeicons-activity-01" title="Bu filtrede hareket yok." />
      </div>

      <section v-for="g in groups" :key="g.label">
        <h2 class="mb-2 px-1 text-xs font-medium tracking-[0.06em] text-stone-500 uppercase first-letter:uppercase">{{ g.label }}</h2>
        <div class="surface overflow-hidden">
          <ActivityFeed :items="g.items" />
        </div>
      </section>
    </template>
  </UDashboardPanel>
</template>
