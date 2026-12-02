<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()

const known = computed(() => [403, 404].includes(props.error.statusCode ?? 0))
const key = computed(() => (known.value ? String(props.error.statusCode) : 'other'))

function goHome(): void {
  void clearError({ redirect: '/' })
}
</script>

<template>
  <div class="row items-center justify-center q-pa-xl" style="min-height: 100vh">
    <div class="column items-center text-center q-gutter-md">
      <div class="text-h2 text-primary">{{ error.statusCode }}</div>
      <div class="text-h5">{{ $t(`error.${key}.title`) }}</div>
      <div>{{ $t(`error.${key}.message`) }}</div>
      <q-btn color="primary" :label="$t('error.home')" @click="goHome" />
    </div>
  </div>
</template>
