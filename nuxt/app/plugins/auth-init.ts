/**
 * Runs after plugins/api.ts (Nuxt loads plugins in filename order), so $api is available.
 */
export default defineNuxtPlugin({
  name: 'auth-init',
  async setup() {
    const auth = useAuthStore()
    await auth.init()
    const theme = useTheme()
    theme.loadGuestPreferences()
    if (auth.user) {
      theme.applyFromUser(auth.user)
    }
  },
})
