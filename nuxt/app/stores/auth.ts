import { defineStore } from 'pinia'
import type { User } from '~/types/api'

const TOKEN_KEY = 'auth_token'

interface AuthResponse {
  token: string
  user: User
}

type LoginResponse = AuthResponse | { two_factor: true; challenge_token: string }

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: null as string | null,
    user: null as User | null,
    ready: false,
    challengeToken: null as string | null,
  }),

  getters: {
    isAuthenticated: (state): boolean => state.token !== null && state.user !== null,
    isImpersonating: (state): boolean => state.user?.impersonator != null,
    can: (state) => (flag: keyof User['can']): boolean => state.user?.can?.[flag] === true,
  },

  actions: {
    deviceName(): string {
      return (typeof navigator !== 'undefined' ? navigator.userAgent : 'unknown').slice(0, 255)
    },

    setToken(token: string | null): void {
      this.token = token
      if (token) {
        localStorage.setItem(TOKEN_KEY, token)
      } else {
        localStorage.removeItem(TOKEN_KEY)
      }
    },

    clear(): void {
      this.setToken(null)
      this.user = null
      this.challengeToken = null
    },

    async init(): Promise<void> {
      try {
        const stored = localStorage.getItem(TOKEN_KEY)
        if (stored) {
          this.token = stored
          await this.fetchUser(true)
        }
      } catch (e) {
        const err = e as { status?: number; statusCode?: number }
        if ((err.status ?? err.statusCode) === 401) {
          this.clear()
        }
      } finally {
        this.ready = true
      }
    },

    async fetchUser(silent = false): Promise<void> {
      const { $api } = useNuxtApp()
      const response = await $api<{ data: User }>('/user', {
        skipAuthRedirect: silent,
      } as Record<string, unknown>)
      this.user = response.data
    },

    async login(email: string, password: string): Promise<'ok' | 'two_factor'> {
      const { $api } = useNuxtApp()
      const response = await $api<LoginResponse>('/auth/login', {
        method: 'POST',
        body: { email, password, device_name: this.deviceName() },
      })
      if ('two_factor' in response) {
        this.challengeToken = response.challenge_token
        return 'two_factor'
      }
      this.setToken(response.token)
      this.user = response.user
      return 'ok'
    },

    async completeTwoFactor(payload: { code?: string; recovery_code?: string }): Promise<void> {
      const { $api } = useNuxtApp()
      const response = await $api<AuthResponse>('/auth/two-factor-challenge', {
        method: 'POST',
        body: { challenge_token: this.challengeToken, ...payload },
      })
      this.challengeToken = null
      this.setToken(response.token)
      this.user = response.user
    },

    async register(payload: {
      name: string
      email: string
      password: string
      password_confirmation: string
    }): Promise<void> {
      const { $api } = useNuxtApp()
      const response = await $api<AuthResponse>('/auth/register', {
        method: 'POST',
        body: { ...payload, device_name: this.deviceName() },
      })
      this.setToken(response.token)
      this.user = response.user
    },

    async impersonate(userId: number): Promise<void> {
      const { $api } = useNuxtApp()
      const response = await $api<AuthResponse>(`/admin/users/${userId}/impersonate`, { method: 'POST' })
      this.setToken(response.token)
      this.user = response.user
      useTheme().applyFromUser(response.user)
    },

    async stopImpersonating(): Promise<void> {
      const { $api } = useNuxtApp()
      const response = await $api<AuthResponse>('/auth/impersonate', { method: 'DELETE' })
      this.setToken(response.token)
      this.user = response.user
      useTheme().applyFromUser(response.user)
    },

    async logout(): Promise<void> {
      const { $api } = useNuxtApp()
      try {
        await $api('/auth/logout', { method: 'POST' })
      } catch {
        // Clear locally regardless of the server outcome.
      }
      this.clear()
    },
  },
})
