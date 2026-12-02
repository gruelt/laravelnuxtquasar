export default defineNuxtRouteMiddleware((to) => {
  const auth = useAuthStore()
  if (!auth.user) {
    return navigateTo({ path: '/login', query: { redirect: to.fullPath } })
  }
})
