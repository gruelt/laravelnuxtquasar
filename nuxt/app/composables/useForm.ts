import { Notify } from 'quasar'

interface ValidationBody {
  message?: string
  errors?: Record<string, string[]>
}

export function useForm<T extends Record<string, unknown>>(
  submit: (data: T) => Promise<unknown>,
  initial: Partial<T> = {},
) {
  const data = reactive({ ...initial }) as T
  const loading = ref(false)
  const errors = ref<Record<string, string>>({})

  function fieldProps(name: string): { error: boolean; 'error-message': string | undefined } {
    const message = errors.value[name]
    return { error: message !== undefined, 'error-message': message }
  }

  async function run(): Promise<boolean> {
    loading.value = true
    errors.value = {}
    try {
      await submit(data)
      return true
    } catch (e) {
      const err = e as { status?: number; statusCode?: number; data?: ValidationBody }
      const status = err.status ?? err.statusCode
      if (status === 422 && err.data?.errors) {
        errors.value = Object.fromEntries(
          Object.entries(err.data.errors).map(([field, messages]) => [field, messages[0] ?? '']),
        )
      } else if (status !== 401 && status !== 403) {
        Notify.create({ type: 'negative', message: err.data?.message ?? (e as Error).message })
      }
      return false
    } finally {
      loading.value = false
    }
  }

  return { data, loading, errors, fieldProps, run }
}
