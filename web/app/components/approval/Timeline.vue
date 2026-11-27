<script setup lang="ts">
import type { Status, Transition, User } from '~/types/api'

/**
 * Content history: avatar (AM grey / client orange) with the status it moved to
 * as a dot, "<name> <verb>", time · version, and the note if any.
 */
const props = withDefaults(defineProps<{ items: Transition[], showContent?: boolean, limit?: number }>(), { showContent: false })
const me = useSanctumUser<User>()

const VERB: Record<Status, string> = {
  draft: 'oluşturdu',
  in_review: 'onaya gönderdi',
  revision_requested: 'revizyon istedi',
  approved: 'onayladı',
  published: 'yayına aldı',
}
const MY_VERB: Record<Status, string> = {
  draft: 'oluşturdun',
  in_review: 'onaya gönderdin',
  revision_requested: 'revizyon istedin',
  approved: 'onayladın',
  published: 'yayına aldın',
}

const rows = computed(() => (props.limit ? props.items.slice(0, props.limit) : props.items).map((t) => {
  const mine = !!me.value && t.user?.id === me.value.id
  return {
    t,
    who: mine ? 'Sen' : (t.user?.name.split(' ')[0] ?? 'Sistem'),
    verb: (mine ? MY_VERB : VERB)[t.to],
    tone: t.user?.role === 'client' ? 'client' as const : 'am' as const,
  }
}))
</script>

<template>
  <ol class="relative">
    <li v-for="(r, i) in rows" :key="r.t.id" class="relative grid grid-cols-[28px_1fr] gap-2.5 pb-4 last:pb-0 max-lg:gap-3 max-lg:pb-6">
      <span v-if="i < rows.length - 1" class="absolute top-[32px] bottom-1 left-[13.5px] w-px bg-line" aria-hidden="true" />
      <BaseAvatar :name="r.t.user?.name" :src="r.t.user?.avatar_url" :tone="r.tone" :status="r.t.to" />
      <div class="min-w-0 pt-0.5 text-[13px] leading-snug max-lg:text-[14.5px]">
        <p class="text-pretty">
          <b class="font-medium text-ink">{{ r.who }}</b>
          <span class="text-muted">{{ ` ${r.verb}` }}</span>
          <template v-if="showContent && r.t.content_title">
            <span class="text-muted">{{ ' · ' }}</span>
            <NuxtLink :to="`/contents/${r.t.content_id}`" class="font-medium text-ink hover:underline">{{ r.t.content_title }}</NuxtLink>
          </template>
        </p>
        <p class="mt-0.5 text-xs max-lg:mt-1 max-lg:text-[13px]" :class="showContent ? 'text-muted' : 'text-faint'">
          {{ formatDateTime(r.t.created_at) }}<template v-if="r.t.version"> · v{{ r.t.version }}</template><template v-if="showContent && r.t.content_customer"> · {{ r.t.content_customer }}</template>
        </p>
        <q v-if="r.t.note" class="mt-1.5 block rounded-[8px] bg-side px-2.5 py-1.5 text-[12.5px] max-lg:mt-2 max-lg:px-3 max-lg:py-2 max-lg:text-[14px] whitespace-pre-line text-stone-600 before:content-none after:content-none">{{ r.t.note }}</q>
      </div>
    </li>
  </ol>
</template>
