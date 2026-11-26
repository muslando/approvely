<script setup lang="ts">
import type { ContentType } from '~/types/api'

/**
 * Live preview of the content in its channel's shape, so the agency sees
 * what the client will be approving. Pure presentation, no network.
 */
const props = defineProps<{ type: ContentType, title: string, body: string, customer?: string, due?: string }>()

const handle = computed(() => (props.customer ?? 'musteri').toLocaleLowerCase('tr').replace(/[^a-z0-9ğüşıöç]+/g, '').replace(/[ğüşıöç]/g, c => ({ ğ: 'g', ü: 'u', ş: 's', ı: 'i', ö: 'o', ç: 'c' } as Record<string, string>)[c]!))
const text = computed(() => props.body.trim())

// "#tag" and "@mention" tokens get the link colour.
const tokens = computed(() => text.value.split(/([#@][\p{L}\d_]+)/u).map(t => ({ t, tag: /^[#@][\p{L}\d_]+$/u.test(t) })))

// E-mail: a leading "Konu: …" line becomes the subject.
const email = computed(() => {
  const m = text.value.match(/^konu\s*:\s*(.+)\n?/i)
  return { subject: m?.[1]?.trim() || props.title || 'Konu yok', body: m ? text.value.slice(m[0].length).trim() : text.value }
})

const paragraphs = computed(() => text.value.split(/\n{2,}/).filter(Boolean))
const scenes = computed(() => text.value.split(/\n+/).map(s => s.trim()).filter(Boolean))
const words = computed(() => (text.value ? text.value.split(/\s+/).length : 0))
const readMin = computed(() => Math.max(1, Math.round(words.value / 200)))
const empty = computed(() => !text.value)
</script>

<template>
  <!-- Instagram -->
  <div v-if="type === 'instagram'" class="overflow-hidden rounded-lg bg-white shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-12px_rgb(12_10_9/0.16)]">
    <div class="flex items-center gap-2.5 px-3.5 py-3">
      <span class="rounded-full bg-linear-to-tr from-amber-400 via-rose-500 to-fuchsia-600 p-[2px]">
        <InitialsAvatar :name="customer" size="sm" class="ring-2 ring-white" />
      </span>
      <div class="min-w-0 leading-tight">
        <div class="truncate text-[13px] font-semibold text-ink">{{ handle || 'musteri' }}</div>
        <div class="text-[11px] text-stone-500">Sponsorlu</div>
      </div>
      <UIcon name="i-hugeicons-more-horizontal" class="ml-auto size-5 text-stone-500" />
    </div>
    <div class="relative grid aspect-square place-items-center bg-stone-100">
      <div class="absolute inset-0 bg-[repeating-linear-gradient(135deg,transparent_0_14px,rgb(12_10_9/0.035)_14px_15px)]" />
      <div class="relative px-10 text-center">
        <UIcon name="i-hugeicons-image-01" class="size-8 text-stone-400" />
        <p class="mt-2 text-[15px] font-semibold text-balance text-stone-700">{{ title || 'Görsel alanı' }}</p>
        <p class="mt-1 text-xs text-stone-400">Görsel ajans tarafından eklenecek</p>
      </div>
    </div>
    <div class="flex items-center gap-3.5 px-3.5 pt-3 text-ink">
      <UIcon name="i-hugeicons-favourite" class="size-6" />
      <UIcon name="i-hugeicons-bubble-chat" class="size-6" />
      <UIcon name="i-hugeicons-sent" class="size-6" />
      <UIcon name="i-hugeicons-bookmark-02" class="ml-auto size-6" />
    </div>
    <p class="px-3.5 pt-2 pb-4 text-[13px] leading-relaxed whitespace-pre-line text-pretty text-ink">
      <b class="font-semibold">{{ handle || 'musteri' }}</b>{{ ' ' }}<template v-if="empty"><span class="text-stone-400">Açıklama metni burada görünecek…</span></template>
      <template v-else><template v-for="(x, i) in tokens" :key="i"><span v-if="x.tag" class="text-sky-800">{{ x.t }}</span><template v-else>{{ x.t }}</template></template></template>
    </p>
  </div>

  <!-- E-mail -->
  <div v-else-if="type === 'email'" class="overflow-hidden rounded-lg bg-white shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-12px_rgb(12_10_9/0.16)]">
    <div class="border-b border-stone-100 px-5 py-4">
      <p class="text-[17px] font-semibold tracking-[-0.01em] text-ink">{{ email.subject }}</p>
      <div class="mt-3 flex items-center gap-2.5">
        <InitialsAvatar :name="customer" size="md" />
        <div class="min-w-0 text-[13px] leading-tight">
          <div class="font-medium text-ink">{{ customer || 'Müşteri' }} <span class="font-normal text-stone-400">&lt;bulten@{{ handle || 'musteri' }}.com&gt;</span></div>
          <div class="text-stone-500">Alıcı: misafir listesi</div>
        </div>
        <span class="ml-auto text-xs text-stone-400">{{ due ? formatDate(due) : '' }}</span>
      </div>
    </div>
    <div class="px-5 py-5 text-[14px] leading-relaxed whitespace-pre-line text-pretty text-stone-800">
      <span v-if="!email.body" class="text-stone-400">E-posta gövdesi burada görünecek… İlk satıra “Konu: …” yazarsanız konu satırı olur.</span>
      <template v-else>{{ email.body }}</template>
    </div>
    <div class="border-t border-stone-100 bg-stone-50/70 px-5 py-3 text-center text-[11px] text-stone-400">Abonelikten çık · {{ customer }}</div>
  </div>

  <!-- Blog -->
  <article v-else-if="type === 'blog'" class="overflow-hidden rounded-lg bg-white px-7 py-7 shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-12px_rgb(12_10_9/0.16)]">
    <p class="text-xs font-medium tracking-[0.08em] text-stone-400 uppercase">{{ customer || 'Blog' }}</p>
    <h3 class="mt-2 font-serif text-[26px] leading-tight text-balance text-ink">{{ title || 'Yazı başlığı' }}</h3>
    <p class="mt-2 text-xs text-stone-500">{{ readMin }} dk okuma · {{ words }} kelime</p>
    <div class="mt-5 space-y-3.5 font-serif text-[15px] leading-[1.75] text-pretty text-stone-800">
      <p v-if="empty" class="text-stone-400">Yazının gövdesi burada görünecek…</p>
      <p v-for="(p, i) in paragraphs" :key="i" class="whitespace-pre-line" :class="i === 0 ? 'first-letter:float-left first-letter:mr-1.5 first-letter:text-[44px] first-letter:leading-[0.9] first-letter:font-semibold' : ''">{{ p }}</p>
    </div>
  </article>

  <!-- Banner -->
  <div v-else-if="type === 'banner'" class="space-y-3">
    <div class="relative flex aspect-[1200/628] flex-col justify-end overflow-hidden rounded-lg bg-ink p-7 text-white">
      <div class="absolute -top-20 -right-16 size-48 rounded-full bg-brand-500/90" />
      <div class="absolute top-6 right-36 size-14 rounded-full border-[8px] border-white/15" />
      <p class="relative text-xs font-medium tracking-[0.1em] text-white/60 uppercase">{{ customer }}</p>
      <p class="relative mt-1 max-w-[80%] text-[24px] leading-tight font-semibold tracking-[-0.02em] text-balance">{{ title || 'Banner başlığı' }}</p>
      <p class="relative mt-2 line-clamp-2 max-w-[75%] text-[13px] text-white/75">{{ text || 'Kısa destek metni' }}</p>
      <span class="relative mt-4 inline-flex h-8 w-fit items-center rounded-md bg-white px-3 text-[13px] font-medium text-ink">Hemen incele</span>
    </div>
    <p class="text-center text-xs text-stone-500">1200 × 628 · web ve sosyal medya</p>
  </div>

  <!-- Video script -->
  <div v-else class="overflow-hidden rounded-lg bg-white shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-12px_rgb(12_10_9/0.16)]">
    <div class="flex items-center gap-2 border-b border-stone-100 px-5 py-3.5">
      <UIcon name="i-hugeicons-video-01" class="size-5 text-stone-500" />
      <p class="truncate text-[14px] font-semibold text-ink">{{ title || 'Video senaryosu' }}</p>
      <span class="chip ml-auto">{{ scenes.length }} sahne</span>
    </div>
    <ol class="divide-y divide-stone-100">
      <li v-if="!scenes.length" class="px-5 py-6 text-[13px] text-stone-400">Her satır bir sahne olarak listelenir…</li>
      <li v-for="(s, i) in scenes" :key="i" class="flex gap-3 px-5 py-3 text-[13px] leading-relaxed text-stone-800">
        <span class="mt-0.5 w-8 shrink-0 text-xs font-medium text-stone-400 tabular-nums">{{ String(i + 1).padStart(2, '0') }}</span>
        <span class="text-pretty">{{ s }}</span>
      </li>
    </ol>
  </div>
</template>
