<script setup lang="ts">
definePageMeta({
  layout: 'auth',
  middleware: [
    'guest',
    () => {
      if (!useAuthStore().challengeToken) {
        return navigateTo('/login')
      }
    },
  ],
})

const auth = useAuthStore()
const route = useRoute()
const useRecovery = ref(false)

const { data, loading, fieldProps, run } = useForm(
  async (form: { code: string; recovery_code: string }) => {
    await auth.completeTwoFactor(useRecovery.value ? { recovery_code: form.recovery_code } : { code: form.code })
    const redirect = route.query.redirect
    const safe = typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
    await navigateTo(safe ? redirect : '/')
  },
  { code: '', recovery_code: '' },
)

function toggle(): void {
  useRecovery.value = !useRecovery.value
  data.code = ''
  data.recovery_code = ''
}
</script>

<template>
  <q-form class="q-gutter-md" @submit.prevent="run">
    <div class="text-h6">{{ $t('auth.twoFactor.title') }}</div>
    <div class="text-body2">{{ useRecovery ? $t('auth.twoFactor.recoveryIntro') : $t('auth.twoFactor.codeIntro') }}</div>
    <q-input
      v-if="!useRecovery"
      v-model="data.code"
      :label="$t('auth.twoFactor.code')"
      inputmode="numeric"
      autocomplete="one-time-code"
      autofocus
      outlined
      v-bind="fieldProps('code')"
    />
    <q-input
      v-else
      v-model="data.recovery_code"
      :label="$t('auth.twoFactor.recoveryCode')"
      autofocus
      outlined
      v-bind="fieldProps('recovery_code')"
    />
    <q-btn type="submit" color="primary" class="full-width" :label="$t('auth.twoFactor.submit')" :loading="loading" />
    <div class="row justify-between">
      <a href="#" @click.prevent="toggle">{{ useRecovery ? $t('auth.twoFactor.useCode') : $t('auth.twoFactor.useRecovery') }}</a>
      <NuxtLink to="/login">{{ $t('auth.backToLogin') }}</NuxtLink>
    </div>
  </q-form>
</template>
