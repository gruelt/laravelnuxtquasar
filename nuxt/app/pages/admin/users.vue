<script setup lang="ts">
import { Dialog, Notify } from 'quasar'
import type { QTableColumn } from 'quasar'
import type { AdminUser, AdminUsersPage, Role } from '~/types/api'

definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced', 'can'], can: 'manage_users' })

const { $api } = useNuxtApp()
const { t } = useI18n()
const auth = useAuthStore()

const rows = ref<AdminUser[]>([])
const loading = ref(false)
const search = ref('')
const role = ref<string | null>(null)
const roleNames = ref<string[]>(['user', 'manager', 'admin'])
const assignableRoles = ref<string[]>([])
const pagination = ref({ page: 1, rowsPerPage: 15, rowsNumber: 0 })

const editing = ref<AdminUser | null>(null)
const dialogOpen = ref(false)

const columns = computed<QTableColumn[]>(() => [
  { name: 'name', label: t('admin.users.name'), field: 'name', align: 'left' },
  { name: 'email', label: t('admin.users.email'), field: 'email', align: 'left' },
  { name: 'roles', label: t('admin.users.roles'), field: 'roles', align: 'left' },
  { name: 'verified', label: t('admin.users.verified'), field: 'email_verified', align: 'center' },
  { name: 'two_factor', label: t('admin.users.twoFactor'), field: 'two_factor_enabled', align: 'center' },
  { name: 'actions', label: t('admin.users.actions'), field: 'id', align: 'right' },
])

const roleOptions = computed(() => [{ label: t('admin.users.allRoles'), value: null }, ...roleNames.value.map((name) => ({ label: name, value: name }))])

let latestRequest = 0
let debounce: ReturnType<typeof setTimeout> | undefined

async function fetchPage(page: number, perPage: number): Promise<void> {
  clearTimeout(debounce)
  const requestId = ++latestRequest
  loading.value = true
  try {
    const response = await $api<AdminUsersPage>('/admin/users', {
      query: {
        page,
        per_page: perPage,
        search: search.value || undefined,
        role: role.value || undefined,
      },
    })
    if (requestId !== latestRequest) {
      return
    }
    rows.value = response.data
    assignableRoles.value = response.meta.assignable_roles
    pagination.value = { page: response.meta.current_page, rowsPerPage: response.meta.per_page, rowsNumber: response.meta.total }
  } catch {
    if (requestId === latestRequest) {
      Notify.create({ type: 'negative', message: t('common.error') })
    }
  } finally {
    if (requestId === latestRequest) {
      loading.value = false
    }
  }
}

function onRequest(props: { pagination: { page: number; rowsPerPage: number } }): void {
  void fetchPage(props.pagination.page, props.pagination.rowsPerPage)
}

watch(search, () => {
  clearTimeout(debounce)
  debounce = setTimeout(() => void fetchPage(1, pagination.value.rowsPerPage), 300)
})

watch(role, () => {
  void fetchPage(1, pagination.value.rowsPerPage)
})

onBeforeUnmount(() => clearTimeout(debounce))

function edit(user: AdminUser): void {
  editing.value = user
  dialogOpen.value = true
}

function impersonate(user: AdminUser): void {
  Dialog.create({
    title: t('admin.users.impersonateTitle', { name: user.name }),
    message: t('admin.users.impersonateMessage', { name: user.name }),
    cancel: { flat: true, label: t('common.cancel') },
    ok: { color: 'primary', label: t('common.confirm') },
    persistent: true,
  }).onOk(async () => {
    try {
      await auth.impersonate(user.id)
      await navigateTo('/')
    } catch (e) {
      const status = (e as { status?: number; statusCode?: number }).status ?? (e as { statusCode?: number }).statusCode
      Notify.create({ type: 'negative', message: t(status === 403 ? 'admin.users.impersonateFailed' : 'common.error') })
    }
  })
}

async function onSaved(updated: AdminUser): Promise<void> {
  rows.value = rows.value.map((row) => (row.id === updated.id ? updated : row))
  if (updated.id === auth.user?.id) {
    try {
      await auth.fetchUser()
    } catch {
      Notify.create({ type: 'negative', message: t('common.error') })
    }
  }
}

onMounted(async () => {
  if (auth.can('view_roles')) {
    try {
      const response = await $api<{ data: Role[] }>('/admin/roles')
      roleNames.value = [...response.data].sort((a, b) => a.level - b.level).map((r) => r.name)
    } catch {
      // Keep the fixed fallback list.
    }
  }
  await fetchPage(1, pagination.value.rowsPerPage)
})
</script>

<template>
  <div>
    <div class="text-h5 q-mb-md">{{ $t('admin.users.title') }}</div>
    <q-table
      v-model:pagination="pagination"
      flat
      bordered
      :rows="rows"
      :columns="columns"
      row-key="id"
      :loading="loading"
      :rows-per-page-options="[10, 15, 25, 50, 100]"
      :no-data-label="$t('admin.users.noData')"
      @request="onRequest"
    >
      <template #top>
        <div class="row q-col-gutter-md full-width">
          <div class="col-12 col-sm-6">
            <q-input v-model="search" dense outlined clearable :label="$t('admin.users.search')">
              <template #prepend><q-icon name="search" /></template>
            </q-input>
          </div>
          <div class="col-12 col-sm-4">
            <q-select v-model="role" dense outlined emit-value map-options :options="roleOptions" :label="$t('admin.users.roleFilter')" />
          </div>
        </div>
      </template>
      <template #body-cell-name="props">
        <q-td :props="props">
          <div class="row items-center no-wrap">
            <q-avatar size="32px" color="primary" text-color="white" class="q-mr-sm">
              <img v-if="props.row.avatar_url" :src="props.row.avatar_url" alt="" />
              <template v-else>{{ props.row.name.charAt(0).toUpperCase() }}</template>
            </q-avatar>
            {{ props.row.name }}
          </div>
        </q-td>
      </template>
      <template #body-cell-roles="props">
        <q-td :props="props">
          <q-badge v-for="name in props.row.roles" :key="name" color="primary" class="q-mr-xs">{{ name }}</q-badge>
        </q-td>
      </template>
      <template #body-cell-verified="props">
        <q-td :props="props">
          <q-icon :name="props.row.email_verified ? 'check_circle' : 'cancel'" :color="props.row.email_verified ? 'positive' : 'grey'" size="sm">
            <q-tooltip>{{ props.row.email_verified ? $t('admin.users.yes') : $t('admin.users.no') }}</q-tooltip>
          </q-icon>
        </q-td>
      </template>
      <template #body-cell-two_factor="props">
        <q-td :props="props">
          <q-icon :name="props.row.two_factor_enabled ? 'check_circle' : 'cancel'" :color="props.row.two_factor_enabled ? 'positive' : 'grey'" size="sm">
            <q-tooltip>{{ props.row.two_factor_enabled ? $t('admin.users.yes') : $t('admin.users.no') }}</q-tooltip>
          </q-icon>
        </q-td>
      </template>
      <template #body-cell-actions="props">
        <q-td :props="props">
          <q-btn v-if="props.row.can_impersonate" flat round dense icon="switch_account" :aria-label="$t('admin.users.impersonate')" @click="impersonate(props.row)">
            <q-tooltip>{{ $t('admin.users.impersonate') }}</q-tooltip>
          </q-btn>
          <q-btn flat round dense icon="edit" :aria-label="$t('admin.users.editRoles')" @click="edit(props.row)" />
        </q-td>
      </template>
    </q-table>
    <AdminEditUserRolesDialog v-model="dialogOpen" :user="editing" :role-names="roleNames" :assignable-roles="assignableRoles" @saved="onSaved" />
  </div>
</template>
