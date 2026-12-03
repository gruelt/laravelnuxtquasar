<script setup lang="ts">
const { brand } = useAppConfig()
</script>

<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <ImpersonationBanner />
      <q-page class="row items-center justify-center q-pa-md">
        <div class="column items-center" style="width: 100%; max-width: 420px">
          <div class="row items-center q-mb-lg q-gutter-sm">
            <img :src="brand.logo" :alt="brand.name" width="40" height="40" />
            <div class="text-h5">{{ brand.name }}</div>
          </div>
          <q-card class="full-width" flat bordered>
            <q-card-section>
              <slot />
            </q-card-section>
          </q-card>
          <div class="row items-center justify-between full-width q-mt-md">
            <ThemeToggle />
            <LocaleSwitch />
          </div>
        </div>
      </q-page>
    </q-page-container>
  </q-layout>
</template>
