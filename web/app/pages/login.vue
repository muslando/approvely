<script setup lang="ts">
import { apiErrorMessage } from '~/composables/useApi'

definePageMeta({ layout: false, sanctum: { guestOnly: true } })
useHead({ title: 'Giriş · Approvely' })

const { login } = useSanctumAuth()

// One-click demo logins exist only in development; `import.meta.dev` is false in
// production builds, so the credentials are tree-shaken out of the live bundle.
const DEMO = import.meta.dev
  ? {
      am: { email: 'elif@ajans.test', password: 'test-only-demo-password', label: 'Hesap yöneticisi', hint: 'Elif Aksoy · Ajans', icon: 'i-hugeicons-briefcase-01' },
      client: { email: 'ayse@deltaotel.test', password: 'test-only-demo-password', label: 'Müşteri onaycısı', hint: 'Ayşe Kaya · Delta Otel', icon: 'i-hugeicons-checkmark-badge-01' },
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
  <div class="grid min-h-dvh bg-white lg:grid-cols-2">
    <!-- form -->
    <div class="flex flex-col px-6 py-6 sm:px-10">
      <AppLogo :size="30" wordmark />

      <div class="mx-auto my-auto w-full max-w-[23rem] py-12">
        <h1 class="text-[30px] leading-tight font-semibold tracking-[-0.03em] text-ink">Giriş yap</h1>
        <p class="mt-2 text-[15px] text-stone-500">Ajans ve müşteri, içerik onaylarını aynı yerde verir.</p>

        <UAlert
          v-if="backendState === 'waking'"
          class="mt-6"
          color="neutral"
          variant="subtle"
          icon="i-hugeicons-loading-03"
          title="Sunucu hazırlanıyor…"
          description="Ücretsiz sunucu uyku modundaydı, birkaç saniye içinde hazır olur."
          :ui="{ icon: 'animate-spin' }"
        />
        <UAlert v-if="error" class="mt-6" color="error" variant="subtle" icon="i-hugeicons-alert-circle" :title="error" />

        <UForm :state="form" class="mt-8 space-y-4" @submit="submit()">
          <UFormField label="E-posta" name="email">
            <UInput v-model="form.email" type="email" autocomplete="username" placeholder="ornek@ajans.com" size="lg" class="w-full" required />
          </UFormField>
          <UFormField label="Şifre" name="password">
            <UInput
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="current-password"
              placeholder="••••••••"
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
          <div class="mt-8 mb-3 flex items-center gap-3 text-xs text-stone-400">
            <span class="h-px flex-1 bg-stone-200" />Demo hesaplar · yalnızca geliştirme<span class="h-px flex-1 bg-stone-200" />
          </div>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="(d, key) in DEMO"
              :key="key"
              type="button"
              class="press flex flex-col items-start gap-2.5 rounded-md p-3 text-left ring-1 ring-stone-200 transition-[background-color,box-shadow] duration-150 ring-inset hover:bg-stone-50 hover:ring-stone-300 focus-visible:outline-2 focus-visible:outline-ink disabled:opacity-50"
              :disabled="loading"
              @click="submit({ email: d.email, password: d.password })"
            >
              <UIcon :name="d.icon" class="size-5 text-stone-600" />
              <span class="min-w-0">
                <span class="block text-[13px] font-medium text-ink">{{ d.label }}</span>
                <span class="block truncate text-xs text-stone-500">{{ d.hint }}</span>
              </span>
            </button>
          </div>
        </template>
      </div>

      <p class="text-xs text-stone-400">© {{ new Date().getFullYear() }} Approvely</p>
    </div>

    <!-- product, not decoration: the review moment itself -->
    <div class="relative m-2 hidden flex-col overflow-hidden rounded-lg bg-canvas ring-1 ring-stone-200/70 ring-inset lg:flex" aria-hidden="true">
      <div class="px-12 pt-14">
        <p class="max-w-md text-[34px] leading-[1.1] font-semibold tracking-[-0.035em] text-balance text-ink">
          Onay, tek cümleye kadar net.
        </p>
        <p class="mt-3 max-w-sm text-[15px] text-pretty text-stone-500">
          Müşteri değişmesini istediği cümleyi işaretler; ajans yeni sürümde neyin değiştiğini kelime kelime görür.
        </p>
      </div>

      <div class="relative my-auto h-[25rem]">
        <!-- review card -->
        <div class="enter absolute top-0 left-12 w-[30rem] rounded-lg bg-white p-6 shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_12px_32px_-12px_rgb(12_10_9/0.18)]" style="--d: 0ms">
          <div class="flex items-center gap-1.5">
            <span class="chip"><UIcon name="i-hugeicons-instagram" class="size-3.5" />Instagram</span>
            <span class="chip">v2</span>
            <span class="chip text-brand-600"><UIcon name="i-hugeicons-hourglass" class="size-3.5" />2 gündür bekliyor</span>
          </div>
          <p class="mt-4 text-[17px] font-semibold tracking-[-0.01em] text-ink">Kış kampanyası lansmanı</p>
          <p class="mt-3 text-[14px] leading-[1.75] text-stone-700">
            Kışın en sıcak kaçamağı Delta'da.
            <mark class="rounded-[3px] bg-brand-100 px-0.5 text-inherit shadow-[inset_0_-2px_0_var(--color-brand-400)]">15 Aralık'a kadar %20 indirim</mark><sup class="ml-0.5 text-[10px] font-semibold text-brand-700">1</sup>
            sizi bekliyor. Kapalı havuz, spa ve çocuk kulübüyle
            <del class="rounded-[3px] bg-rose-100/70 px-0.5 text-rose-800/80">tüm aile için</del>
            <ins class="rounded-[3px] bg-emerald-100/80 px-0.5 text-emerald-900 no-underline">bütün aile için</ins>
            sıcacık bir tatil.
          </p>
        </div>

        <!-- anchored note -->
        <div class="enter absolute top-40 right-10 w-72 rounded-lg bg-white p-4 shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_16px_40px_-12px_rgb(12_10_9/0.22)]" style="--d: 120ms">
          <div class="flex items-start gap-2">
            <span class="grid size-5 shrink-0 place-items-center rounded-md bg-brand-500 text-[11px] font-semibold text-white">1</span>
            <q class="text-[13px] text-stone-600 italic">15 Aralık'a kadar %20 indirim</q>
          </div>
          <p class="mt-2.5 rounded-md bg-stone-50 px-2.5 py-2 text-[13px] text-stone-800 ring-1 ring-stone-200/70 ring-inset">Erken rezervasyon koşulunu da ekleyelim.</p>
          <div class="mt-3 grid grid-cols-2 gap-2">
            <span class="grid h-8 place-items-center rounded-md text-[13px] font-medium text-ink ring-1 ring-stone-200 ring-inset">Revizyon</span>
            <span class="grid h-8 place-items-center rounded-md bg-ink text-[13px] font-medium text-white">Onayla</span>
          </div>
        </div>

        <!-- diff stat -->
        <div class="enter absolute bottom-10 left-24 flex items-center gap-3 rounded-md bg-white px-3.5 py-2.5 text-[13px] shadow-[0_0_0_1px_rgb(12_10_9/0.06),0_8px_24px_-10px_rgb(12_10_9/0.18)]" style="--d: 240ms">
          <UIcon name="i-hugeicons-git-compare" class="size-4 text-stone-500" />
          <span class="font-medium text-ink">v1 → v2</span>
          <span class="text-emerald-700 tabular-nums">+3</span>
          <span class="text-rose-700 tabular-nums">−3</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* One-time entrance (first visit to the page): rise + fade, strong ease-out. */
.enter {
  animation: enter 520ms cubic-bezier(0.23, 1, 0.32, 1) both;
  animation-delay: calc(200ms + var(--d));
}
@keyframes enter {
  from { opacity: 0; transform: translateY(12px) scale(0.985); }
}
@media (prefers-reduced-motion: reduce) {
  .enter { animation: none; }
}
</style>
