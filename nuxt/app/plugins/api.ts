import type { FetchContext } from 'ofetch'

const GUEST_PATHS = ['/login', '/register', '/forgot-password', '/two-factor-challenge']

function isGuestPath(path: string): boolean {
  return GUEST_PATHS.includes(path) || path.startsWith('/reset-password')
}

export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig()
  const auth = useAuthStore()
  const router = useRouter()
  const i18n = useNuxtApp().$i18n as { locale: { value: string } }

  const api = $fetch.create({
    baseURL: config.public.apiBase,
    onRequest({ options }: FetchContext) {
      const headers = new Headers(options.headers as HeadersInit | undefined)
      headers.set('Accept', 'application/json')
      headers.set('Accept-Language', i18n.locale.value)
      if (auth.token) {
        headers.set('Authorization', `Bearer ${auth.token}`)
      }
      options.headers = headers
    },
    async onResponseError({ response, options }) {
      if ((options as { skipAuthRedirect?: boolean }).skipAuthRedirect) {
        return
      }
      const current = router.currentRoute.value
      if (response.status === 401) {
        auth.clear()
        if (!isGuestPath(current.path)) {
          await navigateTo({ path: '/login', query: { redirect: current.fullPath } })
        }
        return
      }
      if (response.status === 403) {
        const code = (response._data as { code?: string } | undefined)?.code
        if (code === 'two_factor_required' && current.path !== '/account/security') {
          await navigateTo('/account/security?forced=1')
        } else if (code === 'email_not_verified' && current.path !== '/verify-email') {
          await navigateTo('/verify-email')
        }
      }
    },
  })

  return { provide: { api } }
})
