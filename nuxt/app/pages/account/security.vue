<script setup lang="ts">
import { copyToClipboard, Notify } from 'quasar'

definePageMeta({ middleware: ['auth', 'verified'] })

type PasswordAction = 'enable' | 'show' | 'regenerate' | 'disable'

const { $api } = useNuxtApp()
const { t } = useI18n()
const auth = useAuthStore()
const route = useRoute()

const isEnabled = computed(() => auth.user?.two_factor_enabled === true)
const isRequired = computed(() => auth.user?.two_factor_required === true)
const isForced = computed(() => isRequired.value && !isEnabled.value)
const cameFromForced = ref(route.query.forced === '1')

const setup = ref<{ secret: string; qr_svg: string } | null>(null)
const recoveryCodes = ref<string[]>([])
const dialogAction = ref<PasswordAction | null>(null)
const dialogOpen = computed({
  get: () => dialogAction.value !== null,
  set: (open: boolean) => {
    if (!open) {
      dialogAction.value = null
    }
  },
})

const dialogConfig = computed(() => {
  switch (dialogAction.value) {
    case 'show':
      return { title: t('account.security.showCodes'), label: t('account.security.showCodes'), color: 'primary' }
    case 'regenerate':
      return { title: t('account.security.regenerate'), label: t('account.security.regenerate'), color: 'primary' }
    case 'disable':
      return { title: t('account.security.disable'), label: t('account.security.disable'), color: 'negative' }
    default:
      return { title: t('account.security.enable'), label: t('account.security.enable'), color: 'primary' }
  }
})

interface DialogResult {
  action: PasswordAction
  data: unknown
}

async function runDialogAction(password: string): Promise<DialogResult> {
  const action = dialogAction.value ?? 'enable'
  switch (action) {
    case 'show':
      return { action, data: await $api<{ recovery_codes: string[] }>('/user/two-factor/recovery-codes/show', { method: 'POST', body: { password } }) }
    case 'regenerate':
      return { action, data: await $api<{ recovery_codes: string[] }>('/user/two-factor/recovery-codes', { method: 'POST', body: { password } }) }
    case 'disable':
      return { action, data: await $api('/user/two-factor', { method: 'DELETE', body: { password } }) }
    default:
      return { action, data: await $api<{ secret: string; qr_svg: string }>('/user/two-factor', { method: 'POST', body: { password } }) }
  }
}

async function onDialogDone(outcome: unknown): Promise<void> {
  const { action, data: result } = outcome as DialogResult
  if (action === 'enable') {
    if (isForced.value) {
      cameFromForced.value = true
    }
    setup.value = result as { secret: string; qr_svg: string }
  } else if (action === 'show' || action === 'regenerate') {
    recoveryCodes.value = (result as { recovery_codes: string[] }).recovery_codes
  } else if (action === 'disable') {
    await auth.fetchUser()
    Notify.create({ type: 'positive', message: t('account.security.disabled') })
  }
}

const { data: confirmData, loading: confirming, fieldProps: confirmFieldProps, run: confirm } = useForm(
  async (form: { code: string }) => {
    const response = await $api<{ recovery_codes: string[] }>('/user/two-factor/confirm', { method: 'POST', body: form })
    recoveryCodes.value = response.recovery_codes
    setup.value = null
    confirmData.code = ''
    await auth.fetchUser()
  },
  { code: '' },
)

async function copyCodes(): Promise<void> {
  try {
    await copyToClipboard(recoveryCodes.value.join('\n'))
    Notify.create({ type: 'positive', message: t('account.security.copied') })
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  }
}

function downloadCodes(): void {
  const url = URL.createObjectURL(new Blob([recoveryCodes.value.join('\n') + '\n'], { type: 'text/plain' }))
  const link = document.createElement('a')
  link.href = url
  link.download = 'recovery-codes.txt'
  link.click()
  URL.revokeObjectURL(url)
}
</script>

<template>
  <div class="q-gutter-md" style="max-width: 640px">
    <div class="text-h5">{{ $t('account.security.title') }}</div>

    <q-banner v-if="isForced" rounded class="bg-warning text-dark">
      <template #avatar><q-icon name="warning" /></template>
      {{ $t('account.security.forced') }}
    </q-banner>

    <q-card v-if="recoveryCodes.length > 0" flat bordered>
      <q-card-section>
        <div class="text-h6">{{ $t('account.security.recoveryCodes') }}</div>
        <p>{{ $t('account.security.recoveryIntro') }}</p>
        <div class="row q-col-gutter-sm">
          <div v-for="code in recoveryCodes" :key="code" class="col-6">
            <code class="text-body1">{{ code }}</code>
          </div>
        </div>
      </q-card-section>
      <q-card-actions>
        <q-btn flat color="primary" icon="content_copy" :label="$t('account.security.copy')" @click="copyCodes" />
        <q-btn flat color="primary" icon="download" :label="$t('account.security.download')" @click="downloadCodes" />
        <q-space />
        <q-btn v-if="cameFromForced" color="primary" :label="$t('account.security.continue')" to="/" />
        <q-btn v-else flat :label="$t('account.security.done')" @click="recoveryCodes = []" />
      </q-card-actions>
    </q-card>

    <q-card v-else-if="setup" flat bordered>
      <q-card-section>
        <div class="text-h6">{{ $t('account.security.setupTitle') }}</div>
        <p>{{ $t('account.security.setupIntro') }}</p>
        <!-- eslint-disable-next-line vue/no-v-html -->
        <div class="flex flex-center q-my-md" style="background: white; padding: 8px; width: fit-content" v-html="setup.qr_svg" />
        <p>
          {{ $t('account.security.secretLabel') }}
          <code>{{ setup.secret }}</code>
        </p>
        <q-form class="q-gutter-md" @submit.prevent="confirm">
          <q-input
            v-model="confirmData.code"
            outlined
            inputmode="numeric"
            autocomplete="one-time-code"
            :label="$t('auth.twoFactor.code')"
            v-bind="confirmFieldProps('code')"
          />
          <div class="row q-gutter-sm">
            <q-btn type="submit" color="primary" :label="$t('common.confirm')" :loading="confirming" />
            <q-btn flat :label="$t('common.cancel')" @click="setup = null" />
          </div>
        </q-form>
      </q-card-section>
    </q-card>

    <q-card v-else-if="isEnabled" flat bordered>
      <q-card-section>
        <div class="text-h6">
          {{ $t('account.security.enabledTitle') }}
          <q-badge color="positive" class="q-ml-sm">{{ $t('account.security.enabledBadge') }}</q-badge>
        </div>
        <p class="q-mt-sm">{{ $t('account.security.enabledIntro') }}</p>
      </q-card-section>
      <q-card-actions>
        <q-btn flat color="primary" :label="$t('account.security.showCodes')" @click="dialogAction = 'show'" />
        <q-btn flat color="primary" :label="$t('account.security.regenerate')" @click="dialogAction = 'regenerate'" />
        <q-btn v-if="!isRequired" flat color="negative" :label="$t('account.security.disable')" @click="dialogAction = 'disable'" />
        <q-space />
        <q-btn v-if="cameFromForced" color="primary" :label="$t('account.security.continue')" to="/" />
      </q-card-actions>
    </q-card>

    <q-card v-else flat bordered>
      <q-card-section>
        <div class="text-h6">{{ $t('account.security.disabledTitle') }}</div>
        <p class="q-mt-sm">{{ $t('account.security.disabledIntro') }}</p>
        <q-btn color="primary" :label="$t('account.security.enable')" @click="dialogAction = 'enable'" />
      </q-card-section>
    </q-card>

    <PasswordDialog
      v-model="dialogOpen"
      :title="dialogConfig.title"
      :confirm-label="dialogConfig.label"
      :color="dialogConfig.color"
      :action="runDialogAction"
      @done="onDialogDone"
    />
  </div>
</template>
