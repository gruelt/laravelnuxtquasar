export type ThemeMode = 'light' | 'dark' | 'system'
export type Locale = 'en' | 'fr'

export interface User {
  id: number
  name: string
  email: string
  email_verified: boolean
  avatar_url: string | null
  theme_mode: ThemeMode
  theme_accent: string
  locale: Locale
  roles: string[]
  two_factor_enabled: boolean
  two_factor_required: boolean
  can: {
    access_admin: boolean
    manage_users: boolean
    manage_settings: boolean
    view_roles: boolean
  }
  impersonator: { id: number; name: string } | null
  created_at: string
}

export interface AdminUser extends User {
  can_edit_roles: boolean
  can_impersonate: boolean
}

export interface TokenInfo {
  id: number
  name: string
  last_used_at: string | null
  created_at: string
  is_current: boolean
}

export interface Role {
  id: number
  name: string
  description: string | null
  active: boolean
  level: number
  users_count: number
}

export interface Paginated<T> {
  data: T[]
  links: Record<string, string | null>
  meta: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    [key: string]: unknown
  }
}

export type AdminUsersPage = Paginated<AdminUser> & {
  meta: Paginated<AdminUser>['meta'] & { assignable_roles: string[] }
}
