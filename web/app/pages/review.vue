<script setup lang="ts">
import type { Status, User } from '~/types/api'

useHead({ title: 'Onayımı bekleyen · Approvely' })
const user = useSanctumUser<User>()
if (user.value?.role === 'account_manager') await navigateTo('/queue', { replace: true })

const route = useRoute()
const router = useRouter()
// With ?id= the detail loads alongside the queue; without it, the queue picks the item.
const [{ groups, actionable, refresh }] = await Promise.all([
  useApprovalQueue(),
  route.query.id ? useContentDetail(Number(route.query.id)) : null,
])
const activeId = computed(() => Number(route.query.id) || actionable.value[0] || null)
const select = (id: number) => router.replace({ query: { id } })

const nextId = computed(() => actionable.value.find(id => id !== activeId.value))

async function onChanged(status?: Status) {
  const decided = activeId.value
  if (status === 'approved' && decided) {
    if (!route.query.id) await select(decided)
    await refresh()
    return
  }
  await refresh()
  // Move on to the next awaiting item; stay if the current one still awaits me.
  if (decided && !actionable.value.includes(decided)) router.replace({ query: actionable.value[0] ? { id: actionable.value[0] } : {} })
}
</script>

<template>
  <UDashboardPanel id="review" :ui="{ body: 'p-0 sm:p-0 sm:pt-0 sm:pb-0 gap-0 lg:[scrollbar-gutter:auto] lg:overflow-hidden' }">
    <template #body>
      <div v-if="!actionable.length && !route.query.id" class="p-4 sm:p-8">
        <BaseCard>
          <BaseEmpty icon="i-hugeicons-checkmark-circle-02" title="Onayını bekleyen içerik yok" description="Ajansın yeni içerik gönderdiğinde burada göreceksin.">
            <template #action><UButton to="/contents" variant="outline">Tüm içerikler</UButton></template>
          </BaseEmpty>
        </BaseCard>
      </div>
      <div v-else class="lg:grid lg:h-full lg:grid-cols-[300px_minmax(0,1fr)]">
        <ApprovalQueue :groups="groups" :active-id="activeId" title="Onayını bekleyen" @select="select" />
        <div class="min-w-0 lg:overflow-y-auto lg:[scrollbar-gutter:stable]">
          <ApprovalDetail v-if="activeId" :id="activeId" mode="client" @changed="onChanged">
            <template #after-approval>
              <UButton v-if="nextId" variant="outline" @click="select(nextId)">Sıradaki içeriğe geç</UButton>
            </template>
          </ApprovalDetail>
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
