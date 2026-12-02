export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()
  if (auth.user && auth.user.two_factor_required && !auth.user.two_factor_enabled) {
    return navigateTo('/account/security?forced=1')
  }
})
