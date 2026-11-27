<script setup lang="ts">
/** Content detail with the queue on the left (AM: my turn + with client; client: awaiting me). */
const route = useRoute()
const id = computed(() => Number(route.params.id))
// The id is known: load the detail alongside the queue rather than after it.
const [{ groups, refresh, isAm }] = await Promise.all([useApprovalQueue(), useContentDetail(id)])
useHead({ title: 'İçerik · Approvely' })
</script>

<template>
  <UDashboardPanel id="content-detail" :ui="{ body: 'p-0 sm:p-0 sm:pt-0 sm:pb-0 gap-0 lg:[scrollbar-gutter:auto] lg:overflow-hidden' }">
    <template #body>
      <div class="lg:grid lg:h-full lg:grid-cols-[300px_minmax(0,1fr)]">
        <ApprovalQueue :groups="groups" :active-id="id" :title="isAm ? 'Kuyruk' : 'Onayını bekleyen'" @select="i => navigateTo(`/contents/${i}`)" />
        <div class="min-w-0 lg:overflow-y-auto lg:[scrollbar-gutter:stable]">
          <ApprovalDetail :id="id" :mode="isAm ? 'am' : 'client'" @changed="refresh()" />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
