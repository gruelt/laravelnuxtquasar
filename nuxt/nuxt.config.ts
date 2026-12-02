// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  ssr: false,
  modules: ['nuxt-quasar-ui', '@pinia/nuxt', '@nuxtjs/i18n'],
  quasar: {
    plugins: ['Notify', 'Dialog', 'Dark', 'Loading', 'LocalStorage'],
    extras: {
      font: 'roboto-font',
      fontIcons: ['material-icons'],
    },
  },
  i18n: {
    locales: [
      { code: 'en', language: 'en-US', name: 'English', file: 'en.json' },
      { code: 'fr', language: 'fr-FR', name: 'Français', file: 'fr.json' },
    ],
    langDir: 'locales',
    strategy: 'no_prefix',
    defaultLocale: 'en',
    detectBrowserLanguage: false,
  },
  runtimeConfig: {
    public: {
      // Overridable via NUXT_PUBLIC_API_BASE
      apiBase: 'http://localhost/api',
    },
  },
})
