<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const title = computed(() => props.error.statusCode === 404 ? 'Sayfa ya da içerik bulunamadı' : props.error.statusCode === 403 ? 'Bu sayfaya erişiminiz yok' : 'Bir şeyler ters gitti')
</script>

<template>
  <UApp>
    <div class="grid min-h-dvh place-items-center bg-zinc-50 px-4">
      <div class="max-w-sm text-center">
        <div class="text-5xl font-semibold text-zinc-300 tabular-nums">{{ error.statusCode }}</div>
        <h1 class="mt-3 text-lg font-semibold text-zinc-900 text-balance">{{ title }}</h1>
        <p class="mt-1 text-sm text-zinc-500">{{ error.statusMessage || error.message }}</p>
        <UButton class="mt-6" icon="i-lucide-arrow-left" @click="clearError({ redirect: '/' })">Özete dön</UButton>
      </div>
    </div>
  </UApp>
</template>
