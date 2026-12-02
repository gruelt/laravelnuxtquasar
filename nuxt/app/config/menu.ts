import type { User } from '~/types/api'

export interface MenuItem {
  label: string
  icon: string
  to: string
  can?: keyof User['can']
}

export interface MenuSection {
  label: string
  items: MenuItem[]
}

export const menu: MenuSection[] = [
  {
    label: 'menu.main',
    items: [{ label: 'menu.dashboard', icon: 'dashboard', to: '/' }],
  },
  {
    label: 'menu.account',
    items: [
      { label: 'menu.profile', icon: 'person', to: '/account/profile' },
      { label: 'menu.password', icon: 'lock', to: '/account/password' },
      { label: 'menu.security', icon: 'security', to: '/account/security' },
      { label: 'menu.sessions', icon: 'devices', to: '/account/sessions' },
    ],
  },
  {
    label: 'menu.admin',
    items: [
      { label: 'menu.users', icon: 'group', to: '/admin/users', can: 'manage_users' },
      { label: 'menu.roles', icon: 'admin_panel_settings', to: '/admin/roles', can: 'view_roles' },
      { label: 'menu.settings', icon: 'settings', to: '/admin/settings', can: 'manage_settings' },
    ],
  },
]
