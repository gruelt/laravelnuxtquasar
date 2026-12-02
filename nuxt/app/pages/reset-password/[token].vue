<script setup lang="ts">
import { Notify } from 'quasar'

definePageMeta({ layout: 'auth', middleware: 'guest' })

const { $api } = useNuxtApp()
const route = useRoute()
const { t } = useI18n()

const { data, loading, fieldProps, run } = useForm(
  async (form: { password: string; password_confirmation: string }) => {
    const response = await $api<{ message: string }>('/auth/reset-password', {
      method: 'POST',
      body: {
        token: String(route.params.token),
        email: String(route.query.email ?? ''),
        ...form,
      },
    })
    Notify.create({ type: 'positive', message: response.message ?? t('auth.reset.success') })
    await navigateTo('/login')
  },
  { password: '', password_confirmation: '' },
)
</script>

<template>
  <q-form class="q-gutter-md" @submit.prevent="run">
    <div class="text-h6">{{ $t('auth.reset.title') }}</div>
    <q-input :model-value="String(route.query.email ?? '')" type="email" :label="$t('auth.fields.email')" outlined readonly v-bind="fieldProps('email')" />
    <q-input v-model="data.password" type="password" :label="$t('auth.fields.newPassword')" autocomplete="new-password" outlined v-bind="fieldProps('password')" />
    <q-input v-model="data.password_confirmation" type="password" :label="$t('auth.fields.passwordConfirmation')" autocomplete="new-password" outlined v-bind="fieldProps('password_confirmation')" />
    <q-btn type="submit" color="primary" class="full-width" :label="$t('auth.reset.submit')" :loading="loading" />
  </q-form>
</template>
