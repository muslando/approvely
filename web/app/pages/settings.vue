<script setup lang="ts">
import type { User } from '~/types/api'

/**
 * Desktop: the profile form in a card. Mobile: a phone-settings screen — profile card on top,
 * "Profili düzenle" opens the form full screen, sign-out at the very bottom.
 */
useHead({ title: 'Ayarlar · Approvely' })
const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
const mobile = useIsMobile()
const editOpen = ref(false)
const mobileForm = ref<{ saving: boolean }>()
watch(mobile, m => { if (!m) editOpen.value = false })

const row = 'flex min-h-[56px] w-full items-center gap-3.5 px-4 text-left text-[16px] transition-colors active:bg-side'
</script>

<template>
  <UDashboardPanel id="settings">
    <template #body>
      <BasePageHeader class="w-full max-w-3xl" title="Ayarlar" />

      <BaseCard class="w-full max-w-3xl max-lg:hidden" title="Profil bilgileri">
        <SettingsProfileForm />
      </BaseCard>

      <!-- Mobile settings screen -->
      <div class="flex flex-col gap-6 lg:hidden">
        <section class="flex items-center gap-4 rounded-[14px] bg-white px-4 py-4 ring-1 ring-line">
          <BaseAvatar :name="user?.name" :src="user?.avatar_url" :tone="user?.role === 'client' ? 'client' : 'am'" :size="60" />
          <div class="min-w-0">
            <p class="truncate text-[18px] font-semibold text-ink">{{ user?.name }}</p>
            <p class="truncate text-[14px] text-muted">{{ user?.email }}</p>
            <p class="mt-0.5 truncate text-[13px] text-faint">{{ user?.role_label }}<template v-if="user?.customer"> · {{ user.customer.name }}</template></p>
          </div>
        </section>

        <section>
          <h2 class="px-4 pb-2 text-[13px] font-medium tracking-[0.04em] text-faint uppercase">Hesap</h2>
          <div class="divide-y divide-line-2 overflow-hidden rounded-[14px] bg-white ring-1 ring-line">
            <button type="button" :class="row" @click="editOpen = true">
              <UIcon name="i-hugeicons-user-edit-01" class="size-[22px] text-stone-500" />
              <span class="flex-1 text-ink">Profili düzenle</span>
              <UIcon name="i-hugeicons-arrow-right-01" class="size-5 text-faint" />
            </button>
          </div>
        </section>

        <section class="mt-2">
          <div class="overflow-hidden rounded-[14px] bg-white ring-1 ring-line">
            <button type="button" :class="row" class="justify-center font-medium text-late" @click="logout()">
              <UIcon name="i-hugeicons-logout-03" class="size-[22px]" />Çıkış yap
            </button>
          </div>
        </section>
      </div>

      <UModal v-model:open="editOpen" title="Profili düzenle" fullscreen>
        <template #body>
          <SettingsProfileForm ref="mobileForm" form-id="profile-form-mobile" hide-submit @saved="editOpen = false" />
        </template>
        <template #footer>
          <div class="flex w-full gap-3 pb-[env(safe-area-inset-bottom)] *:flex-1">
            <UButton variant="ghost" size="xl" class="h-12" @click="editOpen = false">Vazgeç</UButton>
            <UButton type="submit" form="profile-form-mobile" size="xl" class="h-12" :loading="mobileForm?.saving">Kaydet</UButton>
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
