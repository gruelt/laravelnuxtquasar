import { Dark, setCssVar } from 'quasar'
import type { Locale, ThemeMode, User } from '~/types/api'

const MODE_KEY = 'theme_mode'
const ACCENT_KEY = 'theme_accent'
const LOCALE_KEY = 'locale'

export function useTheme() {
  const { accents } = useAppConfig()
  const auth = useAuthStore()
  const nuxtApp = useNuxtApp()

  const mode = useState<ThemeMode>('theme_mode', () => 'system')
  const accent = useState<string>('theme_accent', () => 'indigo')

  function apply(): void {
    Dark.set(mode.value === 'system' ? 'auto' : mode.value === 'dark')
    setCssVar('primary', accents[accent.value] ?? accents.indigo!)
  }

  async function persist(body: Partial<{ theme_mode: ThemeMode; theme_accent: string; locale: Locale }>): Promise<void> {
    if (auth.isAuthenticated) {
      await nuxtApp.$api('/user/preferences', { method: 'PUT', body })
    }
  }

  async function setMode(value: ThemeMode): Promise<void> {
    mode.value = value
    localStorage.setItem(MODE_KEY, value)
    apply()
    await persist({ theme_mode: value })
  }

  async function setAccent(value: string): Promise<void> {
    accent.value = value
    localStorage.setItem(ACCENT_KEY, value)
    apply()
    await persist({ theme_accent: value })
  }

  async function setLocale(value: Locale): Promise<void> {
    await (nuxtApp.$i18n as { setLocale: (l: string) => Promise<void> }).setLocale(value)
    localStorage.setItem(LOCALE_KEY, value)
    await persist({ locale: value })
  }

  function loadGuestPreferences(): void {
    const storedMode = localStorage.getItem(MODE_KEY) as ThemeMode | null
    const storedAccent = localStorage.getItem(ACCENT_KEY)
    if (storedMode) {
      mode.value = storedMode
    }
    if (storedAccent && accents[storedAccent]) {
      accent.value = storedAccent
    }
    apply()
    const storedLocale = localStorage.getItem(LOCALE_KEY)
    if (storedLocale === 'en' || storedLocale === 'fr') {
      void (nuxtApp.$i18n as { setLocale: (l: string) => Promise<void> }).setLocale(storedLocale)
    }
  }

  function applyFromUser(user: User): void {
    mode.value = user.theme_mode
    accent.value = user.theme_accent
    localStorage.setItem(MODE_KEY, user.theme_mode)
    localStorage.setItem(ACCENT_KEY, user.theme_accent)
    localStorage.setItem(LOCALE_KEY, user.locale)
    apply()
    void (nuxtApp.$i18n as { setLocale: (l: string) => Promise<void> }).setLocale(user.locale)
  }

  return { mode, accent, setMode, setAccent, setLocale, loadGuestPreferences, applyFromUser }
}
