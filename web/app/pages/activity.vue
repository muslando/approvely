<script setup lang="ts">
import type { User } from '~/types/api'
import type { ActivityActor } from '~/composables/useActivity'

/** Who did what, newest first, grouped by day (kalan-ekranlar-v1 §4). */
useHead({ title: 'Hareketler · Approvely' })
const user = useSanctumUser<User>()
const isAm = computed(() => user.value?.role === 'account_manager')

const actor = ref<ActivityActor>('all')
const { groups, status } = await useActivity(actor)
const dimmed = useSlowPending(status)
const timeFmt = new Intl.DateTimeFormat('tr-TR', { timeZone: 'Europe/Istanbul', hour: '2-digit', minute: '2-digit' })
</script>

<template>
  <UDashboardPanel id="activity">
    <template #body>
      <BasePageHeader class="w-full max-w-3xl" title="Hareketler" subtitle="Onay akışındaki tüm adımlar, en yenisi üstte.">
        <template v-if="isAm" #actions>
          <BaseSegmented
            v-model="actor"
            label="Kimin hareketleri"
            :options="[{ value: 'all', label: 'Tümü' }, { value: 'client', label: 'Müşteri kararları' }, { value: 'me', label: 'Benim' }]"
          />
        </template>
      </BasePageHeader>

      <BaseCard v-if="!groups.length">
        <BaseEmpty icon="i-hugeicons-activity-01" title="Bu filtrede hareket yok" />
      </BaseCard>

      <div v-else class="max-w-3xl space-y-7" :class="['transition-opacity duration-200', dimmed && 'opacity-60']">
        <section v-for="g in groups" :key="g.label">
          <h2 class="mb-2 text-[11px] font-medium tracking-[0.06em] text-faint uppercase">{{ g.label }}</h2>
          <BaseCard :padded="false" class="overflow-hidden">
            <ul class="divide-y divide-line-2">
              <li v-for="t in g.items" :key="t.id">
                <NuxtLink :to="`/contents/${t.content_id}`" class="flex gap-3 px-[18px] py-3.5 hover:bg-thead/60">
                  <BaseAvatar :name="t.user?.name" :src="t.user?.avatar_url" :tone="t.user?.role === 'client' ? 'client' : 'am'" :status="t.to" class="mt-0.5" />
                  <div class="min-w-0 flex-1 text-[13.5px] leading-snug max-lg:text-[14.5px]">
                    <p class="text-pretty">
                      <b class="font-semibold text-ink">{{ t.user?.name ?? 'Sistem' }}</b>
                      <span class="text-muted">{{ ` ${transitionVerb(t)} ` }}</span>
                      <b class="font-medium text-ink">{{ t.content_title }}</b>
                    </p>
                    <p class="mt-0.5 text-xs text-faint max-lg:mt-1 max-lg:text-[13px]">{{ t.content_customer }}<template v-if="t.version"> · v{{ t.version }}</template></p>
                    <q v-if="t.note" class="mt-2 block rounded-[8px] bg-side px-2.5 py-1.5 text-[12.5px] whitespace-pre-line text-stone-600 before:content-none after:content-none">{{ t.note }}</q>
                  </div>
                  <span class="shrink-0 text-xs text-faint">{{ timeFmt.format(new Date(t.created_at)) }}</span>
                </NuxtLink>
              </li>
            </ul>
          </BaseCard>
        </section>
      </div>
    </template>
  </UDashboardPanel>
</template>
