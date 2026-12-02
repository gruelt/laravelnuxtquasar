<script setup lang="ts">
definePageMeta({ layout: 'auth', middleware: 'guest' })

const { $api } = useNuxtApp()
const message = ref<string | null>(null)

const { data, loading, fieldProps, run } = useForm(
  async (form: { email: string }) => {
    const response = await $api<{ message: string }>('/auth/forgot-password', {
      method: 'POST',
      body: { email: form.email },
    })
    message.value = response.message
  },
  { email: '' },
)
</script>

<template>
  <q-form class="q-gutter-md" @submit.prevent="run">
    <div class="text-h6">{{ $t('auth.forgot.title') }}</div>
    <div class="text-body2">{{ $t('auth.forgot.intro') }}</div>
    <q-banner v-if="message" class="bg-positive text-white" rounded>{{ message }}</q-banner>
    <q-input v-model="data.email" type="email" :label="$t('auth.fields.email')" autocomplete="email" outlined v-bind="fieldProps('email')" />
    <q-btn type="submit" color="primary" class="full-width" :label="$t('auth.forgot.submit')" :loading="loading" />
    <div class="text-center">
      <NuxtLink to="/login">{{ $t('auth.backToLogin') }}</NuxtLink>
    </div>
  </q-form>
</template>
