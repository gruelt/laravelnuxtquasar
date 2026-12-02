<script setup lang="ts">
import type { Locale } from '~/types/api'

const { locale } = useI18n()
const { setLocale } = useTheme()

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
    @update:model-value="(value: Locale) => setLocale(value)"
  />
</template>
