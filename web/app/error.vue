<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const title = computed(() => props.error.statusCode === 404
  ? 'Sayfa bulunamadı'
  : props.error.statusCode === 403 ? 'Bu sayfaya erişimin yok' : 'Bir şeyler ters gitti')
</script>

<template>
  <UApp>
    <div class="grid min-h-dvh place-items-center bg-side px-4">
      <div class="w-full max-w-md rounded-[18px] bg-white shadow-[0_0_0_1px_var(--color-line-2)]">
        <BaseEmpty :icon="error.statusCode === 404 ? 'i-hugeicons-search-remove' : 'i-hugeicons-alert-circle'" :title="title" :description="`Hata ${error.statusCode}`">
          <template #action>
            <UButton icon="i-hugeicons-arrow-left-02" @click="clearError({ redirect: '/' })">Ana sayfaya dön</UButton>
          </template>
        </BaseEmpty>
      </div>
    </div>
  </UApp>
</template>
