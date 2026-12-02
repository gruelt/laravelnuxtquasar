# Laravel + Nuxt Starter Kit

A reusable starter kit: a Laravel 13 JSON API (Sanctum tokens, headless Fortify, roles, forced 2FA, admin API) and a Nuxt 4 + Quasar SPA (in `/nuxt`) that renders every screen. Runs locally with Laravel Sail.

**API-only: no web controllers (Nuxt renders every screen).** Everything lives under `app/Http/Controllers/Api` and `routes/api.php`.

## Stack

- Laravel 13, PHP 8.5, Sanctum (Bearer tokens), Fortify (headless), Pest
- MariaDB, Mailpit, Sail (plus a `nuxt` service)
- Nuxt 4 (SPA, `ssr: false`), Quasar, Pinia, `@nuxtjs/i18n` (en/fr)

## Quick start

```bash
cp .env.example .env
composer install   # no local PHP: docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php85-composer:latest composer install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
```

| Service | URL |
| --- | --- |
| API | http://localhost/api |
| SPA (Nuxt) | http://localhost:3000 |
| Mailpit | http://localhost:8025 |

Demo admin (seeded in the `local` environment only): `admin@example.com` / `password`.
Create a real admin: `./vendor/bin/sail artisan app:make-admin you@example.com`.

## Authentication flow

- Clients authenticate with Sanctum personal access tokens sent as `Authorization: Bearer <token>`. `POST /api/auth/login` takes `email`, `password`, `device_name`.
- 2FA login is two steps: if the user has 2FA enabled, login returns a challenge token instead of an access token; send it with a TOTP or recovery code to `POST /api/auth/two-factor-challenge` to get the real token.
- Emails (verification, password reset) link to the frontend (`FRONTEND_URL`); the SPA then calls the API.
- Two-factor can be made mandatory per role (admin setting `two_factor_required_roles`). Users holding such a role are blocked by the `two-factor.enforced` middleware until they enable 2FA; the SPA redirects them to the security page.

Full endpoint list: `php artisan route:list --path=api`.

## Roles

Roles live in the `roles` table with a `level` (seeded: user 10, manager 50, admin 100). Admins may do anything, except remove the last administrator (by demotion or account deletion). Managers can list users and change roles by level: they may only edit users whose highest role level is strictly below their own, and only add or remove active roles whose level is at or below their own highest level. With the seeded roles a manager can promote a user to manager, but cannot edit another manager, an admin or themselves, and cannot grant admin. The admin users list returns `meta.assignable_roles` and a per-row `can_edit_roles` flag so the SPA follows the same rule.

## Extending

- **Add a role**: add a constant on `App\Models\Role` and an entry in `database/seeders/RoleSeeder.php` (`['level' => n, 'description' => ...]`). `level` orders roles by privilege (user 10, manager 50, admin 100); higher means more privileged. Run `php artisan db:seed --class=RoleSeeder`.
- **Add a setting**: add a key constant on `App\Models\Setting`, a default in `SettingSeeder`, read with `Setting::getValue($key, $default)` and write with `Setting::setValue($key, $value)` (cached until written). Expose it through `ApiSettingController` and the SPA page `nuxt/app/pages/admin/settings.vue`.
- **Scoped roles**: add nullable scope columns (for example `team_id`) to the `role_user` table, as noted in the comment in its migration, and filter on them in policies.
- **Add a policy**: follow `app/Policies/RolePolicy.php`: query `RoleUser` directly (not a cached relation), grant admins in `before()`, and implement the specific abilities. Expose results as `can` flags in `UserResource` for the SPA.
- **Add a model**: use `php artisan make:model Thing -mfs`, then an `Api` controller in `app/Http/Controllers/Api`, a policy, and an API Resource, with routes in `routes/api.php`. No web controller or Blade view; add the screen in `nuxt/` (see `nuxt/README.md`).

## Tests

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Tests use SQLite in memory.

## Production notes

- Email-verification links are signed on the path only (relative signature), so verification does not depend on `APP_URL`; still set `APP_URL` to the public API host for other generated URLs.
- `FRONTEND_URL` must be the public SPA origin (used in email links).
- CORS: `config/cors.php` allows `api/*`; set the allowed origins to your SPA origin.
- Set `NUXT_PUBLIC_API_BASE` for the SPA build (for example `https://api.example.com/api`). The demo admin is not seeded outside `local`; use `app:make-admin`.
