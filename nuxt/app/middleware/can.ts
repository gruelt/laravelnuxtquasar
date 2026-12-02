import type { User } from '~/types/api'

export default defineNuxtRouteMiddleware((to) => {
  const auth = useAuthStore()
  const flag = to.meta.can as keyof User['can'] | undefined
  if (flag && !auth.can(flag)) {
    throw createError({ statusCode: 403, statusMessage: 'Forbidden' })
  }
})
