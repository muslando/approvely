<script setup lang="ts">
import type { User } from '~/types/api'
import DashAmHome from '~/components/dash/AmHome.vue'
import DashClientHome from '~/components/dash/ClientHome.vue'

/** Home (/): the AM's agency overview, or the approver's welcome screen. */
useHead({ title: 'Özet · Approvely' })
const user = useSanctumUser<User>()
</script>

<template>
  <DashClientHome v-if="user?.role === 'client'" />
  <DashAmHome v-else />
</template>
