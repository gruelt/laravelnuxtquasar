<script setup lang="ts">
import { Notify } from 'quasar'
import type { QTableColumn } from 'quasar'
import type { Role } from '~/types/api'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced', 'can'], can: 'view_roles' })

const { $api } = useNuxtApp()
const { t } = useI18n()

const roles = ref<Role[]>([])
const loading = ref(true)

const columns = computed<QTableColumn[]>(() => [
  { name: 'name', label: t('admin.roles.name'), field: 'name', align: 'left' },
  { name: 'description', label: t('admin.roles.description'), field: 'description', align: 'left' },
  { name: 'level', label: t('admin.roles.level'), field: 'level', align: 'right' },
  { name: 'users_count', label: t('admin.roles.usersCount'), field: 'users_count', align: 'right' },
])

onMounted(async () => {
  try {
    const response = await $api<{ data: Role[] }>('/admin/roles')
    roles.value = [...response.data].sort((a, b) => a.level - b.level)
  } catch {
    Notify.create({ type: 'negative', message: t('common.error') })
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div style="max-width: 900px">
    <div class="text-h5 q-mb-md">{{ $t('admin.roles.title') }}</div>
    <q-table flat bordered :rows="roles" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 0 }" hide-pagination />
  </div>
</template>
