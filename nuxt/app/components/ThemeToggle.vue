<script setup lang="ts">
import { Notify } from 'quasar'
import type { ThemeMode } from '~/types/api'

const { accents } = useAppConfig()
const { mode, accent, setMode, setAccent } = useTheme()
const { t } = useI18n()

async function safely(change: () => Promise<void>): Promise<void> {
  try {
    await change()
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  }
}

const modes: { value: ThemeMode; icon: string; label: string }[] = [
  { value: 'light', icon: 'light_mode', label: 'theme.light' },
  { value: 'dark', icon: 'dark_mode', label: 'theme.dark' },
  { value: 'system', icon: 'brightness_auto', label: 'theme.system' },
]
</script>

<template>
  <div class="row items-center q-gutter-sm">
    <q-btn-group flat>
      <q-btn
        v-for="item in modes"
        :key="item.value"
        :icon="item.icon"
        :color="mode === item.value ? 'primary' : undefined"
        :aria-label="$t(item.label)"
        flat
        dense
        @click="safely(() => setMode(item.value))"
      >
        <q-tooltip>{{ $t(item.label) }}</q-tooltip>
      </q-btn>
    </q-btn-group>
    <div class="row items-center q-gutter-xs">
      <q-btn
        v-for="(color, name) in accents"
        :key="name"
        round
        dense
        size="xs"
        :style="{ backgroundColor: color }"
        :icon="accent === name ? 'check' : undefined"
        text-color="white"
        :aria-label="String(name)"
        @click="safely(() => setAccent(String(name)))"
      />
    </div>
  </div>
</template>
