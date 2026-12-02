export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()
  if (auth.user && !auth.user.email_verified) {
    return navigateTo('/verify-email')
  }
})
