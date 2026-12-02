<script setup lang="ts">
import { Dialog, Notify } from 'quasar'
import type { Role } from '~/types/api'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced', 'can'], can: 'manage_settings' })

const { $api } = useNuxtApp()
const { t } = useI18n()
const auth = useAuthStore()

const roleNames = ref<string[]>([])
const selected = ref<string[]>([])
const loading = ref(true)
const saving = ref(false)

async function load(): Promise<void> {
  try {
    const [roles, settings] = await Promise.all([
      $api<{ data: Role[] }>('/admin/roles'),
      $api<{ two_factor_required_roles: string[] }>('/admin/settings'),
    ])
    roleNames.value = [...roles.data].sort((a, b) => a.level - b.level).map((role) => role.name)
    selected.value = settings.two_factor_required_roles
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    loading.value = false
  }
}

async function persist(): Promise<void> {
  saving.value = true
  try {
    const response = await $api<{ two_factor_required_roles: string[] }>('/admin/settings', {
      method: 'PUT',
      body: { two_factor_required_roles: selected.value },
    })
    selected.value = response.two_factor_required_roles
    Notify.create({ type: 'positive', message: t('admin.settings.saved') })
    await auth.fetchUser()
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    saving.value = false
  }
}

function save(): void {
  const user = auth.user
  const lockedOut =
    user !== null && !user.two_factor_enabled && user.roles.some((role) => selected.value.includes(role))
  if (!lockedOut) {
    void persist()
    return
  }
  Dialog.create({
    title: t('admin.settings.warnTitle'),
    message: t('admin.settings.warnMessage'),
    cancel: { flat: true, label: t('common.cancel') },
    ok: { color: 'warning', label: t('admin.settings.warnConfirm') },
    persistent: true,
  }).onOk(() => {
    void persist()
  })
}

onMounted(load)
</script>

<template>
  <div style="max-width: 640px">
    <div class="text-h5 q-mb-md">{{ $t('admin.settings.title') }}</div>
    <q-card flat bordered>
      <q-inner-loading :showing="loading" />
      <q-form @submit.prevent="save">
        <q-card-section>
          <q-select
            v-model="selected"
            multiple
            use-chips
            outlined
            :options="roleNames"
            :label="$t('admin.settings.twoFactorRoles')"
            :hint="$t('admin.settings.twoFactorHint')"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn type="submit" color="primary" :label="$t('common.save')" :loading="saving" :disable="loading" />
        </q-card-actions>
      </q-form>
    </q-card>
  </div>
</template>
