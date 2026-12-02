<script setup lang="ts">
import { Notify } from 'quasar'
import type { Locale } from '~/types/api'

const { locale, t } = useI18n()
const { setLocale } = useTheme()

async function change(value: Locale): Promise<void> {
  try {
    await setLocale(value)
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  }
}

const options = [
  { value: 'en', label: 'English' },
  { value: 'fr', label: 'Français' },
]
</script>

<template>
  <q-select
    :model-value="locale"
    :options="options"
    :aria-label="$t('locale.label')"
    emit-value
    map-options
    dense
    outlined
    options-dense
    style="min-width: 120px"
    @update:model-value="change"
  />
</template>
