<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const title = computed(() => props.error.statusCode === 404 ? 'Sayfa ya da içerik bulunamadı' : props.error.statusCode === 403 ? 'Bu sayfaya erişiminiz yok' : 'Bir şeyler ters gitti')
</script>

<template>
  <UApp>
    <div class="grid min-h-dvh place-items-center bg-canvas px-4">
      <div class="max-w-sm text-center">
        <AppLogo :size="44" class="mb-6" />
        <div class="text-6xl font-semibold tracking-[-0.04em] text-stone-300 tabular-nums">{{ error.statusCode }}</div>
        <h1 class="mt-3 text-lg font-semibold text-stone-900 text-balance">{{ title }}</h1>
        <p class="mt-1 text-sm text-stone-500">{{ error.statusMessage || error.message }}</p>
        <UButton class="mt-6" variant="outline" icon="i-hugeicons-arrow-left-02" @click="clearError({ redirect: '/' })">Özete dön</UButton>
      </div>
    </div>
  </UApp>
</template>
