<script setup lang="ts">
import type { ClientDashboard, User } from '~/types/api'

/**
 * Approver's home: a greeting, what waits for their decision (with one clear way in),
 * where the rest of their content stands, and what happened lately.
 */
const user = useSanctumUser<User>()
const { request } = useApi()
const { data, status } = await useAsyncData('client-home', () => request<ClientDashboard>('/api/dashboard'))
const dimmed = useSlowPending(status)

const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '')
const todayLabel = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', weekday: 'long', timeZone: 'Europe/Istanbul' }).format(new Date())
const waiting = computed(() => data.value?.kpis.in_review ?? 0)
const lateCount = computed(() => (data.value?.awaiting ?? []).filter(c => c.is_overdue).length)
</script>

<template>
  <UDashboardPanel id="client-home">
    <template #body>
      <BasePageHeader :title="`${greeting(new Date())}, ${firstName}`" :subtitle="`${user?.customer?.name ?? ''} · ${todayLabel}`" />

      <div v-if="data" class="flex flex-col gap-8" :class="['transition-opacity duration-200', dimmed && 'opacity-60']">
        <!-- What needs me: one sentence, one button -->
        <section class="flex flex-wrap items-center gap-x-6 gap-y-4 rounded-[16px] px-5 py-5 ring-1 sm:px-6" :class="waiting ? 'bg-flame-50 ring-[#fde0cc]' : 'bg-white ring-line'">
          <div class="min-w-0 flex-1">
            <p class="text-[20px] leading-tight font-semibold text-ink">
              <template v-if="waiting">{{ waiting }} içerik onayını bekliyor</template>
              <template v-else>Onayını bekleyen içerik yok</template>
            </p>
            <p class="mt-1.5 text-[14px] text-pretty text-muted">
              <template v-if="waiting">Metni okuyup onaylayabilir ya da değişmesini istediğin cümleyi seçip not bırakabilirsin.<b v-if="lateCount" class="font-medium text-late">{{ ' ' }}{{ lateCount }} tanesinin yayın tarihi geçti.</b></template>
              <template v-else>Ajans yeni bir içerik gönderdiğinde burada göreceksin.</template>
            </p>
          </div>
          <UButton v-if="waiting" to="/review" size="xl" trailing-icon="i-hugeicons-arrow-right-02" class="max-lg:h-12 max-lg:w-full">İncelemeye başla</UButton>
        </section>

        <div class="grid grid-cols-2 gap-3.5 max-lg:gap-4 lg:grid-cols-4">
          <BaseStat label="Onayını bekleyen" :value="data.kpis.in_review" />
          <BaseStat label="Ajansta düzeltiliyor" :value="data.kpis.revision_requested" />
          <BaseStat label="Onayladığın" :value="data.kpis.approved" />
          <BaseStat label="Yayında" :value="data.kpis.published" />
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
          <section>
            <header class="mb-3 flex items-baseline gap-2.5">
              <h2 class="text-[15px] font-semibold text-ink">Sırada</h2>
              <span class="text-[13px] text-muted">yayın tarihine göre</span>
              <NuxtLink v-if="waiting" to="/review" class="ml-auto inline-flex items-center text-[13px] font-medium text-ink hover:underline max-lg:-my-3 max-lg:h-11 max-lg:text-[14px]">Tümü →</NuxtLink>
            </header>
            <ApprovalCardList v-if="data.awaiting.length" :items="data.awaiting.slice(0, 5)" :show-customer="false" />
            <BaseCard v-else>
              <BaseEmpty compact icon="i-hugeicons-checkmark-circle-02" title="Her şey güncel" />
            </BaseCard>
          </section>

          <section>
            <h2 class="mb-3 text-[15px] font-semibold text-ink">Son hareketler</h2>
            <BaseCard>
              <ApprovalTimeline v-if="data.recent_transitions.length" :items="data.recent_transitions.slice(0, 6)" show-content />
              <BaseEmpty v-else compact icon="i-hugeicons-activity-01" title="Henüz hareket yok" />
            </BaseCard>
          </section>
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
