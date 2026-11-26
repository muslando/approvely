<script setup lang="ts">
import { apiErrorMessage } from '~/composables/useApi'

definePageMeta({ layout: false, sanctum: { guestOnly: true } })
useHead({ title: 'Giriş · Approvely' })

const { login } = useSanctumAuth()

// One-click demo logins exist only in development; `import.meta.dev` is false in
// production builds, so the credentials are tree-shaken out of the live bundle.
const DEMO = import.meta.dev
  ? {
      am: { email: 'elif@ajans.test', password: 'test-only-demo-password', label: 'Hesap yöneticisi olarak gir', hint: 'Elif Aksoy · Ajans' },
      client: { email: 'ayse@deltaotel.test', password: 'test-only-demo-password', label: 'Müşteri olarak gir', hint: 'Ayşe Kaya · Delta Otel' },
    }
  : null

const form = reactive({ email: '', password: '' })
const loading = ref(false)
const error = ref<string | null>(null)

// Free-tier backend sleeps when idle: wake it as soon as the page opens.
const backendState = ref<'checking' | 'ready' | 'waking'>('checking')
onMounted(async () => {
  const slow = setTimeout(() => {
    if (backendState.value === 'checking') backendState.value = 'waking'
  }, 3000)
  try {
    await $fetch('/backend/api/health', { retry: 3, retryDelay: 3000, timeout: 70000 })
  }
  catch { /* login will surface a real error */ }
  finally {
    clearTimeout(slow)
    backendState.value = 'ready'
  }
})

async function submit(credentials = form) {
  loading.value = true
  error.value = null
  try {
    await login({ ...credentials })
  }
  catch (e) {
    error.value = apiErrorMessage(e, 'Giriş yapılamadı.')
  }
  finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-dvh grid place-items-center bg-neutral-50 px-4">
    <div class="w-full max-w-sm">
      <div class="mb-8 flex items-center gap-2">
        <span class="grid size-8 place-items-center rounded-md bg-neutral-900 text-white text-sm font-bold">◆</span>
        <span class="font-semibold text-neutral-900">Approvely</span>
      </div>

      <h1 class="text-xl font-semibold text-neutral-900">Giriş yap</h1>
      <p class="mt-1 text-sm text-neutral-500">Müşteri ve içerik onay süreçleri tek yerde.</p>

      <UAlert
        v-if="backendState === 'waking'"
        class="mt-6"
        color="neutral"
        variant="subtle"
        icon="i-lucide-loader-circle"
        title="Sunucu hazırlanıyor…"
        description="Ücretsiz sunucu uyku modundaydı, birkaç saniye içinde hazır olur."
        :ui="{ icon: 'animate-spin' }"
      />

      <UAlert v-if="error" class="mt-6" color="error" variant="subtle" :title="error" />

      <UForm :state="form" class="mt-6 space-y-4" @submit="submit()">
        <UFormField label="E-posta" name="email">
          <UInput v-model="form.email" type="email" autocomplete="username" class="w-full" required />
        </UFormField>
        <UFormField label="Şifre" name="password">
          <UInput v-model="form.password" type="password" autocomplete="current-password" class="w-full" required />
        </UFormField>
        <UButton type="submit" block :loading="loading">Giriş yap</UButton>
      </UForm>

      <template v-if="DEMO">
        <USeparator class="my-6" label="Demo hesaplar (yalnızca geliştirme)" />

        <div class="grid gap-2">
          <UButton
            v-for="(d, key) in DEMO"
            :key="key"
            color="neutral"
            variant="outline"
            block
            class="justify-between"
            :disabled="loading"
            @click="submit({ email: d.email, password: d.password })"
          >
            <span>{{ d.label }}</span>
            <span class="text-xs text-neutral-500">{{ d.hint }}</span>
          </UButton>
        </div>
      </template>
    </div>
  </div>
</template>
