<script setup lang="ts">
import type { Transition } from '~/types/api'

/** Status changes as a compact feed: avatar, sentence, content, note, time. */
defineProps<{ items: Transition[] }>()
const { dot } = useStatus()
</script>

<template>
  <ul class="divide-y divide-stone-100">
    <li v-for="t in items" :key="t.id">
      <NuxtLink :to="`/contents/${t.content_id}`" class="flex gap-3 px-5 py-3.5 transition-colors duration-150 hover:bg-stone-50">
        <InitialsAvatar :name="t.user?.name" size="sm" class="mt-0.5" />
        <div class="min-w-0 flex-1 text-[13px]">
          <p class="text-pretty text-stone-500">
            <span class="font-medium text-ink">{{ t.user?.name }}</span>
            {{ transitionVerb(t) }}
            <span v-if="t.to === 'in_review' && t.version" class="chip ml-0.5 h-[18px] px-1 text-[11px]">v{{ t.version }}</span>
          </p>
          <p v-if="t.content_title" class="truncate text-[13px] font-medium text-stone-800">{{ t.content_title }}</p>
          <p v-if="t.note" class="mt-1.5 border-l-2 border-rose-300 pl-2.5 text-[13px] whitespace-pre-line text-stone-600 text-pretty">{{ t.note }}</p>
        </div>
        <div class="flex shrink-0 flex-col items-end gap-1.5 pt-0.5">
          <time :datetime="t.created_at" class="text-xs text-stone-400">{{ timeAgo(t.created_at) }}</time>
          <span class="size-1.5 rounded-full" :class="dot(t.to)" />
        </div>
      </NuxtLink>
    </li>
  </ul>
</template>
