<script setup lang="ts">
import type { User } from '~/types/api'

/** AM approval queue: opens the first "my turn" item; ?id= switches without a page load. */
useHead({ title: 'Onay kuyruğu · Approvely' })
const user = useSanctumUser<User>()
if (user.value?.role === 'client') await navigateTo('/review', { replace: true })

const route = useRoute()
const router = useRouter()
// With ?id= the detail loads alongside the queue; without it, the queue picks the item.
const [{ groups, actionable, refresh }] = await Promise.all([
  useApprovalQueue(),
  route.query.id ? useContentDetail(Number(route.query.id)) : null,
])
const activeId = computed(() => Number(route.query.id) || actionable.value[0] || null)
const select = (id: number) => router.replace({ query: { id } })
</script>

<template>
  <UDashboardPanel id="queue" :ui="{ body: 'p-0 sm:p-0 sm:pt-0 sm:pb-0 gap-0 lg:[scrollbar-gutter:auto] lg:overflow-hidden' }">
    <template #body>
      <div v-if="!activeId" class="p-4 sm:p-8">
        <BaseCard>
          <BaseEmpty icon="i-hugeicons-checkmark-circle-02" title="Sıranda iş yok" description="Müşteri bir karar verdiğinde ya da yeni taslak atandığında burada görünecek.">
            <template #action><UButton to="/contents" variant="outline">Tüm içerikler</UButton></template>
          </BaseEmpty>
        </BaseCard>
      </div>
      <div v-else class="lg:grid lg:h-full lg:grid-cols-[300px_minmax(0,1fr)]">
        <ApprovalQueue :groups="groups" :active-id="activeId" title="Kuyruk" @select="select" />
        <div class="min-w-0 lg:overflow-y-auto lg:[scrollbar-gutter:stable]">
          <ApprovalDetail :id="activeId" mode="am" @changed="refresh()" />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
