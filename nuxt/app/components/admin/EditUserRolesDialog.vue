<script setup lang="ts">
import { Notify } from 'quasar'
import type { AdminUser } from '~/types/api'

const props = defineProps<{
  modelValue: boolean
  user: AdminUser | null
  roleNames: string[]
  assignableRoles: string[]
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: [user: AdminUser]
}>()

const { $api } = useNuxtApp()
const { t } = useI18n()

const selected = ref<string[]>([])

const readOnly = computed(() => props.user?.can_edit_roles !== true)

const optionNames = computed(() => [...new Set([...props.roleNames, ...props.assignableRoles, ...(props.user?.roles ?? [])])])

const hasLockedRoles = computed(() => optionNames.value.some((name) => !props.assignableRoles.includes(name)))

const options = computed(() =>
  optionNames.value.map((name) => ({
    label: name,
    value: name,
    disable: readOnly.value || !props.assignableRoles.includes(name),
  })),
)

const { loading, errors, run } = useForm(
  async () => {
    if (!props.user) {
      return
    }
    try {
      const response = await $api<{ data: AdminUser }>(`/admin/users/${props.user.id}/roles`, {
        method: 'PUT',
        body: { roles: selected.value },
      })
      Notify.create({ type: 'positive', message: t('admin.editRoles.saved') })
      emit('saved', response.data)
      emit('update:modelValue', false)
    } catch (e) {
      const err = e as { status?: number; statusCode?: number }
      if ((err.status ?? err.statusCode) === 403) {
        Notify.create({ type: 'negative', message: t('admin.editRoles.forbidden') })
        emit('update:modelValue', false)
        return
      }
      throw e
    }
  },
  {},
)

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      selected.value = [...(props.user?.roles ?? [])]
      errors.value = {}
    }
  },
)

</script>

<template>
  <q-dialog :model-value="modelValue" @update:model-value="emit('update:modelValue', $event)">
    <q-card style="min-width: 320px; max-width: 460px">
      <q-form @submit.prevent="run">
        <q-card-section>
          <div class="text-h6">{{ $t('admin.editRoles.title', { name: user?.name ?? '' }) }}</div>
          <div v-if="readOnly" class="text-caption text-grey q-mt-sm">{{ $t('admin.editRoles.readOnly') }}</div>
          <div v-else-if="hasLockedRoles" class="text-caption text-grey q-mt-sm">{{ $t('admin.editRoles.levelLimited') }}</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <q-option-group v-model="selected" type="checkbox" :options="options" />
          <div v-if="errors.roles" class="text-negative text-caption q-mt-sm">{{ errors.roles }}</div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn v-close-popup flat :label="$t('common.cancel')" />
          <q-btn type="submit" color="primary" :label="$t('common.save')" :loading="loading" :disable="readOnly" />
        </q-card-actions>
      </q-form>
    </q-card>
  </q-dialog>
</template>
