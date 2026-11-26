<script setup lang="ts">
import type { User } from '~/types/api'

useHead({ title: 'Yeni içerik · Approvely' })
const user = useSanctumUser<User>()
if (user.value?.role !== 'account_manager') {
  throw createError({ statusCode: 403, statusMessage: 'Bu sayfa yalnızca hesap yöneticileri içindir.' })
}
</script>

<template>
  <UDashboardPanel id="content-new">
    <template #body>
      <BasePageHeader title="Yeni içerik" subtitle="Taslak olarak kaydedilir; hazır olunca müşteriye gönderirsin." />
      <ComposeForm @saved="c => navigateTo(`/contents/${c.id}`)" />
    </template>
  </UDashboardPanel>
</template>
