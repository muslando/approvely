<script setup lang="ts">
import type { ContentDetail, ContentType, DraftImage } from '~/types/api'
import { backendUrl } from '~/utils/backend'

/**
 * The content in its channel's shape, so both sides see what is being approved.
 *
 * Image: `savedImage` is the stored one (API path). With `contentId` (a saved, editable content)
 * generating stores the image at once and emits `saved` with the updated content. Without it
 * (compose form) the image stays in `draftImage` and is saved with the new content.
 * `ai` shows the generate/remove buttons (account managers, editable content only).
 */
const props = defineProps<{
  type: ContentType, title: string, body: string, customer?: string, due?: string
  ai?: boolean, brief?: string, tone?: string | null, imagePrompt?: string
  contentId?: number, savedImage?: string | null
}>()
const emit = defineEmits<{ saved: [content: ContentDetail] }>()
const draftImage = defineModel<DraftImage | null>('draftImage', { default: null })

const { request } = useApi()
const generating = ref(false)
const image = computed(() => props.contentId ? backendUrl(props.savedImage) : draftImage.value?.image ?? null)
const canGenerate = computed(() => [props.title, props.body, props.brief, props.imagePrompt].some(v => !!v?.trim()))
// A draft image belongs to its channel's size; a new channel needs a new one.
watch(() => props.type, () => { if (!props.contentId) draftImage.value = null })

async function generateImage() {
  generating.value = true
  const input = { title: props.title, body: props.body, brief: props.brief, tone: props.tone, prompt: props.imagePrompt }
  try {
    if (props.contentId) {
      emit('saved', await request<ContentDetail>(`/api/contents/${props.contentId}/ai/image`, { method: 'POST', body: input }))
    }
    else {
      draftImage.value = await request<DraftImage>('/api/ai/image', { method: 'POST', body: { ...input, type: props.type } })
    }
  }
  catch { /* useApi displays the request error */ }
  finally { generating.value = false }
}

async function removeImage() {
  if (!props.contentId) {
    draftImage.value = null
    return
  }
  try {
    emit('saved', await request<ContentDetail>(`/api/contents/${props.contentId}/image`, { method: 'DELETE' }))
  }
  catch { /* useApi displays the request error */ }
}
defineExpose({ generate: generateImage })

const TR: Record<string, string> = { ğ: 'g', ü: 'u', ş: 's', ı: 'i', ö: 'o', ç: 'c' }
const handle = computed(() => (props.customer ?? 'musteri').toLocaleLowerCase('tr').replace(/[ğüşıöç]/g, c => TR[c]!).replace(/[^a-z0-9]+/g, '') || 'musteri')
const name = computed(() => props.customer || 'Müşteri')
const text = computed(() => props.body.trim())
const empty = computed(() => !text.value)

// "#tag" and "@mention" get the link colour.
const tokens = computed(() => text.value.split(/([#@][\p{L}\d_]+)/u).map(t => ({ t, tag: /^[#@][\p{L}\d_]+$/u.test(t) })))
const email = computed(() => {
  const m = text.value.match(/^konu\s*:\s*(.+)\n?/i)
  return { subject: m?.[1]?.trim() || props.title || 'Konu yok', body: m ? text.value.slice(m[0].length).trim() : text.value }
})
const paragraphs = computed(() => text.value.split(/\n{2,}/).filter(Boolean))
const scenes = computed(() => text.value.split(/\n+/).map(s => s.trim()).filter(Boolean))
const words = computed(() => (text.value ? text.value.split(/\s+/).length : 0))

const POST = new Set<ContentType>(['facebook', 'linkedin', 'x'])
const frame = 'overflow-hidden rounded-[10px] bg-white shadow-[0_0_0_1px_#ECEBE9]'

// Engagement rows: real icons, not emoji.
const ACTIONS: Record<string, { icon: string, label: string }[]> = {
  x: [{ icon: 'i-hugeicons-bubble-chat', label: '12' }, { icon: 'i-hugeicons-repeat', label: '8' }, { icon: 'i-hugeicons-favourite', label: '64' }, { icon: 'i-hugeicons-analytics-01', label: '2,1B' }],
  linkedin: [{ icon: 'i-hugeicons-thumbs-up', label: 'Beğen' }, { icon: 'i-hugeicons-bubble-chat', label: 'Yorum yap' }, { icon: 'i-hugeicons-repeat', label: 'Paylaş' }, { icon: 'i-hugeicons-sent', label: 'Gönder' }],
  facebook: [{ icon: 'i-hugeicons-thumbs-up', label: 'Beğen' }, { icon: 'i-hugeicons-bubble-chat', label: 'Yorum yap' }, { icon: 'i-hugeicons-share-08', label: 'Paylaş' }],
}
const actions = computed(() => ACTIONS[props.type] ?? [])
const TIKTOK = [{ icon: 'i-hugeicons-favourite', label: '1,2B' }, { icon: 'i-hugeicons-bubble-chat', label: '84' }, { icon: 'i-hugeicons-share-08', label: '31' }]
</script>

<template>
  <div class="flex justify-center rounded-[10px] bg-thead px-3 py-5">
    <!-- Instagram -->
    <div v-if="type === 'instagram'" class="w-full max-w-[340px]" :class="frame">
      <div class="flex items-center gap-2.5 px-3 py-2.5">
        <span class="grid shrink-0 place-items-center rounded-full bg-linear-to-tr from-amber-400 via-rose-500 to-fuchsia-600 p-[2px]">
          <span class="grid rounded-full bg-white p-[2px]">
            <BaseAvatar :name="name" :size="26" />
          </span>
        </span>
        <div class="min-w-0 leading-tight"><b class="block truncate text-[13px] font-semibold text-ink">{{ handle }}</b><small class="text-[11px] text-muted">Sponsorlu</small></div>
        <UIcon name="i-hugeicons-more-horizontal" class="ml-auto size-5 text-muted" />
      </div>
      <ApprovalPreviewImage class="aspect-square" :src="image" :loading="generating" :ai="ai" :disabled="!canGenerate" :label="title || 'Görsel'" hint="Görsel ajans tarafından eklenecek" @generate="generateImage" @remove="removeImage" />
      <div class="flex items-center gap-3.5 px-3 pt-2.5 text-ink">
        <UIcon name="i-hugeicons-favourite" class="size-[22px]" /><UIcon name="i-hugeicons-bubble-chat" class="size-[22px]" /><UIcon name="i-hugeicons-sent" class="size-[22px]" /><UIcon name="i-hugeicons-bookmark-02" class="ml-auto size-[22px]" />
      </div>
      <p class="px-3 pt-2 pb-3.5 text-[13px] leading-normal whitespace-pre-line text-pretty text-ink">
        <b class="font-semibold">{{ handle }}</b>{{ ' ' }}<span v-if="empty" class="text-faint">Açıklama metni burada görünecek…</span>
        <template v-else><template v-for="(x, i) in tokens" :key="i"><span v-if="x.tag" class="text-sky-800">{{ x.t }}</span><template v-else>{{ x.t }}</template></template></template>
      </p>
    </div>

    <!-- Facebook / LinkedIn / X: post card -->
    <div v-else-if="POST.has(type)" class="w-full max-w-[460px]" :class="frame">
      <div class="flex items-center gap-2.5 px-4 pt-3.5">
        <BaseAvatar :name="name" :size="type === 'x' ? 36 : 40" />
        <div class="min-w-0 leading-tight">
          <b class="block truncate text-[14px] font-semibold text-ink">{{ name }}<span v-if="type === 'x'" class="font-normal text-muted"> @{{ handle }}</span></b>
          <small class="flex items-center gap-1 text-xs text-muted">{{ type === 'linkedin' ? 'Şirket sayfası · Tanıtım' : type === 'facebook' ? 'Sponsorlu ·' : (due ? formatDate(due) : 'Şimdi') }}<UIcon v-if="type === 'facebook'" name="i-hugeicons-globe-02" class="size-3" /></small>
        </div>
        <BaseChannelIcon :type="type" :size="18" class="ml-auto" />
      </div>
      <p class="px-4 pt-3 text-[14px] leading-normal whitespace-pre-line text-pretty text-ink">
        <span v-if="empty" class="text-faint">Gönderi metni burada görünecek…</span>
        <template v-else><template v-for="(x, i) in tokens" :key="i"><span v-if="x.tag" :class="type === 'linkedin' ? 'font-medium text-[#0a66c2]' : 'text-sky-700'">{{ x.t }}</span><template v-else>{{ x.t }}</template></template></template>
      </p>
      <ApprovalPreviewImage class="mt-3 aspect-[1.91/1]" :class="type === 'x' && 'mx-4 rounded-[10px] ring-1 ring-line-2'" :src="image" :loading="generating" :ai="ai" :disabled="!canGenerate" :label="title || 'Görsel'" @generate="generateImage" @remove="removeImage" />
      <div class="flex items-center justify-between px-4 py-2.5 text-xs font-medium text-muted" :class="type !== 'x' && 'border-t border-line-2'">
        <span v-for="a in actions" :key="a.icon" class="inline-flex items-center gap-1.5"><UIcon :name="a.icon" class="size-4" />{{ a.label }}</span>
      </div>
    </div>

    <!-- TikTok (vertical) / YouTube (horizontal): video cover + caption -->
    <div v-else-if="type === 'tiktok'" class="relative aspect-[9/16] w-full max-w-[260px] overflow-hidden rounded-[10px] bg-ink text-white">
      <ApprovalPreviewImage v-if="image || generating" class="absolute inset-0" :src="image" :loading="generating" :ai="ai" :label="title || 'Kapak'" @generate="generateImage" @remove="removeImage" />
      <div v-else class="absolute inset-0 grid place-items-center bg-[repeating-linear-gradient(135deg,#26251E_0_14px,#2e2c25_14px_15px)]">
        <UIcon name="i-hugeicons-play" class="size-10 text-white/70" />
      </div>
      <UButton
        v-if="ai && !image && !generating"
        size="xs"
        color="neutral"
        variant="outline"
        icon="i-hugeicons-ai-magic"
        :disabled="!canGenerate"
        class="absolute top-2.5 left-2.5 z-10 bg-white"
        @click="generateImage"
      >
        Kapak oluştur
      </UButton>
      <div class="absolute top-1/3 right-2.5 flex flex-col items-center gap-3.5 text-[11px] font-medium [text-shadow:0_1px_2px_rgb(0_0_0/0.5)]">
        <BaseAvatar :name="name" :size="34" />
        <span v-for="a in TIKTOK" :key="a.icon" class="flex flex-col items-center gap-0.5"><UIcon :name="a.icon" class="size-6" />{{ a.label }}</span>
      </div>
      <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent px-3 pt-10 pb-3.5">
        <b class="text-[13px] font-semibold">@{{ handle }}</b>
        <p class="mt-1 line-clamp-4 text-xs leading-snug whitespace-pre-line text-white/90">{{ empty ? 'Video açıklaması burada görünecek…' : text }}</p>
      </div>
    </div>

    <div v-else-if="type === 'youtube'" class="w-full max-w-[480px]">
      <div class="relative grid aspect-video place-items-center overflow-hidden rounded-[10px] bg-ink bg-[repeating-linear-gradient(135deg,#26251E_0_14px,#2e2c25_14px_15px)]">
        <ApprovalPreviewImage v-if="image || generating" class="absolute inset-0" :src="image" :loading="generating" :ai="ai" :label="title || 'Kapak'" @generate="generateImage" @remove="removeImage" />
        <span v-if="!generating" class="relative grid h-10 w-14 place-items-center rounded-[10px] bg-[#ff0000]"><UIcon name="i-hugeicons-play" class="size-5 text-white" /></span>
        <UButton
          v-if="ai && !image && !generating"
          size="xs"
          color="neutral"
          variant="outline"
          icon="i-hugeicons-ai-magic"
          :disabled="!canGenerate"
          class="absolute top-2.5 left-2.5 z-10 bg-white"
          @click="generateImage"
        >
          Kapak oluştur
        </UButton>
        <span class="absolute right-2 bottom-2 rounded bg-black/80 px-1.5 py-0.5 text-[11px] font-medium text-white">0:45</span>
      </div>
      <div class="mt-3 flex gap-3">
        <BaseAvatar :name="name" :size="36" />
        <div class="min-w-0">
          <b class="line-clamp-2 text-[15px] leading-snug font-semibold text-ink">{{ title || 'Video başlığı' }}</b>
          <p class="mt-0.5 text-xs text-muted">{{ name }} · Yeni</p>
          <p class="mt-2 line-clamp-4 rounded-lg bg-white px-3 py-2 text-[13px] leading-snug whitespace-pre-line text-stone-700 ring-1 ring-line-2">{{ empty ? 'Video açıklaması burada görünecek…' : text }}</p>
        </div>
      </div>
    </div>

    <!-- E-mail -->
    <div v-else-if="type === 'email'" class="w-full max-w-[560px]" :class="frame">
      <div class="border-b border-line-2 px-5 py-4">
        <p class="text-[17px] font-semibold tracking-[-0.01em] text-ink">{{ email.subject }}</p>
        <div class="mt-3 flex items-center gap-2.5">
          <BaseAvatar :name="name" :size="32" />
          <div class="min-w-0 text-[13px] leading-tight">
            <div class="truncate font-medium text-ink">{{ name }} <span class="font-normal text-faint">&lt;bulten@{{ handle }}.com&gt;</span></div>
            <div class="text-muted">Alıcı: abone listesi</div>
          </div>
          <span class="ml-auto text-xs text-faint">{{ due ? formatDate(due) : '' }}</span>
        </div>
      </div>
      <div class="px-5 py-5 text-[14px] leading-relaxed whitespace-pre-line text-pretty text-stone-800">
        <span v-if="!email.body" class="text-faint">E-posta gövdesi burada görünecek… İlk satıra “Konu: …” yazarsanız konu satırı olur.</span>
        <template v-else>{{ email.body }}</template>
      </div>
      <div class="border-t border-line-2 bg-thead px-5 py-3 text-center text-[11px] text-faint">Abonelikten çık · {{ name }}</div>
    </div>

    <!-- Blog -->
    <article v-else-if="type === 'blog'" class="w-full max-w-[560px] px-7 py-7" :class="frame">
      <p class="text-xs font-medium tracking-[0.08em] text-faint uppercase">{{ name }}</p>
      <h3 class="mt-2 text-[26px] leading-tight font-bold tracking-[-0.02em] text-balance text-ink">{{ title || 'Yazı başlığı' }}</h3>
      <p class="mt-2 text-xs text-muted">{{ Math.max(1, Math.round(words / 200)) }} dk okuma · {{ words }} kelime</p>
      <ApprovalPreviewImage class="-mx-7 mt-5 aspect-video" :src="image" :loading="generating" :ai="ai" :disabled="!canGenerate" :label="title || 'Kapak görseli'" hint="Görsel ajans tarafından eklenecek" @generate="generateImage" @remove="removeImage" />
      <div class="mt-5 space-y-3.5 text-[15px] leading-[1.75] text-pretty text-stone-800">
        <p v-if="empty" class="text-faint">Yazının gövdesi burada görünecek…</p>
        <p v-for="(p, i) in paragraphs" :key="i" class="whitespace-pre-line">{{ p }}</p>
      </div>
    </article>

    <!-- Banner -->
    <div v-else-if="type === 'banner'" class="w-full max-w-[560px] space-y-2.5">
      <div class="relative flex aspect-[1200/628] overflow-hidden rounded-[10px] bg-linear-to-br from-flame-50 via-flame-50 to-flame-100 shadow-[0_0_0_1px_var(--color-flame-100)]">
        <template v-if="!image && !generating">
          <div class="absolute -right-8 -bottom-40 aspect-square w-[62%] rounded-full bg-linear-to-tl from-flame-200/70 to-flame-100/0" />
          <div class="absolute -right-20 -bottom-24 aspect-square w-[52%] rounded-full bg-linear-to-br from-flame-400 to-flame-600 shadow-[inset_0_1px_0_rgb(255_255_255/0.25)]" />
        </template>
        <div class="relative flex max-w-[58%] min-w-0 flex-col justify-center px-7" :class="(image || generating) && 'basis-[55%]'">
          <p class="truncate text-xs font-medium text-flame-700">{{ name }}</p>
          <p class="mt-1.5 line-clamp-3 text-[22px] leading-[1.15] font-semibold tracking-[-0.02em] text-balance text-ink">{{ title || 'Banner başlığı' }}</p>
          <p class="mt-2 line-clamp-2 text-[13px] leading-snug text-pretty text-stone-600">{{ text || 'Kısa destek metni' }}</p>
          <span class="mt-4 inline-flex h-8 w-fit items-center rounded-md bg-ink px-3 text-[13px] font-medium text-white">Hemen incele</span>
        </div>
        <ApprovalPreviewImage v-if="image || generating" class="flex-1" :src="image" :loading="generating" :ai="ai" :label="title || 'Görsel'" @generate="generateImage" @remove="removeImage" />
        <UButton
          v-else-if="ai"
          size="xs"
          color="neutral"
          variant="outline"
          icon="i-hugeicons-ai-magic"
          :loading="generating"
          :disabled="!canGenerate"
          class="absolute right-3 bottom-3 bg-white"
          @click="generateImage"
        >
          Görsel oluştur
        </UButton>
      </div>
      <p class="text-center text-xs text-muted">1200 × 628 · web ve sosyal medya</p>
    </div>

    <!-- Video script -->
    <div v-else class="w-full max-w-[560px]" :class="frame">
      <div class="flex items-center gap-2 border-b border-line-2 px-5 py-3.5">
        <UIcon name="i-hugeicons-video-01" class="size-5 text-muted" />
        <p class="truncate text-[14px] font-semibold text-ink">{{ title || 'Video senaryosu' }}</p>
        <BaseChip class="ml-auto">{{ scenes.length }} sahne</BaseChip>
      </div>
      <ol class="divide-y divide-line-2">
        <li v-if="!scenes.length" class="px-5 py-6 text-[13px] text-faint">Her satır bir sahne olarak listelenir…</li>
        <li v-for="(s, i) in scenes" :key="i" class="flex gap-3 px-5 py-3 text-[13px] leading-relaxed text-stone-800">
          <span class="mt-0.5 w-6 shrink-0 text-xs font-medium text-faint">{{ String(i + 1).padStart(2, '0') }}</span>
          <span class="text-pretty">{{ s }}</span>
        </li>
      </ol>
    </div>
  </div>
</template>
