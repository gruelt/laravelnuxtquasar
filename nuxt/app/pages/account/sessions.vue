<script setup lang="ts">
import { Dialog, Notify } from 'quasar'
import type { TokenInfo } from '~/types/api'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced'] })

const { $api } = useNuxtApp()
const { t, locale } = useI18n()

const tokens = ref<TokenInfo[]>([])
const loading = ref(true)

const formatter = computed(
  () => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }),
)

function formatDate(value: string | null): string {
  return value ? formatter.value.format(new Date(value)) : t('account.sessions.never')
}

async function load(): Promise<void> {
  loading.value = true
  try {
    tokens.value = (await $api<{ data: TokenInfo[] }>('/user/tokens')).data
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    loading.value = false
  }
}

function revoke(token: TokenInfo): void {
  Dialog.create({
    title: t('account.sessions.revokeTitle'),
    message: t('account.sessions.revokeMessage', { name: token.name }),
    cancel: { flat: true, label: t('common.cancel') },
    ok: { color: 'negative', label: t('account.sessions.revoke') },
    persistent: true,
  }).onOk(async () => {
    try {
      await $api(`/user/tokens/${token.id}`, { method: 'DELETE' })
      await load()
    } catch {
      Notify.create({ type: 'negative', message: t('common.error') })
    }
  })
}

async function logoutOthers(): Promise<void> {
  try {
    await $api('/auth/logout-others', { method: 'POST' })
    Notify.create({ type: 'positive', message: t('account.sessions.loggedOutOthers') })
    await load()
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  }
}

onMounted(load)
</script>

<template>
  <div style="max-width: 720px">
    <div class="row items-center justify-between q-mb-md">
      <div class="text-h5">{{ $t('account.sessions.title') }}</div>
      <q-btn outline color="primary" :label="$t('account.sessions.logoutOthers')" :disable="tokens.length < 2" @click="logoutOthers" />
    </div>
    <q-card flat bordered>
      <q-inner-loading :showing="loading" />
      <q-list separator>
        <q-item v-for="token in tokens" :key="token.id">
          <q-item-section avatar><q-icon name="devices" /></q-item-section>
          <q-item-section>
            <q-item-label lines="1">
              {{ token.name }}
              <q-badge v-if="token.is_current" color="primary" class="q-ml-sm">{{ $t('account.sessions.thisDevice') }}</q-badge>
            </q-item-label>
            <q-item-label caption>{{ $t('account.sessions.lastUsed', { date: formatDate(token.last_used_at) }) }}</q-item-label>
          </q-item-section>
          <q-item-section v-if="!token.is_current" side>
            <q-btn flat round dense color="negative" icon="delete" :aria-label="$t('account.sessions.revoke')" @click="revoke(token)" />
          </q-item-section>
        </q-item>
      </q-list>
    </q-card>
  </div>
</template>
