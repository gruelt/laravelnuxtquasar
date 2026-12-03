<script setup lang="ts">
const { brand } = useAppConfig()
const $q = useQuasar()
const drawerOpen = ref($q.screen.gt.sm)
</script>

<template>
  <q-layout view="hHh lpR fFf">
    <q-header bordered :class="$q.dark.isActive ? 'bg-dark text-white' : 'bg-white text-dark'">
      <q-toolbar>
        <q-btn flat dense round icon="menu" :aria-label="$t('menu.toggle')" @click="drawerOpen = !drawerOpen" />
        <q-toolbar-title class="row items-center no-wrap">
          <img :src="brand.logo" :alt="brand.name" width="28" height="28" class="q-mr-sm" />
          {{ brand.name }}
        </q-toolbar-title>
        <ThemeToggle class="gt-xs" />
        <LocaleSwitch class="q-mx-sm" />
        <UserMenu />
      </q-toolbar>
    </q-header>

    <q-drawer v-model="drawerOpen" show-if-above bordered :breakpoint="1024">
      <AppDrawerMenu />
      <ThemeToggle class="lt-sm q-pa-md" />
    </q-drawer>

    <q-page-container>
      <ImpersonationBanner />
      <q-page class="q-pa-md">
        <slot />
      </q-page>
    </q-page-container>
  </q-layout>
</template>
