<script setup lang="ts">
import { apiErrorMessage } from '~/composables/useApi'

definePageMeta({ layout: false, sanctum: { guestOnly: true } })
useHead({ title: 'Giriş · Approvely', htmlAttrs: { class: '[scrollbar-gutter:stable]' } })

const { login } = useSanctumAuth()
const sanctumUser = useSanctumUser()
const nuxtApp = useNuxtApp()

// Demo account shortcuts exist only in development; `import.meta.dev` is false in
// production builds, so the credentials are tree-shaken out of the live bundle.
const DEMO = import.meta.dev && __DEMO_PASSWORD__
  ? {
      am: { email: 'elif@ajans.test', password: __DEMO_PASSWORD__, label: 'Hesap yöneticisi', hint: 'Elif Aksoy · Ajans' },
      client: { email: 'ayse@deltaotel.test', password: __DEMO_PASSWORD__, label: 'Onay yetkilisi', hint: 'Ayşe Kaya · Delta Otel' },
    }
  : null

// `/login?email=…&password=…` prefills the form, so a demo link can be shared. The values are
// dropped from the address bar right away so they don't linger on screen or in later history entries.
const route = useRoute()
const router = useRouter()
const queryValue = (v: unknown) => (typeof v === 'string' ? v : '')
const form = reactive({ email: queryValue(route.query.email), password: queryValue(route.query.password) })
onMounted(() => {
  if ('email' in route.query || 'password' in route.query) {
    const { email: _email, password: _password, ...rest } = route.query
    router.replace({ query: rest })
  }
})

function prefill(credentials: { email: string, password: string }) {
  form.email = credentials.email
  form.password = credentials.password
}
const showPassword = ref(false)
const loading = ref(false)
const toast = useToast()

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

async function submit() {
  loading.value = true
  try {
    // The login response is the same user object /api/me returns: store it instead of
    // asking for it again (saves one round trip before the redirect). A hook, not a
    // per-request onResponse, so the module's own response interceptors still run.
    const stopListening = nuxtApp.hook('sanctum:response', (_app, context) => {
      if (context.response?.ok && String(context.request).endsWith('/api/login')) sanctumUser.value = context.response._data
    })
    try {
      await login({ ...form }, false)
    }
    finally {
      stopListening()
    }
  }
  catch (e) {
    toast.add({ title: apiErrorMessage(e, 'Giriş yapılamadı.'), color: 'error', icon: 'i-hugeicons-alert-circle' })
  }
  finally {
    loading.value = false
  }
}

</script>

<template>
  <div class="flex min-h-dvh flex-col items-center bg-side">
    <main class="flex w-full flex-1 flex-col items-center justify-center px-5 py-12">
      <div class="mb-6 flex items-center gap-2.5">
        <BaseLogo :size="32" />
        <span class="text-[17px] font-semibold tracking-[-0.01em] text-ink">Approvely</span>
      </div>

      <div class="w-full max-w-[25rem] rounded-[18px] bg-white p-5 sm:p-7 shadow-[0_0_0_1px_var(--color-line-2),0_1px_2px_rgb(22_19_15/0.03)]">
        <h1 class="text-center text-[26px] font-bold tracking-[-0.03em] text-ink">Giriş yap</h1>
        <p class="mt-1.5 text-center text-sm text-muted">Devam etmek için bilgilerini gir.</p>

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

        <UForm :state="form" class="mt-6 grid gap-4" @submit="submit()">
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
                  :icon="showPassword ? 'i-hugeicons-view-off-slash' : 'i-hugeicons-view'"
                  :aria-label="showPassword ? 'Şifreyi gizle' : 'Şifreyi göster'"
                  :aria-pressed="showPassword"
                  @click="showPassword = !showPassword"
                />
              </template>
            </UInput>
          </UFormField>
          <UButton type="submit" block size="lg" :loading="loading" class="mt-2">Giriş yap</UButton>
        </UForm>

        <template v-if="DEMO">
          <div class="mt-5 mb-3 flex items-center gap-2.5 text-xs text-faint">
            <span class="h-px flex-1 bg-line-2" />Demo hesaplar<span class="h-px flex-1 bg-line-2" />
          </div>
          <div class="grid gap-2 min-[400px]:grid-cols-2">
            <button
              v-for="(d, key) in DEMO"
              :key="key"
              type="button"
              class="rounded-[10px] px-3 py-2.5 text-left ring-1 ring-line transition-colors duration-150 ring-inset hover:bg-side/60 focus-visible:outline-2 focus-visible:outline-ink disabled:opacity-50"
              :disabled="loading"
              @click="prefill({ email: d.email, password: d.password })"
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
