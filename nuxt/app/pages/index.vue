<script setup lang="ts">
definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced'] })

const auth = useAuthStore()
</script>

<template>
  <div class="q-gutter-md" style="max-width: 720px">
    <div class="text-h5">{{ $t('dashboard.welcome', { name: auth.user?.name }) }}</div>
    <q-card flat bordered>
      <q-card-section>{{ $t('dashboard.intro') }}</q-card-section>
    </q-card>
  </div>
</template>
