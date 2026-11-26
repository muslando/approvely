<script setup lang="ts">
import type { Transition } from '~/types/api'

defineProps<{ items: Transition[], showContent?: boolean }>()
const { dot } = useStatus()
</script>

<template>
  <ol class="relative space-y-4 before:absolute before:top-2 before:bottom-2 before:left-[3.5px] before:w-px before:bg-stone-200">
    <li v-for="t in items" :key="t.id" class="relative flex gap-3">
      <span class="relative z-10 mt-[5px] size-2 shrink-0 rounded-full ring-4 ring-white" :class="dot(t.to)" />
      <div class="min-w-0 text-[13px]">
        <p class="text-stone-500">
          <span class="font-medium text-ink">{{ t.user?.name }}</span> {{ transitionVerb(t) }}
          <span v-if="t.from && t.to === 'in_review'" class="text-stone-400">· v{{ t.version }}</span>
        </p>
        <NuxtLink v-if="showContent && t.content_title" :to="`/contents/${t.content_id}`" class="block truncate font-medium text-stone-800 hover:underline">{{ t.content_title }}</NuxtLink>
        <p v-if="t.note" class="mt-1.5 border-l-2 border-rose-300 pl-2.5 whitespace-pre-line text-stone-600 text-pretty">{{ t.note }}</p>
        <time class="mt-0.5 block text-xs text-stone-400 tabular-nums">{{ formatDateTime(t.created_at) }}</time>
      </div>
    </li>
  </ol>
</template>
