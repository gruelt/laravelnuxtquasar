<script setup lang="ts">
import { Notify } from 'quasar'
import type { User } from '~/types/api'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced'] })

const { $api } = useNuxtApp()
const { t } = useI18n()
const auth = useAuthStore()

const { data, loading, fieldProps, run } = useForm(
  async (form: { name: string; email: string }) => {
    const emailChanged = form.email !== auth.user?.email
    const response = await $api<{ data: User }>('/user/profile', { method: 'PUT', body: form })
    auth.user = response.data
    Notify.create({
      type: 'positive',
      message: emailChanged ? t('account.profile.emailChanged') : t('account.profile.saved'),
    })
  },
  { name: auth.user?.name ?? '', email: auth.user?.email ?? '' },
)

const avatarFile = ref<File | null>(null)
const avatarLoading = ref(false)
const avatarError = ref<string | undefined>()

async function updateAvatar(file: File | null): Promise<void> {
  if (!file) {
    return
  }
  avatarLoading.value = true
  avatarError.value = undefined
  try {
    const body = new FormData()
    body.append('avatar', file)
    auth.user = (await $api<{ data: User }>('/user/avatar', { method: 'POST', body })).data
  } catch (e) {
    const err = e as { data?: { errors?: Record<string, string[]>; message?: string } }
    avatarError.value = err.data?.errors?.avatar?.[0] ?? err.data?.message ?? t('common.error')
  } finally {
    avatarFile.value = null
    avatarLoading.value = false
  }
}

function onAvatarRejected(): void {
  avatarError.value = t('account.profile.avatarRejected')
}

async function removeAvatar(): Promise<void> {
  avatarLoading.value = true
  try {
    auth.user = (await $api<{ data: User }>('/user/avatar', { method: 'DELETE' })).data
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    avatarLoading.value = false
  }
}

const deleteOpen = ref(false)

async function deleteAccount(password: string): Promise<void> {
  await $api('/user', { method: 'DELETE', body: { password } })
}

async function onAccountDeleted(): Promise<void> {
  auth.clear()
  await navigateTo('/login')
}

const initials = computed(() => (auth.user?.name ?? '').charAt(0).toUpperCase())
</script>

<template>
  <div class="q-gutter-md" style="max-width: 640px">
    <div class="text-h5">{{ $t('account.profile.title') }}</div>

    <q-card flat bordered>
      <q-card-section class="row items-center q-gutter-md">
        <q-avatar size="72px" color="primary" text-color="white">
          <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user.name" />
          <template v-else>{{ initials }}</template>
        </q-avatar>
        <div class="col">
          <q-file
            v-model="avatarFile"
            accept="image/*"
            :max-file-size="2 * 1024 * 1024"
            outlined
            dense
            :label="$t('account.profile.avatar')"
            :loading="avatarLoading"
            :error="avatarError !== undefined"
            :error-message="avatarError"
            @update:model-value="updateAvatar"
            @rejected="onAvatarRejected"
          />
          <q-btn v-if="auth.user?.avatar_url" flat color="negative" class="q-mt-sm" :label="$t('account.profile.removeAvatar')" :disable="avatarLoading" @click="removeAvatar" />
        </div>
      </q-card-section>
    </q-card>

    <q-card flat bordered>
      <q-card-section>
        <q-form class="q-gutter-md" @submit.prevent="run">
          <q-input v-model="data.name" outlined autocomplete="name" :label="$t('auth.fields.name')" v-bind="fieldProps('name')" />
          <q-input v-model="data.email" type="email" outlined autocomplete="email" :label="$t('auth.fields.email')" v-bind="fieldProps('email')" />
          <q-btn type="submit" color="primary" :label="$t('common.save')" :loading="loading" />
        </q-form>
      </q-card-section>
    </q-card>

    <q-card flat bordered class="border-negative">
      <q-card-section>
        <div class="text-h6 text-negative">{{ $t('account.profile.dangerZone') }}</div>
        <p class="q-mt-sm">{{ $t('account.profile.deleteWarning') }}</p>
        <q-btn color="negative" outline :label="$t('account.profile.deleteAccount')" @click="deleteOpen = true" />
      </q-card-section>
    </q-card>

    <PasswordDialog
      v-model="deleteOpen"
      color="negative"
      :title="$t('account.profile.deleteAccount')"
      :message="$t('account.profile.deleteConfirm')"
      :confirm-label="$t('common.delete')"
      :action="deleteAccount"
      @done="onAccountDeleted"
    />
  </div>
</template>
