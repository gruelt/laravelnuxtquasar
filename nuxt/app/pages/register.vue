<script setup lang="ts">
definePageMeta({ layout: 'auth', middleware: 'guest' })

const auth = useAuthStore()

const { data, loading, fieldProps, run } = useForm(
  async (form: { name: string; email: string; password: string; password_confirmation: string }) => {
    await auth.register(form)
    await navigateTo('/verify-email')
  },
  { name: '', email: '', password: '', password_confirmation: '' },
)
</script>

<template>
  <q-form class="q-gutter-md" @submit.prevent="run">
    <div class="text-h6">{{ $t('auth.register.title') }}</div>
    <q-input v-model="data.name" :label="$t('auth.fields.name')" autocomplete="name" outlined v-bind="fieldProps('name')" />
    <q-input v-model="data.email" type="email" :label="$t('auth.fields.email')" autocomplete="email" outlined v-bind="fieldProps('email')" />
    <q-input v-model="data.password" type="password" :label="$t('auth.fields.password')" autocomplete="new-password" outlined v-bind="fieldProps('password')" />
    <q-input v-model="data.password_confirmation" type="password" :label="$t('auth.fields.passwordConfirmation')" autocomplete="new-password" outlined v-bind="fieldProps('password_confirmation')" />
    <q-btn type="submit" color="primary" class="full-width" :label="$t('auth.register.submit')" :loading="loading" />
    <div class="text-center">
      <NuxtLink to="/login">{{ $t('auth.register.haveAccount') }}</NuxtLink>
    </div>
  </q-form>
</template>
