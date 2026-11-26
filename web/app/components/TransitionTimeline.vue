<script setup lang="ts">
import type { Transition } from '~/types/api'

defineProps<{ items: Transition[], showContent?: boolean }>()
const { dot } = useStatus()

function verb(t: Transition): string {
  if (!t.from) return 'İçeriği oluşturdu'
  switch (t.to) {
    case 'in_review': return t.from === 'revision_requested' ? 'Tekrar onaya gönderdi' : 'Onaya gönderdi'
    case 'revision_requested': return 'Revizyon istedi'
    case 'approved': return 'Onayladı'
    case 'published': return 'Yayına aldı'
    default: return t.to_label
  }
}
</script>

<template>
  <ol class="relative space-y-4 before:absolute before:top-1.5 before:bottom-1.5 before:left-[5px] before:w-px before:bg-zinc-200">
    <li v-for="t in items" :key="t.id" class="relative flex gap-3 pl-0">
      <span class="relative z-10 mt-1.5 size-[11px] shrink-0 rounded-full ring-4 ring-white" :class="dot(t.to)" />
      <div class="min-w-0 text-sm">
        <div class="text-zinc-900">
          <span class="font-medium">{{ t.user?.name }}</span>
          <span class="text-zinc-600"> · {{ verb(t) }}</span>
          <span v-if="t.from && t.to === 'in_review'" class="text-zinc-400"> (v{{ t.version }})</span>
        </div>
        <NuxtLink v-if="showContent && t.content_title" :to="`/contents/${t.content_id}`" class="block text-xs text-primary-600 hover:underline">
          {{ t.content_title }}
        </NuxtLink>
        <p v-if="t.note" class="mt-1 rounded-md bg-orange-50 px-2.5 py-1.5 text-sm text-orange-900 text-pretty">“{{ t.note }}”</p>
        <time class="block text-xs text-zinc-400 tabular-nums">{{ formatDateTime(t.created_at) }}</time>
      </div>
    </li>
  </ol>
</template>
