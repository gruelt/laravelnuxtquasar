<script setup lang="ts">
const props = defineProps<{
  modelValue: boolean
  title: string
  message?: string
  confirmLabel: string
  color?: string
  action: (password: string) => Promise<unknown>
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  done: [result: unknown]
}>()

let result: unknown = null

const { data, loading, errors, run } = useForm(
  async (form: { password: string }) => {
    result = await props.action(form.password)
  },
  { password: '' },
)

const errorMessage = computed(() => Object.values(errors.value)[0])

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      data.password = ''
      errors.value = {}
    }
  },
)

async function submit(): Promise<void> {
  if (await run()) {
    emit('update:modelValue', false)
    emit('done', result)
  }
}
</script>

<template>
  <q-dialog :model-value="modelValue" @update:model-value="emit('update:modelValue', $event)">
    <q-card style="min-width: 320px; max-width: 420px">
      <q-form @submit.prevent="submit">
        <q-card-section>
          <div class="text-h6">{{ title }}</div>
          <p v-if="message" class="q-mt-sm q-mb-none">{{ message }}</p>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <q-input
            v-model="data.password"
            type="password"
            autofocus
            outlined
            autocomplete="current-password"
            :label="$t('auth.fields.password')"
            :error="errorMessage !== undefined"
            :error-message="errorMessage"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn v-close-popup flat :label="$t('common.cancel')" />
          <q-btn type="submit" :color="color ?? 'primary'" :label="confirmLabel" :loading="loading" />
        </q-card-actions>
      </q-form>
    </q-card>
  </q-dialog>
</template>
