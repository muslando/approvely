<script setup lang="ts">
import type { User } from '~/types/api'
import { apiErrorMessage } from '~/composables/useApi'
const { logout } = useSanctumAuth()

useHead({ title: 'Ayarlar · Approvely' })
const user = useSanctumUser<User>()
const { request } = useApi()
const toast = useToast()
const profileForm = ref({ name: user.value?.name ?? '', email: user.value?.email ?? '', avatar_url: user.value?.avatar_url ?? '' })
const saving = ref(false)
const error = ref('')

async function save() {
  if (saving.value) return
  saving.value = true
  error.value = ''
  try {
    const profile = await request<User>('/api/me', { method: 'PATCH', body: { ...profileForm.value, avatar_url: profileForm.value.avatar_url || null } })
    user.value = profile
    Object.assign(profileForm.value, { name: profile.name, email: profile.email, avatar_url: profile.avatar_url ?? '' })
    toast.add({ title: 'Profiliniz güncellendi.', color: 'success' })
  }
  catch (cause) {
    error.value = apiErrorMessage(cause, 'Profil kaydedilemedi.')
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <UDashboardPanel id="settings">
    <template #body>
      <BasePageHeader class="w-full max-w-3xl" title="Ayarlar" />
      <BaseCard class="w-full max-w-3xl" title="Profil bilgileri">
        <form class="space-y-4" @submit.prevent="save">
          <UFormField label="Ad soyad" required>
            <UInput v-model="profileForm.name" class="w-full" autocomplete="name" required :maxlength="150" />
          </UFormField>
          <UFormField label="E-posta" required>
            <UInput v-model="profileForm.email" class="w-full" type="email" autocomplete="email" required :maxlength="150" />
          </UFormField>
          <UFormField label="Profil fotoğrafı bağlantısı">
            <div class="flex items-center gap-3">
              <BaseAvatar
                :name="profileForm.name"
                :src="profileForm.avatar_url.trim()"
                :tone="user?.role === 'client' ? 'client' : 'am'"
                :size="40"
              />
              <UInput v-model="profileForm.avatar_url" class="min-w-0 flex-1" type="url" placeholder="https://" :maxlength="500" />
            </div>
          </UFormField>
          <p v-if="error" role="alert" class="text-sm text-error">{{ error }}</p>
          <UButton type="submit" :loading="saving">Değişiklikleri kaydet</UButton>
        </form>
      </BaseCard>

      <!-- Mobile: the sidebar's account menu is gone, so sign-out lives here (the client's "Profil" tab). -->
      <UButton variant="outline" color="error" size="xl" block icon="i-hugeicons-logout-03" class="max-w-xl lg:hidden" @click="logout()">Çıkış yap</UButton>
    </template>
  </UDashboardPanel>
</template>
