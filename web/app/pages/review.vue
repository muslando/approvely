<script setup lang="ts">
import type { User } from '~/types/api'

/**
 * Client approval desk: first awaiting item opens; after a decision the next
 * awaiting item opens; when none are left, an empty state.
 */
useHead({ title: 'Onayımı bekleyen · Approvely' })
const user = useSanctumUser<User>()
if (user.value?.role === 'account_manager') await navigateTo('/queue', { replace: true })

const route = useRoute()
const router = useRouter()
const { groups, actionable, refresh } = await useApprovalQueue()
const activeId = computed(() => Number(route.query.id) || actionable.value[0] || null)
const select = (id: number) => router.replace({ query: { id } })

async function onChanged() {
  const decided = activeId.value
  await refresh()
  // Move on to the next awaiting item; stay if the current one still awaits me.
  if (decided && !actionable.value.includes(decided)) router.replace({ query: actionable.value[0] ? { id: actionable.value[0] } : {} })
}
</script>

<template>
  <UDashboardPanel id="review" :ui="{ body: 'p-0 sm:p-0 sm:pt-0 sm:pb-0 gap-0 lg:overflow-hidden' }">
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
        <div class="min-w-0 lg:overflow-y-auto">
          <ApprovalDetail v-if="activeId" :id="activeId" mode="client" @changed="onChanged" />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
