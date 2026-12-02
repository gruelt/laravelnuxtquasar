<script setup lang="ts">
definePageMeta({ layout: 'auth', middleware: 'guest' })

const auth = useAuthStore()
const route = useRoute()

const { data, loading, fieldProps, run } = useForm(
  async (form: { email: string; password: string }) => {
    const result = await auth.login(form.email, form.password)
    if (result === 'two_factor') {
      await navigateTo('/two-factor-challenge')
      return
    }
    const redirect = route.query.redirect
    const safe = typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
    await navigateTo(safe ? redirect : '/')
  },
  { email: '', password: '' },
)
</script>

<template>
  <q-form class="q-gutter-md" @submit.prevent="run">
    <div class="text-h6">{{ $t('auth.login.title') }}</div>
    <q-input v-model="data.email" type="email" :label="$t('auth.fields.email')" autocomplete="email" outlined v-bind="fieldProps('email')" />
    <q-input v-model="data.password" type="password" :label="$t('auth.fields.password')" autocomplete="current-password" outlined v-bind="fieldProps('password')" />
    <q-btn type="submit" color="primary" class="full-width" :label="$t('auth.login.submit')" :loading="loading" />
    <div class="row justify-between">
      <NuxtLink to="/forgot-password">{{ $t('auth.login.forgot') }}</NuxtLink>
      <NuxtLink to="/register">{{ $t('auth.login.register') }}</NuxtLink>
    </div>
  </q-form>
</template>
