<script setup lang="ts">
import type { Content, User } from '~/types/api'

/**
 * Contents table (icerikler-v6): square header strip (#F7F7F6, top/bottom rule),
 * my-turn rows get a short rounded flame bar on the left, overdue dates are red.
 */
withDefaults(defineProps<{ items: Content[], showCustomer?: boolean }>(), { showCustomer: true })
const me = useSanctumUser<User>()
const mine = (c: Content) => !!me.value && me.value.role === 'account_manager' && isMyTurn(c, me.value.id)
const th = 'border-y border-line-2 bg-thead px-3 py-[9px] text-left text-xs font-medium whitespace-nowrap text-muted'
</script>

<template>
  <div class="overflow-x-auto" data-audit-scroll-ok>
    <table class="w-full min-w-[1150px] table-fixed border-separate border-spacing-0 text-[13.5px]">
      <colgroup>
        <col>
        <col v-if="showCustomer" class="w-[150px]">
        <col class="w-[170px]">
        <col class="w-[160px]">
        <col class="w-[150px]">
        <col class="w-[72px]">
        <col class="w-[150px]">
      </colgroup>
      <thead>
        <tr>
          <th :class="th">Başlık</th>
          <th v-if="showCustomer" :class="th">Müşteri</th>
          <th :class="th">Atanan</th>
          <th :class="th">Durum</th>
          <th :class="th">Kanal</th>
          <th :class="th">Sürüm</th>
          <th :class="th">Teslim</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="c in items" :key="c.id" class="group cursor-pointer" @click="navigateTo(`/contents/${c.id}`)">
          <td class="relative border-b border-line-2 px-3 py-[13px] group-hover:bg-thead/60">
            <span v-if="mine(c)" class="absolute inset-y-2.5 left-0 w-0.5 rounded-full bg-flame-500" title="Sıra sende" aria-label="Sıra sende" />
            <!-- Image at the cell's right edge, only when there is one: titles stay aligned, empty rows stay clean -->
            <span class="flex min-w-0 items-center justify-between gap-3">
              <NuxtLink :to="`/contents/${c.id}`" class="block truncate font-medium text-ink" :title="c.title" @click.stop>{{ c.title }}</NuxtLink>
              <ApprovalThumb v-if="c.image_url" :src="c.image_url" :size="28" class="-my-1.5" />
            </span>
          </td>
          <td v-if="showCustomer" class="truncate border-b border-line-2 px-3 py-[13px] text-stone-700 group-hover:bg-thead/60">{{ c.customer?.name }}</td>
          <td class="border-b border-line-2 px-3 py-[13px] text-stone-700 group-hover:bg-thead/60">
            <span v-if="c.assignee" class="flex min-w-0 items-center gap-2">
              <BaseAvatar :name="c.assignee.name" :src="c.assignee.avatar_url" :size="22" />
              <span class="truncate">{{ c.assignee.name }}</span>
            </span>
            <span v-else class="text-muted">—</span>
          </td>
          <td class="border-b border-line-2 px-3 py-[13px] group-hover:bg-thead/60"><BaseStatusDot :status="c.status" label class="text-[13px]" /></td>
          <td class="border-b border-line-2 px-3 py-[13px] text-stone-700 group-hover:bg-thead/60"><BaseChannelIcon :type="c.type" label :size="15" /></td>
          <td class="border-b border-line-2 px-3 py-[13px] text-stone-700 group-hover:bg-thead/60">{{ c.version ? `v${c.version}` : '—' }}</td>
          <td class="border-b border-line-2 px-3 py-[13px] whitespace-nowrap group-hover:bg-thead/60" :class="c.is_overdue ? 'text-late' : 'text-stone-700'">
            {{ c.is_overdue ? `${formatDate(c.due_date)} · gecikti` : dueLabel(c.due_date, false) }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
