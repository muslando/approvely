<script setup lang="ts">
import type { User } from '~/types/api'

const user = useSanctumUser<User>()
const { logout } = useSanctumAuth()
</script>

<template>
  <div class="p-8">
    <p>Merhaba {{ user?.name }} ({{ user?.role_label }})</p>
    <UButton class="mt-4" variant="outline" @click="logout()">Çıkış</UButton>
  </div>
</template>
