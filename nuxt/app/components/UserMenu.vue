<script setup lang="ts">
const auth = useAuthStore()

const initials = computed(() =>
  (auth.user?.name ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join(''),
)

const links = [
  { label: 'menu.profile', icon: 'person', to: '/account/profile' },
  { label: 'menu.password', icon: 'lock', to: '/account/password' },
  { label: 'menu.security', icon: 'security', to: '/account/security' },
]

async function logout(): Promise<void> {
  await auth.logout()
  await navigateTo('/login')
}
</script>

<template>
  <q-btn round flat dense :aria-label="$t('menu.userMenu')">
    <q-avatar size="32px" color="primary" text-color="white">
      <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user.name" />
      <template v-else>{{ initials }}</template>
    </q-avatar>
    <q-menu>
      <q-list style="min-width: 220px">
        <q-item>
          <q-item-section>
            <q-item-label>{{ auth.user?.name }}</q-item-label>
            <q-item-label caption>{{ auth.user?.email }}</q-item-label>
          </q-item-section>
        </q-item>
        <q-separator />
        <q-item v-for="link in links" :key="link.to" v-close-popup :to="link.to" clickable>
          <q-item-section avatar><q-icon :name="link.icon" /></q-item-section>
          <q-item-section>{{ $t(link.label) }}</q-item-section>
        </q-item>
        <q-separator />
        <q-item v-close-popup clickable @click="logout">
          <q-item-section avatar><q-icon name="logout" /></q-item-section>
          <q-item-section>{{ $t('menu.logout') }}</q-item-section>
        </q-item>
      </q-list>
    </q-menu>
  </q-btn>
</template>
