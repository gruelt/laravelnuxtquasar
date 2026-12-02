<script setup lang="ts">
import { menu } from '~/config/menu'

const auth = useAuthStore()
const route = useRoute()

const isForcedTwoFactorSetup = computed(
  () => auth.user !== null && auth.user.two_factor_required && !auth.user.two_factor_enabled,
)

const sections = computed(() =>
  menu
    .map((section) => ({
      ...section,
      items: section.items.filter((item) => {
        if (isForcedTwoFactorSetup.value) {
          return item.to === '/account/security'
        }
        return item.can === undefined || auth.can(item.can)
      }),
    }))
    .filter((section) => section.items.length > 0),
)

function isActive(to: string): boolean {
  return to === '/' ? route.path === '/' : route.path.startsWith(to)
}
</script>

<template>
  <q-list padding>
    <template v-for="section in sections" :key="section.label">
      <q-item-label header>{{ $t(section.label) }}</q-item-label>
      <q-item
        v-for="item in section.items"
        :key="item.to"
        :to="item.to"
        :active="isActive(item.to)"
        active-class="text-primary"
        clickable
        v-ripple
      >
        <q-item-section avatar>
          <q-icon :name="item.icon" />
        </q-item-section>
        <q-item-section>{{ $t(item.label) }}</q-item-section>
      </q-item>
    </template>
  </q-list>
</template>
