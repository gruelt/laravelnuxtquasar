<script setup lang="ts">
import { Notify } from 'quasar'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced'] })

const { $api } = useNuxtApp()
const { t } = useI18n()

const { data, loading, fieldProps, run } = useForm(
  async (form: { current_password: string; password: string; password_confirmation: string }) => {
    await $api('/user/password', { method: 'PUT', body: form })
    Notify.create({ type: 'positive', message: t('account.password.success') })
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
  },
  { current_password: '', password: '', password_confirmation: '' },
)
</script>

<template>
  <div style="max-width: 520px">
    <div class="text-h5 q-mb-md">{{ $t('account.password.title') }}</div>
    <q-card flat bordered>
      <q-card-section>
        <q-form class="q-gutter-md" @submit.prevent="run">
          <q-input v-model="data.current_password" type="password" outlined autocomplete="current-password" :label="$t('account.password.current')" v-bind="fieldProps('current_password')" />
          <q-input v-model="data.password" type="password" outlined autocomplete="new-password" :label="$t('auth.fields.newPassword')" v-bind="fieldProps('password')" />
          <q-input v-model="data.password_confirmation" type="password" outlined autocomplete="new-password" :label="$t('auth.fields.passwordConfirmation')" v-bind="fieldProps('password_confirmation')" />
          <q-btn type="submit" color="primary" :label="$t('common.save')" :loading="loading" />
        </q-form>
      </q-card-section>
    </q-card>
  </div>
</template>
