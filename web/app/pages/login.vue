<script setup lang="ts">
import { apiErrorMessage } from '~/composables/useApi'

definePageMeta({ layout: false, sanctum: { guestOnly: true } })
useHead({ title: 'Giriş · Approvely' })

const { login } = useSanctumAuth()

// One-click demo logins exist only in development; `import.meta.dev` is false in
// production builds, so the credentials are tree-shaken out of the live bundle.
const DEMO = import.meta.dev
  ? {
      am: { email: 'elif@ajans.test', password: 'test-only-demo-password', label: 'Hesap yöneticisi', hint: 'Elif Aksoy · Ajans' },
      client: { email: 'ayse@deltaotel.test', password: 'test-only-demo-password', label: 'Müşteri onaycısı', hint: 'Ayşe Kaya · Delta Otel' },
    }
  : null

const form = reactive({ email: '', password: '' })
const showPassword = ref(false)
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
  <div class="flex min-h-dvh flex-col items-center bg-side">
    <main class="flex w-full flex-1 flex-col items-center justify-center px-5 py-12">
      <div class="mb-7 flex items-center gap-2.5">
        <span class="grid size-8 place-items-center rounded-full bg-ink text-sm font-bold text-white">A</span>
        <span class="text-[17px] font-semibold tracking-[-0.01em] text-ink">Approvely</span>
      </div>

      <div class="w-full max-w-[25rem] rounded-[18px] bg-white px-7 pt-8 pb-7 shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(22_19_15/0.03)]">
        <h1 class="mb-2 text-center text-[26px] font-bold tracking-[-0.03em] text-ink">Giriş yap</h1>

        <UAlert
          v-if="backendState === 'waking'"
          class="mt-5"
          color="neutral"
          variant="subtle"
          icon="i-hugeicons-loading-03"
          title="Sunucu hazırlanıyor…"
          description="Ücretsiz sunucu uyku modundaydı, birkaç saniye içinde hazır olur."
          :ui="{ icon: 'animate-spin' }"
        />
        <UAlert v-if="error" class="mt-5" color="error" variant="subtle" icon="i-hugeicons-alert-circle" :title="error" />

        <UForm :state="form" class="mt-6 space-y-[18px]" @submit="submit()">
          <UFormField label="E-posta" name="email">
            <UInput v-model="form.email" type="email" autocomplete="username" placeholder="ornek@ajans.com" icon="i-hugeicons-mail-01" size="lg" class="w-full" required />
          </UFormField>
          <UFormField label="Şifre" name="password">
            <UInput
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="current-password"
              placeholder="••••••••"
              icon="i-hugeicons-lock-password"
              size="lg"
              class="w-full"
              :ui="{ trailing: 'pe-1' }"
              required
            >
              <template #trailing>
                <UButton
                  variant="ghost"
                  size="sm"
                  square
                  :icon="showPassword ? 'i-hugeicons-view-off' : 'i-hugeicons-view'"
                  :aria-label="showPassword ? 'Şifreyi gizle' : 'Şifreyi göster'"
                  :aria-pressed="showPassword"
                  @click="showPassword = !showPassword"
                />
              </template>
            </UInput>
          </UFormField>
          <UButton type="submit" block size="lg" :loading="loading" class="!mt-6">Giriş yap</UButton>
        </UForm>

        <template v-if="DEMO">
          <div class="mt-6 mb-3 flex items-center gap-2.5 text-xs text-faint">
            <span class="h-px flex-1 bg-line-2" />Demo hesaplar<span class="h-px flex-1 bg-line-2" />
          </div>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="(d, key) in DEMO"
              :key="key"
              type="button"
              class="press rounded-[10px] px-3 py-2.5 text-left ring-1 ring-line transition-colors duration-150 ring-inset hover:bg-side/60 focus-visible:outline-2 focus-visible:outline-ink disabled:opacity-50"
              :disabled="loading"
              @click="submit({ email: d.email, password: d.password })"
            >
              <span class="block text-[13px] font-medium text-ink">{{ d.label }}</span>
              <span class="block truncate text-xs text-muted">{{ d.hint }}</span>
            </button>
          </div>
        </template>
      </div>
    </main>
    <footer class="py-6 text-xs text-faint">© {{ new Date().getFullYear() }} Approvely</footer>
  </div>
</template>
