<script setup lang="ts">
import { tr } from '@nuxt/ui/locale'
const route = useRoute()
const toaster = computed(() => route.name === 'login'
  ? {
      position: 'top-center' as const,
      progress: false,
    }
  : { position: 'top-right' as const, progress: false })
</script>

<template>
  <UApp :locale="tr" :toaster="toaster">
    <NuxtRouteAnnouncer />
    <NuxtLoadingIndicator color="var(--color-flame-500)" :height="2" />
    <NuxtLayout>
      <NuxtPage />
    </NuxtLayout>
  </UApp>
</template>
