<script setup lang="ts">
import { Notify } from 'quasar'

definePageMeta({ layout: 'auth', middleware: 'auth' })

const { $api } = useNuxtApp()
const auth = useAuthStore()
const route = useRoute()
const { t } = useI18n()

const verifying = ref(false)
const verifyFailed = ref(false)
const resending = ref(false)

async function verify(): Promise<void> {
  verifying.value = true
  try {
    const { id, hash, expires, signature } = route.query
    await $api('/auth/email/verify', {
      method: 'POST',
      body: { id, hash, expires, signature },
      skipAuthRedirect: true,
    } as Record<string, unknown>)
    await auth.fetchUser()
    await navigateTo('/')
  } catch {
    verifyFailed.value = true
  } finally {
    verifying.value = false
  }
}

async function resend(): Promise<void> {
  resending.value = true
  try {
    const response = await $api<{ message: string }>('/auth/email/verification-notification', { method: 'POST' })
    Notify.create({ type: 'positive', message: response.message })
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    resending.value = false
  }
}

async function logout(): Promise<void> {
  await auth.logout()
  await navigateTo('/login')
}

onMounted(async () => {
  if (route.query.signature) {
    await verify()
  } else if (auth.user?.email_verified) {
    await navigateTo('/')
  }
})
</script>

<template>
  <div class="q-gutter-md">
    <div class="text-h6">{{ $t('auth.verify.title') }}</div>
    <div v-if="verifying" class="row items-center q-gutter-sm">
      <q-spinner color="primary" />
      <span>{{ $t('auth.verify.verifying') }}</span>
    </div>
    <q-banner v-if="verifyFailed" class="bg-negative text-white" rounded>{{ $t('auth.verify.failed') }}</q-banner>
    <template v-if="!verifying">
      <div class="text-body2">{{ $t('auth.verify.notice') }}</div>
      <q-btn color="primary" class="full-width" :label="$t('auth.verify.resend')" :loading="resending" @click="resend" />
      <q-btn flat class="full-width" :label="$t('auth.verify.logout')" @click="logout" />
    </template>
  </div>
</template>
