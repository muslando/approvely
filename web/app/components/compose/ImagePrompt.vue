<script setup lang="ts">
import type { ContentType } from '~/types/api'

const props = defineProps<{ type: ContentType, brief: string, body: string, title: string, tone?: string | null, note?: string | null }>()
const emit = defineEmits<{ generate: [] }>()
const { request } = useApi()
// Lives in the parent so the preview can generate from it, and it survives tab switches.
const prompt = defineModel<string>({ default: '' })
const loading = ref(false)
const generated = ref(!!prompt.value)

const providers = [
  { name: 'ChatGPT', icon: 'i-hugeicons-chat-gpt', url: 'https://chatgpt.com/?q=' },
  { name: 'Google AI', icon: 'i-hugeicons-google-gemini', url: 'https://www.google.com/search?udm=50&aep=11&q=' },
  { name: 'Claude.ai', icon: 'i-hugeicons-claude', url: 'https://claude.ai/new?q=' },
  { name: 'Perplexity', icon: 'i-hugeicons-perplexity-ai', url: 'https://www.perplexity.ai/search/new?q=' },
  { name: 'Grok', icon: 'i-hugeicons-grok', url: 'https://x.com/i/grok?text=' },
]
const encodedPrompt = computed(() => encodeURIComponent(prompt.value))

async function generate() {
  loading.value = true
  try {
    const result = await request<{ body: string }>('/api/ai/draft', {
      method: 'POST', body: { ...props, purpose: 'image_prompt' },
    })
    prompt.value = result.body
    generated.value = true
  }
  catch { /* useApi displays the request error */ }
  finally { loading.value = false }
}
</script>

<template>
  <section class="space-y-3 rounded-[12px] border border-line p-3">
    <UButton type="button" variant="outline" icon="i-hugeicons-ai-magic" :loading="loading" :disabled="!brief.trim() && !body.trim()" @click="generate">
      {{ prompt ? 'Görsel promptunu yenile' : 'Görsel promptu oluştur' }}
    </UButton>
    <template v-if="generated">
      <UTextarea v-model="prompt" aria-label="Görsel promptu" class="w-full" :rows="5" />
      <div class="flex flex-wrap gap-2">
        <UButton v-if="hasPreviewImage(type)" icon="i-hugeicons-image-01" :disabled="!prompt.trim() || loading" class="h-8" @click="emit('generate')">
          Burada oluştur
        </UButton>
        <UButton
          v-for="provider in providers"
          :key="provider.name"
          :to="provider.url + encodedPrompt"
          :icon="provider.icon"
          :disabled="!prompt.trim() || loading"
          target="_blank"
          rel="noopener noreferrer"
          color="neutral"
          variant="outline"
          class="h-8"
        >
          {{ provider.name }}
        </UButton>
      </div>
    </template>
  </section>
</template>
