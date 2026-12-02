# Nuxt SPA

Nuxt 4 + Quasar single-page app (`ssr: false`) consuming the Laravel API.

## Structure (`app/`)

- `pages/` routes (`account/`, `admin/`, auth screens)
- `layouts/` `default` (drawer + header) and `auth`
- `components/` shared UI (`AppDrawerMenu`, `UserMenu`, `ThemeToggle`, `LocaleSwitch`, `admin/`)
- `composables/` `useForm`, `useTheme`
- `stores/auth.ts` Pinia auth store
- `plugins/` `api.ts` (`$api`), `auth-init.ts`
- `middleware/` route guards
- `config/menu.ts` sidebar definition
- `app.config.ts` branding and accent colors

Outside `app/`, translations live in `i18n/locales/` (`en.json`, `fr.json`) at the Nuxt root.

## Rebrand

Edit `app/app.config.ts`: `brand.name`, `brand.logo` (file in `public/`), and the `accents` palette.

## Add a menu entry

Add an item to a section in `app/config/menu.ts`:

```ts
{ label: 'menu.reports', icon: 'bar_chart', to: '/reports', can: 'manage_users' }
```

`can` is optional and must be a key of `User['can']` (`access_admin`, `manage_users`, `manage_settings`, `view_roles`), which come from the API `UserResource`. Items whose flag is false are hidden. Add the label key to both locale files.

## Middleware

`auth` (requires login), `guest` (logged-out only), `verified` (email verified), `two-factor-enforced` (forces 2FA setup when the role requires it), `can` (checks the flag in page meta, 403 otherwise). Use them on a page:

```vue
<script setup lang="ts">
definePageMeta({ middleware: ['auth', 'verified', 'two-factor-enforced', 'can'], can: 'manage_users' })
</script>
```

Guest pages use `['guest']`. Menu hiding is cosmetic; the API enforces policies.

## Helpers

- `$api` (`useNuxtApp().$api`): `$fetch` with base URL, Bearer token, `Accept-Language`, and redirect to login on 401.
- `useAuthStore()`: `user`, `token`, `can(flag)`, login/logout.
- `useForm(...)`: submit state and Laravel validation errors; `fieldProps(name)` binds errors to Quasar inputs.
- `useTheme()`: dark/light mode, accent, and locale; persisted to the user's preferences (guests: local storage).

## i18n

Add every key to both `i18n/locales/en.json` and `fr.json`, and use `t('key')` from `useI18n()`. Locales are configured in `nuxt.config.ts` (no URL prefix).

## Environment

`NUXT_PUBLIC_API_BASE` overrides the API URL (default `http://localhost/api`; Sail sets it for the `nuxt` service).

## Scripts

```bash
npm run dev        # dev server on :3000
npm run build      # production build
npm run generate   # static SPA output
npm run preview
npx nuxi typecheck
```
