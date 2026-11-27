<script setup lang="ts">
import type { Content, User } from '~/types/api'

/**
 * Mobile stand-in for ApprovalTable: one tappable card per content, nothing scrolls sideways.
 * Title, customer · channel, then status and due date; my-turn cards get the flame bar.
 */
withDefaults(defineProps<{ items: Content[], showCustomer?: boolean }>(), { showCustomer: true })
const me = useSanctumUser<User>()
const mine = (c: Content) => !!me.value && me.value.role === 'account_manager' && isMyTurn(c, me.value.id)
</script>

<template>
  <!-- Mobile: same 16px rhythm as every other card stack -->
  <ul class="space-y-4">
    <li v-for="c in items" :key="c.id">
      <NuxtLink
        :to="`/contents/${c.id}`"
        class="relative block rounded-[14px] bg-white px-4 py-3.5 ring-1 ring-line transition-colors active:bg-thead"
      >
        <span v-if="mine(c)" class="absolute inset-y-3.5 left-0 w-[3px] rounded-full bg-flame-500" aria-label="Sıra sende" />
        <span class="flex items-start gap-3">
          <span class="min-w-0 flex-1">
            <b class="line-clamp-2 text-[15px] leading-snug font-semibold text-ink">{{ c.title }}</b>
            <span class="mt-1 flex min-w-0 items-center gap-1.5 text-[13px] text-muted">
              <template v-if="showCustomer && c.customer"><span class="truncate">{{ c.customer.name }}</span><span aria-hidden="true">·</span></template>
              <BaseChannelIcon :type="c.type" label :size="14" />
            </span>
          </span>
          <!-- Mobile: only real images; an empty placeholder would just cost a line of width -->
          <ApprovalThumb v-if="c.image_url" :src="c.image_url" :size="48" />
        </span>
        <span class="mt-2.5 flex items-center justify-between gap-3">
          <BaseStatusDot :status="c.status" label class="text-[13px]" />
          <span class="text-[13px] whitespace-nowrap" :class="c.is_overdue ? 'font-medium text-late' : 'text-stone-700'">
            {{ c.is_overdue ? `Gecikti · ${formatDate(c.due_date)}` : dueLabel(c.due_date, false) }}
          </span>
        </span>
      </NuxtLink>
    </li>
  </ul>
</template>
