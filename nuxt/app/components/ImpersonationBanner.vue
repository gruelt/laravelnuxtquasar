<script setup lang="ts">
import { Notify } from 'quasar'

const auth = useAuthStore()
const { t } = useI18n()
const leaving = ref(false)

async function leave(): Promise<void> {
  leaving.value = true
  try {
    await auth.stopImpersonating()
    await navigateTo('/admin/users')
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    leaving.value = false
  }
}
</script>

<template>
  <q-banner v-if="auth.isImpersonating" dense class="bg-warning text-dark" role="status">
    <template #avatar><q-icon name="switch_account" /></template>
    {{ $t('impersonation.banner', { name: auth.user?.name }) }}
    <template #action>
      <q-btn flat dense no-caps icon="logout" :label="$t('impersonation.leave')" :loading="leaving" @click="leave" />
    </template>
  </q-banner>
</template>
