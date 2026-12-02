# Nuxt + Quasar SPA / Laravel Sanctum token starter kit — Design

Date: 2026-12-02
Status: draft, awaiting approval

## 1. Intent

A **reusable starter kit** to clone for every future app. Cloning it must give, on day one:
working account flows (register, login, 2FA, password reset, email verification…), a finished
Quasar layout with the common account menu (profile, password, security, theme), and a basic
role system with an admin area — so each new app starts directly on business features.

Because it is a template, code must be generic, easy to rebrand, and have obvious extension
points (menu, roles, settings, translations).

## 2. Goals / non-goals / anti-goals

**Goals**
- Laravel API (this repo root) + Nuxt SPA (`/nuxt`), auth via **Sanctum personal access tokens** (Bearer).
- All Fortify features exposed as JSON API: registration, login, logout, forgot/reset password,
  email verification, profile update, password update, two-factor (TOTP + recovery codes, with confirmation).
- Open registration; roles `user < manager < admin`; admin/manager can promote users.
- Optional 2FA, with an admin setting forcing 2FA for selected roles.
- Account screens: profile (+ avatar), password, security (2FA), sessions/devices, delete account.
- Theme: light / dark / system + accent colour presets, persisted on the user.
- i18n fr / en from the start.
- Dev environment: Laravel Sail with MariaDB, Mailpit and a Node container for Nuxt.
- Pest feature tests for every API endpoint.

**Non-goals (v1)**
- SSR, Nuxt server/BFF layer, cookie-based SPA auth.
- Social login, passkeys/WebAuthn, teams/organisations/multi-tenancy, billing.
- Frontend unit/E2E tests (can be added later).
- Production deployment config.

**Anti-goals** (failure even if it "works")
- The app can lock itself out (no admin left, or admin forced into a 2FA loop with no way out).
- Tokens or secrets appear in URLs or logs.
- Menu entries / permissions hard-coded in several places, so a cloned app must hunt to extend them.
- App-specific business code leaking into the kit.

## 3. Constraints

- Laravel 13, PHP 8.5, Pest 5 (existing skeleton, nothing auth-related installed yet).
- New dependencies (approved in conversation): `laravel/sanctum`, `laravel/fortify`, `laravel/sail`
  (dev), `bacon/bacon-qr-code` comes with Fortify. Frontend: `nuxt` (v4), `quasar` + `@quasar/extras`
  + `nuxt-quasar-ui`, `@pinia/nuxt` + `pinia`, `@nuxtjs/i18n`.
- Follow the project conventions (`laravel-conventions` skill): `Api/ApiXController`, `XPolicy`,
  `XResource`, role checks written as queries on `role_user` inside each policy, no `$user->hasRole()`.
  **Exception decided by the user:** this kit has API controllers only (`Api/ApiXController`) — no
  web controllers, since Nuxt renders every screen. The README states it.
- Forced 2FA is per role, chosen by an admin (any subset of roles, possibly none) — decided by the user.
- Follow CLAUDE.md: artisan `make:` commands, Pint, Pest feature tests.

## 4. Approaches considered

| Approach | Trade-off | Decision |
|---|---|---|
| **Nuxt pure SPA (`ssr:false`), token in browser storage, hand-written auth composable** | Simplest, exactly "token mode", easy to clone. Token readable by JS (XSS risk, mitigated by escaping/CSP). | **Chosen by the user.** |
| Nuxt SSR + Nuxt server proxy holding the token in an httpOnly cookie | Safer vs XSS, SSR. Twice the auth plumbing, every call proxied; SSR useless behind login. | Rejected. |
| Off-the-shelf module (`nuxt-auth-sanctum`) | Less code. Token mode does not model the two-step 2FA login nor forced 2FA. | Rejected. |
| Fortify's own routes as-is | They rely on the session guard and return redirects/empty bodies; no token issued. | Rejected: Fortify used headless (actions, rules, 2FA engine) behind our own token controllers. |

## 5. Backend design (Laravel, repo root)

### 5.1 Environment (Sail)
- `php artisan sail:install --with=mariadb,mailpit`, then add a `nuxt` service to `compose.yaml`
  (`node:22` image, mounts `./nuxt`, runs `npm run dev -- --host 0.0.0.0`, port 3000).
- `.env` / `.env.example`: `APP_URL=http://localhost`, `FRONTEND_URL=http://localhost:3000`,
  `DB_CONNECTION=mariadb`, `DB_HOST=mariadb`, `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`.
  Mailpit UI on `http://localhost:8025`.
- Tests keep running on SQLite in-memory (phpunit.xml) — fast, no container needed.
- `config/cors.php`: `paths => ['api/*']`, `allowed_origins => [env('FRONTEND_URL')]`, no credentials.

### 5.2 Packages setup
- `php artisan install:api` (Sanctum + `routes/api.php` + `personal_access_tokens`). `User` uses `HasApiTokens`.
- Fortify installed, `views => false`, `Fortify::ignoreRoutes()` — only our API routes exist.
  Features: registration, resetPasswords, emailVerification, updateProfileInformation,
  updatePasswords, twoFactorAuthentication(confirm: true). `User` uses `TwoFactorAuthenticatable`.
- Fortify actions in `app/Actions/Fortify` (CreateNewUser, ResetUserPassword, UpdateUserPassword,
  UpdateUserProfileInformation) are reused by our controllers — single source of validation rules.
- Reset-password and verify-email mails point to the **frontend** via
  `ResetPassword::createUrlUsing()` / `VerifyEmail::createUrlUsing()` (see 5.4).

### 5.3 Data model
- `users` + columns: `avatar_path` (nullable), `theme_mode` (`light|dark|system`, default `system`),
  `theme_accent` (string, default preset name), `locale` (default `en`), plus Fortify 2FA columns
  (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`).
- `roles`: `id, name (unique slug), description, active, level (int), timestamps`
  (convention fields + `level` for ordering). Seeded: `user`(10), `manager`(50), `admin`(100).
- `role_user`: `id, user_id, role_id, timestamps`, unique (user_id, role_id). **No scope column in the kit**;
  a comment in the migration shows where an app adds nullable scope columns (`organisation_id`…),
  per the conventions skill.
- `settings`: `id, key (unique), value (json), timestamps`. Seed `two_factor_required_roles = []`.
- Models: `Role`, `RoleUser` (pivot model, needed by the policy query pattern), `Setting` (+ static
  `get/set` helpers, cached), factories + seeders. `DatabaseSeeder` seeds roles + settings, and a
  demo admin only in `local`.
- Registration assigns role `user`.
- Command `php artisan app:make-admin {email}` grants `admin` to an existing user.

### 5.4 API endpoints (`routes/api.php`, all JSON)

Guest (throttled):
- `POST /api/auth/register` {name, email, password, password_confirmation, device_name} → `{token, user}`; sends verification mail.
- `POST /api/auth/login` {email, password, device_name} →
  - no 2FA: `{token, user}`
  - 2FA confirmed: `{two_factor: true, challenge_token}` — random 64-char string cached 5 min → user id, single-use.
- `POST /api/auth/two-factor-challenge` {challenge_token, code | recovery_code} → `{token, user}`; recovery code consumed/replaced (Fortify behaviour). Max 5 attempts per challenge.
- `POST /api/auth/forgot-password` {email} → always 200 generic message (no user enumeration).
- `POST /api/auth/reset-password` {token, email, password, password_confirmation}. Mail link = `FRONTEND_URL/reset-password/{token}?email=…`.

Authenticated (`auth:sanctum`):
- `POST /api/auth/logout` (current token), `POST /api/auth/logout-others`.
- `GET /api/user` → `UserResource` (see 5.6).
- `POST /api/auth/email/verification-notification` (resend, throttled).
- `POST /api/auth/email/verify` {id, hash, expires, signature} — validates the signed API URL server-side.
  Mail link = `FRONTEND_URL/verify-email?id=&hash=&expires=&signature=`; the SPA posts them with the Bearer token.

Authenticated + `verified` + `two-factor.enforced`:
- `PUT /api/user/profile` {name, email} (email change → unverified + new mail).
- `PUT /api/user/password` {current_password, password, password_confirmation}.
- `POST /api/user/avatar` (image ≤ 2 MB, public disk), `DELETE /api/user/avatar`.
- `PUT /api/user/preferences` {theme_mode, theme_accent, locale}.
- `DELETE /api/user` {password} — blocked if user is the last admin.
- `GET /api/user/tokens` (id, name, last_used_at, created_at, is_current), `DELETE /api/user/tokens/{id}`.
- 2FA (`two-factor.enforced` exempt so a forced user can set it up):
  - `POST /api/user/two-factor` {password} → `{secret, qr_svg}` (pending, not active until confirmed)
  - `POST /api/user/two-factor/confirm` {code} → `{recovery_codes}`
  - `POST /api/user/two-factor/recovery-codes` {password} → regenerate, returns codes
  - `POST /api/user/two-factor/recovery-codes/show` {password} → current codes (see 5.5)
  - `DELETE /api/user/two-factor` {password} — refused if the user's role is in the forced list.

Admin (policies):
- `GET /api/admin/users?search=&role=&page=` → paginated `UserResource` (`ApiUserController@index`).
- `PUT /api/admin/users/{user}/roles` {roles: [names]} (`ApiUserController@updateRoles`).
- `GET /api/admin/roles` (`ApiRoleController@index`).
- `GET /api/admin/settings`, `PUT /api/admin/settings` (`ApiSettingController`).

Uniform errors: 422 Laravel validation format; 401 unauthenticated; 403 with a machine code in
`{message, code}` for `email_not_verified`, `two_factor_required`, `forbidden`.

### 5.5 Password confirmation
Fortify's `password.confirm` relies on the session, unusable with tokens. **Decision:** sensitive
endpoints (enable/disable 2FA, view/regenerate recovery codes, delete account) take `password`
in the request body and validate it with the `current_password:sanctum` rule. Viewing recovery codes
is therefore `POST /api/user/two-factor/recovery-codes/show` {password}.

### 5.6 Authorization
- Policies: `UserPolicy`, `RolePolicy`, `SettingPolicy`. Each has a `before()` that grants everything
  if a `role_user` row links the user to `admin` (query written in the policy, per conventions).
- `UserPolicy`:
  - `viewAny`: manager.
  - `updateRoles($actor, $target, $newRoles)` (non-admins; admins pass via `before()`): the actor must
    be a manager, the target's highest role level must be strictly below the actor's highest level, and
    every role added or removed (diff between the target's current roles and `$newRoles`) must have a
    `level` ≤ the actor's highest level. With the seeded roles a manager (50) can grant/remove `user`
    and `manager` on plain users, but cannot edit peer managers, admins or themselves, nor grant `admin`.
    Only active roles are assignable (422 otherwise).
  - Admin users list exposes `meta.assignable_roles` and per-row `can_edit_roles` so the SPA mirrors
    this rule without hard-coded role names.
  - Last-admin guard: removing `admin` from (or deleting) the last admin is refused (422), even by an admin.
- `RolePolicy::viewAny`, `SettingPolicy::*`: admin only (via `before`).
- `UserResource` includes `roles: [names]` and `can: {access_admin, manage_users, manage_settings, view_roles}`
  computed from the policies — the SPA only reads these flags; the API is the authority.
- Middleware `EnsureTwoFactorIsEnabledWhenRequired` (alias `two-factor.enforced`): if any of the user's
  roles is in `two_factor_required_roles` and `two_factor_confirmed_at` is null → 403 `two_factor_required`.
- `verified` middleware returns JSON 403 `email_not_verified`.

### 5.7 UserResource
`id, name, email, email_verified, avatar_url, theme_mode, theme_accent, locale, roles,
two_factor_enabled, two_factor_required, can{…}, created_at`.

### 5.8 Tests (Pest feature)
One file per area: Registration, Login (incl. throttling), TwoFactorChallenge, PasswordReset (mail
link URL), EmailVerification, Profile, Password, Avatar, Preferences, DeleteAccount (last admin),
Tokens, TwoFactorManagement, ForcedTwoFactor, AdminUsers (manager/admin promotion matrix,
last-admin guard), AdminSettings, MakeAdminCommand.

## 6. Frontend design (`/nuxt`)

### 6.1 Stack & config
- Nuxt 4, `ssr: false`, `nuxt-quasar-ui` (plugins: Notify, Dialog, Dark, Loading, LocalStorage),
  Pinia, `@nuxtjs/i18n` (fr, en; lazy JSON files), `@quasar/extras` Material Icons.
- `runtimeConfig.public.apiBase` from `NUXT_PUBLIC_API_BASE` (default `http://localhost/api`).
- App name/brand in one file `app/app.config.ts` (name, logo, accent presets) — the rebrand point.

### 6.2 Auth plumbing
- `stores/auth.ts` (Pinia): `token`, `user`, `fetchUser()`, `login()`, `completeTwoFactor()`,
  `register()`, `logout()`. Token persisted in `localStorage` (key `auth_token`).
- `plugins/api.ts`: `$api = $fetch.create({ baseURL, headers: Accept json, Bearer token })`;
  `onResponseError`: 401 → clear token, go `/login?redirect=`; 403 `two_factor_required` →
  `/account/security?forced=1`; 403 `email_not_verified` → `/verify-email`.
- `composables/useForm.ts`: wraps a submit, exposes `loading`, `errors` (422 → per-field messages for
  Quasar `:error`/`:error-message`), `notify` on success.
- On app start: if token present → `fetchUser()` before first navigation.
- Route middleware: `auth`, `guest`, `verified`, `two-factor-enforced`, `can` (reads `meta.can` vs `user.can`).

### 6.3 Layouts & pages
- `layouts/auth.vue`: centered card, logo, language + theme toggle.
- `layouts/default.vue`: `QLayout` with header (menu toggle, app name, dark-mode toggle, accent picker,
  avatar dropdown: Profile · Password · Security · Logout) and drawer built from the menu config.
- Menu defined once in `app/config/menu.ts`: sections → items `{label (i18n key), icon, to, can?}`.
  Sections: Dashboard; Account (Profile, Password, Security, Sessions); Administration (Users,
  Roles, Settings) — items hidden when `can` flag is false.
- Pages:
  - auth layout: `login`, `register`, `forgot-password`, `reset-password/[token]`,
    `two-factor-challenge` (code or recovery code toggle), `verify-email` (notice + resend + handles link params).
  - default layout: `index` (dashboard placeholder), `account/profile` (name, email, avatar, danger
    zone delete account), `account/password`, `account/security` (enable → QR + confirm code → show
    recovery codes; regenerate; disable; forced-mode banner), `account/sessions` (token list, revoke,
    logout others), `admin/users` (QTable server-side pagination, search, role filter, edit roles dialog),
    `admin/roles` (read-only list), `admin/settings` (2FA required roles multi-select).
  - `error.vue` for 404/403.

### 6.4 Theme
- Mode: Quasar `Dark.set(true|false|'auto')`. Accent: `setCssVar('primary', preset.color)`.
- Guests: stored in `localStorage`. Logged-in: loaded from `user`, saved via `PUT /api/user/preferences`.
- Locale follows the same pattern; the API also sets `App::setLocale` from `Accept-Language` so
  validation messages come back translated (needs `lang/fr` published).

## 7. Calls made by Claude (not discussed, correct if wrong)
- Challenge token stored in cache, 5 min, single use.
- Password-in-body instead of timed password confirmation.
- No scope column on `role_user` in the kit.
- Role management is level-based (see 5.6): roles at or below the actor's level, on targets strictly below it; managers never touch admins, peers or themselves.
- Last-admin guard on demotion and deletion.
- Avatar on the `public` disk (`storage:link`).
- Tests on SQLite in-memory; MariaDB for dev only.
- A short `README` section (setup with Sail, how to add a menu entry / role / setting) and `nuxt/README.md`.

## 8. Left to the builder
- Exact file names of Nuxt components, i18n key naming, accent preset colours.
- Rate-limit numbers (sensible defaults: login 5/min per email+IP).
- Dashboard placeholder content.
