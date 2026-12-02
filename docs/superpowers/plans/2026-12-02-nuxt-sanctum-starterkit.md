# Nuxt + Quasar SPA / Sanctum Token Starter Kit Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn this bare Laravel 13 skeleton into a reusable starter kit: a JSON API authenticated with Sanctum personal access tokens (all Fortify flows, roles, forced 2FA, admin API) plus a Nuxt 4 + Quasar SPA in `/nuxt`, all running under Sail with MariaDB and Mailpit.

**Architecture:** Fortify runs headless (`views => false`, `Fortify::ignoreRoutes()`); its actions and 2FA provider are reused by our own `Api/...` controllers that issue Sanctum tokens. Login with 2FA is two-step via a cached single-use challenge token. The Nuxt SPA (`ssr: false`) stores the Bearer token in `localStorage`, reads `user.can` flags for menus, and the API enforces everything through policies and middleware.

**Tech Stack:** Laravel 13 / PHP 8.5, laravel/sanctum, laravel/fortify, laravel/sail (MariaDB, Mailpit), Pest 5; Nuxt 4, Quasar 2 via `nuxt-quasar-ui`, Pinia, `@nuxtjs/i18n`.

**Spec:** `docs/superpowers/specs/2026-12-02-nuxt-sanctum-starterkit-design.md`

## Global Constraints

- Work on branch `feature/nuxt-starterkit` (repo is on `main`; never commit to `main`).
- Conventions (`laravel-conventions` skill): API controllers named `Api/ApiXController` (auth controllers live in `app/Http/Controllers/Api/Auth/` and keep the `Api` prefix); **no web controllers** in this kit; `XPolicy`; `XResource`; role checks are explicit queries on `role_user` (via `RoleUser`) inside each policy — never `$user->hasRole()`.
- PHP: curly braces always, constructor promotion, explicit return types, PHPDoc array shapes, `#[Fillable]`/`#[Hidden]` attributes as in `app/Models/User.php`.
- Use `php artisan make:* --no-interaction` for every new PHP class; run `vendor/bin/pint --dirty --format agent` before each commit.
- Tests: Pest feature tests, SQLite in-memory (`phpunit.xml` unchanged), `RefreshDatabase` enabled in `tests/Pest.php`. Run the narrowest file: `php artisan test --compact tests/Feature/<File>.php`.
- Roles seeded exactly: `user` (level 10), `manager` (50), `admin` (100).
- Setting key: `two_factor_required_roles` (JSON array of role names, default `[]`).
- 403 API error body: `{"message": string, "code": "email_not_verified" | "two_factor_required" | "forbidden"}`.
- Challenge token: 64 random chars, cache TTL 5 minutes, single use, max 5 failed codes.
- Frontend URLs: reset mail → `{FRONTEND_URL}/reset-password/{token}?email={email}`; verify mail → `{FRONTEND_URL}/verify-email?id=&hash=&expires=&signature=`.
- Ports: Laravel `http://localhost`, Nuxt `http://localhost:3000`, Mailpit UI `http://localhost:8025`.
- Frontend deps only: `nuxt@^4`, `quasar`, `@quasar/extras`, `nuxt-quasar-ui`, `pinia`, `@pinia/nuxt`, `@nuxtjs/i18n`. No auth module.
- Token `localStorage` key: `auth_token`. Theme keys for guests: `theme_mode`, `theme_accent`, `locale`.

## Review Focus

1. **Email case** — registering `John@Example.com` then logging in as `john@example.com` must work: emails are lower-cased on register, profile update and login. Test added in Task 5.
2. **Challenge token replay** — reusing a challenge token after a successful 2FA login must fail (422). Test added in Task 6.
3. **Pending (unconfirmed) 2FA** — a user who started enabling 2FA but never confirmed must log in without a challenge. Test added in Task 6.
4. **Forced-2FA user stuck** — a user whose role requires 2FA must still reach `GET /api/user`, logout, email verification and the 2FA setup endpoints, otherwise they cannot comply. Test added in Task 11.
5. **Stale token on SPA start** — a revoked/expired token in `localStorage` must lead to a clean `/login` (token cleared, no redirect loop). Manual check added in Task 15.

---

## File Structure

**Backend (repo root)**
- `compose.yaml` — Sail: `laravel.test`, `mariadb`, `mailpit`, `nuxt`.
- `config/fortify.php`, `config/sanctum.php`, `config/cors.php`, `routes/api.php`.
- `app/Providers/FortifyServiceProvider.php` — ignoreRoutes, reset/verify URL builders, rate limiters.
- `app/Actions/Fortify/*` — published Fortify actions (emails lower-cased).
- `app/Actions/Auth/IssueAuthToken.php`, `app/Actions/Auth/TwoFactorLoginChallenge.php`.
- `app/Support/TwoFactorRequirement.php` — "does this user have to have 2FA?".
- `app/Http/Controllers/Api/Auth/` — `ApiRegisterController`, `ApiLoginController`, `ApiTwoFactorChallengeController`, `ApiPasswordResetController`, `ApiEmailVerificationController`, `ApiLogoutController`.
- `app/Http/Controllers/Api/` — `ApiProfileController`, `ApiPasswordController`, `ApiAvatarController`, `ApiPreferencesController`, `ApiAccountController`, `ApiTokenController`, `ApiTwoFactorController`, `ApiUserController`, `ApiRoleController`, `ApiSettingController`.
- `app/Http/Middleware/` — `EnsureEmailIsVerifiedForApi`, `EnsureTwoFactorIsEnabledWhenRequired`, `SetLocaleFromHeader`.
- `app/Models/` — `User` (modified), `Role`, `RoleUser`, `Setting`.
- `app/Policies/` — `UserPolicy`, `RolePolicy`, `SettingPolicy`.
- `app/Http/Resources/` — `UserResource`, `RoleResource`, `TokenResource`.
- `app/Console/Commands/MakeAdminCommand.php`.
- `database/migrations/*`, `database/factories/{Role,Setting}Factory.php`, `database/seeders/{RoleSeeder,SettingSeeder,DatabaseSeeder}.php`.
- `lang/fr/*` (published), `lang/fr.json`.

**Frontend (`/nuxt`)**
- `nuxt.config.ts`, `app/app.config.ts` (brand + accent presets), `app/config/menu.ts`.
- `app/plugins/api.ts`, `app/stores/auth.ts`, `app/composables/{useForm,useTheme}.ts`.
- `app/middleware/{auth,guest,verified,two-factor-enforced,can}.ts`.
- `app/layouts/{auth,default}.vue`, `app/components/{AppDrawerMenu,UserMenu,ThemeToggle,LocaleSwitch}.vue`.
- `app/pages/...` (see Tasks 15–17), `app/error.vue`, `i18n/locales/{en,fr}.json`.

---

## Backend

### Task 1: Branch, Sail, Sanctum, Fortify, CORS baseline

**Files:**
- Create: `compose.yaml`, `config/fortify.php`, `config/sanctum.php`, `config/cors.php`, `routes/api.php`, `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/*`
- Modify: `.env`, `.env.example`, `bootstrap/app.php`, `bootstrap/providers.php`, `tests/Pest.php`, `app/Models/User.php`
- Test: `tests/Feature/ApiBaselineTest.php`

**Interfaces:**
- Produces: `routes/api.php` loaded under `/api`; `User` uses `HasApiTokens`, `TwoFactorAuthenticatable`, implements `MustVerifyEmail`; `config('app.frontend_url')` from `FRONTEND_URL`.

- [ ] **Step 1:** `git checkout -b feature/nuxt-starterkit`
- [ ] **Step 2:** `composer require laravel/sanctum laravel/fortify` and `composer require --dev laravel/sail`; `php artisan install:api --no-interaction`; `php artisan fortify:install --no-interaction`; `php artisan sail:install --with=mariadb,mailpit --no-interaction`.
- [ ] **Step 3:** Configure: `config/fortify.php` `views => false`, features registration, resetPasswords, emailVerification, updateProfileInformation, updatePasswords, `twoFactorAuthentication(['confirm' => true, 'confirmPassword' => false])`; `Fortify::ignoreRoutes()` in `FortifyServiceProvider::register()`; `config/app.php` adds `'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000')`; `config/cors.php` `paths ['api/*']`, `allowed_origins [env('FRONTEND_URL')]`, `supports_credentials false`. `.env`/`.env.example` are **already updated** (MariaDB `mariadb`/`sail`/`password`, Mailpit `mailpit:1025`, `APP_URL=http://localhost`, `FRONTEND_URL=http://localhost:3000`); if `sail:install` rewrites them, restore those values. Enable `->use(RefreshDatabase::class)` in `tests/Pest.php`.
- [ ] **Step 4: Write the failing test** `tests/Feature/ApiBaselineTest.php`

```php
it('rejects unauthenticated api user requests with json 401', function () {
    $this->getJson('/api/user')->assertUnauthorized();
});

it('does not register fortify web routes', function () {
    expect(Route::has('login'))->toBeFalse()
        ->and(Route::has('two-factor.login'))->toBeFalse();
});

it('allows the frontend origin through cors', function () {
    $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->getJson('/api/user')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});
```

- [ ] **Step 5:** Run `php artisan test --compact tests/Feature/ApiBaselineTest.php` — expected PASS (if `/api/user` from `install:api` returns 401 already, test 1 passes immediately; that's fine). Delete Fortify's `Route::has` dependencies only if the test fails because routes are still registered.
- [ ] **Step 6:** `./vendor/bin/sail up -d && ./vendor/bin/sail artisan migrate` — expected: migrations run on MariaDB; `http://localhost:8025` shows Mailpit.
- [ ] **Step 7:** Pint, commit `chore: add sail (mariadb, mailpit), sanctum and headless fortify`.

### Task 2: Roles, settings and user columns

**Files:**
- Create: migrations `add_profile_columns_to_users_table`, `create_roles_table`, `create_role_user_table`, `create_settings_table`; `app/Models/{Role,RoleUser,Setting}.php`; `database/factories/{Role,Setting}Factory.php`; `database/seeders/{RoleSeeder,SettingSeeder}.php`
- Modify: `app/Models/User.php`, `database/seeders/DatabaseSeeder.php`, `database/factories/UserFactory.php`
- Test: `tests/Feature/RolesAndSettingsTest.php`

**Interfaces:**
- Produces:
  - `Role` (`name`, `description`, `active`, `level`); `Role::Admin = 'admin'`, `Role::Manager = 'manager'`, `Role::User = 'user'` (string class constants).
  - `RoleUser extends Pivot` (table `role_user`, `$incrementing = true`), relation `role(): BelongsTo`.
  - `User::roles(): BelongsToMany` using `RoleUser`; users columns `avatar_path`, `theme_mode` (default `system`), `theme_accent` (default `indigo`), `locale` (default `en`).
  - `Setting::getValue(string $key, mixed $default = null): mixed`, `Setting::setValue(string $key, mixed $value): void` (cached forever under `settings.{key}`, cache forgotten on set); `Setting::TwoFactorRequiredRoles = 'two_factor_required_roles'`.
  - `UserFactory` states `admin()`, `manager()` (attach role after creating; create the role via `firstOrCreate` with seeded level so tests don't need the seeder), `withTwoFactor()` (sets encrypted secret, recovery codes, `two_factor_confirmed_at`).
  - `RoleSeeder`, `SettingSeeder` called by `DatabaseSeeder`; demo admin `admin@example.com` / `password` only when `app()->isLocal()`.

- [ ] **Step 1: Write the failing test**

```php
it('seeds the three roles with their levels', function () {
    $this->seed(RoleSeeder::class);
    expect(Role::pluck('level', 'name')->all())->toBe(['user' => 10, 'manager' => 50, 'admin' => 100]);
});

it('stores and reads settings as json', function () {
    Setting::setValue(Setting::TwoFactorRequiredRoles, ['admin']);
    expect(Setting::getValue(Setting::TwoFactorRequiredRoles))->toBe(['admin'])
        ->and(Setting::getValue('missing', 'fallback'))->toBe('fallback');
});

it('gives factory admins the admin role', function () {
    expect(User::factory()->admin()->create()->roles->pluck('name')->all())->toBe(['admin']);
});

it('marks factory two factor users as confirmed', function () {
    expect(User::factory()->withTwoFactor()->create()->two_factor_confirmed_at)->not->toBeNull();
});
```

- [ ] **Step 2:** Run — expected FAIL (classes missing).
- [ ] **Step 3:** Create migrations/models/factories/seeders as specified. `role_user` migration: `id`, `user_id` & `role_id` foreign cascade, timestamps, unique pair, plus a PHPDoc comment showing where an app adds nullable scope columns (e.g. `organisation_id`).
- [ ] **Step 4:** Run — expected PASS.
- [ ] **Step 5:** Pint, commit `feat: add roles, role_user pivot and settings`.

### Task 3: Policies

**Files:**
- Create: `app/Policies/{UserPolicy,RolePolicy,SettingPolicy}.php`
- Test: `tests/Feature/PoliciesTest.php`

**Interfaces:**
- Consumes: `Role`, `RoleUser`, `User::roles()` (Task 2).
- Produces:
  - Each policy: `before(User $user, string $ability): ?bool` → `true` when a `RoleUser` row links `$user` to role `admin`, else `null`.
  - `UserPolicy::viewAny(User $user): bool` (manager), `UserPolicy::updateRoles(User $actor, User $target, array $roleNames): bool`.
  - `RolePolicy::viewAny(User $user): bool` → false (admin via `before`); `SettingPolicy::view/update(User $user): bool` → false (admin via `before`).
- Rule for `updateRoles` when `before()` returned null (actor is not admin): actor must hold `manager` (RoleUser query); target must not hold `admin`; `$roleNames` must not contain `admin`. Nothing else — a manager may add/remove `manager` and `user` freely.

- [ ] **Step 1: Write the failing test**

```php
it('lets admins do anything', function () {
    $admin = User::factory()->admin()->create();
    expect($admin->can('viewAny', Role::class))->toBeTrue()
        ->and($admin->can('update', Setting::class))->toBeTrue();
});

it('lets managers list users but not roles or settings', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('viewAny', User::class))->toBeTrue()
        ->and($manager->can('viewAny', Role::class))->toBeFalse()
        ->and($manager->can('update', Setting::class))->toBeFalse();
});

it('denies plain users the admin area', function () {
    expect(User::factory()->create()->can('viewAny', User::class))->toBeFalse();
});

it('lets a manager promote a user to manager and demote a manager', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('updateRoles', [User::factory()->create(), ['user', 'manager']]))->toBeTrue()
        ->and($manager->can('updateRoles', [User::factory()->manager()->create(), ['user']]))->toBeTrue();
});

it('never lets a manager grant admin or touch an admin', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('updateRoles', [User::factory()->create(), ['admin']]))->toBeFalse()
        ->and($manager->can('updateRoles', [User::factory()->admin()->create(), ['user']]))->toBeFalse();
});
```

- [ ] **Step 2:** Run — FAIL. **Step 3:** implement (Laravel auto-discovers policies by name). **Step 4:** Run — PASS.
- [ ] **Step 5:** Pint, commit `feat: add user, role and setting policies`.

### Task 4: UserResource, `GET /api/user`, locale & JSON middlewares

**Files:**
- Create: `app/Http/Resources/UserResource.php`, `app/Support/TwoFactorRequirement.php`, `app/Http/Middleware/{EnsureEmailIsVerifiedForApi,EnsureTwoFactorIsEnabledWhenRequired,SetLocaleFromHeader}.php`, `lang/fr.json` + `php artisan lang:publish` then add `lang/fr/*.php` (validation, auth, passwords, pagination in French)
- Modify: `routes/api.php`, `bootstrap/app.php`
- Test: `tests/Feature/CurrentUserTest.php`

**Interfaces:**
- Consumes: policies (Task 3), `Setting` (Task 2).
- Produces:
  - `TwoFactorRequirement::appliesTo(User $user): bool` — user holds a role listed in `Setting::TwoFactorRequiredRoles`.
  - `UserResource` keys exactly: `id, name, email, email_verified, avatar_url, theme_mode, theme_accent, locale, roles, two_factor_enabled, two_factor_required, can{access_admin, manage_users, manage_settings, view_roles}, created_at`. `two_factor_enabled` = `two_factor_confirmed_at !== null`. `access_admin` = `manage_users || manage_settings`.
  - Middleware aliases: `verified` → `EnsureEmailIsVerifiedForApi` (403 `email_not_verified`), `two-factor.enforced` → `EnsureTwoFactorIsEnabledWhenRequired` (403 `two_factor_required`). `SetLocaleFromHeader` appended to the `api` group: picks `fr`/`en` from `Accept-Language`, default `en`.
  - Route group skeleton in `routes/api.php`: `auth:sanctum` group, nested `verified` + `two-factor.enforced` group (later tasks add routes inside).

- [ ] **Step 1: Write the failing test**

```php
it('returns the current user resource', function () {
    $user = User::factory()->manager()->create();
    Sanctum::actingAs($user);
    $this->getJson('/api/user')->assertOk()
        ->assertJsonPath('data.roles', ['manager'])
        ->assertJsonPath('data.can.manage_users', true)
        ->assertJsonPath('data.can.manage_settings', false)
        ->assertJsonPath('data.two_factor_required', false);
});

it('flags two factor as required when the role is forced', function () {
    Setting::setValue(Setting::TwoFactorRequiredRoles, ['manager']);
    Sanctum::actingAs(User::factory()->manager()->create());
    $this->getJson('/api/user')->assertJsonPath('data.two_factor_required', true);
});

it('translates validation messages from accept-language', function () {
    $this->withHeaders(['Accept-Language' => 'fr'])->postJson('/api/auth/forgot-password', [])
        ->assertJsonValidationErrors('email')
        ->assertJsonPath('errors.email.0', fn ($m) => str_contains($m, 'obligatoire'));
})->skip(fn () => ! Route::has('password.email'), 'route added in Task 7');
```

- [ ] **Step 2:** Run — FAIL. **Step 3:** implement. **Step 4:** Run — PASS (3rd test skipped until Task 7, then re-run there).
- [ ] **Step 5:** Pint, commit `feat: expose current user resource and api middlewares`.

### Task 5: Register, login, logout

**Files:**
- Create: `app/Actions/Auth/IssueAuthToken.php`, `app/Http/Controllers/Api/Auth/{ApiRegisterController,ApiLoginController,ApiLogoutController}.php`, `app/Http/Requests/Auth/LoginRequest.php`
- Modify: `app/Actions/Fortify/CreateNewUser.php` (lower-case email, attach `user` role), `app/Providers/FortifyServiceProvider.php` (rate limiter `login`: 5/min keyed by lower-cased email + IP), `routes/api.php`
- Test: `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/Auth/LoginTest.php`

**Interfaces:**
- Consumes: `UserResource` (Task 4), `TwoFactorLoginChallenge` (Task 6 — in this task, login returns the token directly; Task 6 adds the branch).
- Produces:
  - `IssueAuthToken::handle(User $user, string $deviceName): JsonResponse` → `{token, user: UserResource}` (201 on register, 200 on login).
  - Routes: `POST /api/auth/register` (name `api.register`), `POST /api/auth/login` (`api.login`, `throttle:login`), `POST /api/auth/logout`, `POST /api/auth/logout-others`.
  - Validation: `device_name` required string max 255.

- [ ] **Step 1: Write the failing tests**

```php
// RegistrationTest
it('registers a user, returns a token and sends verification', function () {
    Notification::fake();
    $this->postJson('/api/auth/register', [
        'name' => 'John', 'email' => 'John@Example.com',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'device_name' => 'test',
    ])->assertCreated()->assertJsonStructure(['token', 'user' => ['id']])
      ->assertJsonPath('user.email', 'john@example.com')->assertJsonPath('user.roles', ['user']);
    Notification::assertSentTo(User::first(), VerifyEmail::class);
});

// LoginTest
it('logs in with a case-insensitive email', function () {
    User::factory()->create(['email' => 'john@example.com']);
    $this->postJson('/api/auth/login', ['email' => 'JOHN@example.com', 'password' => 'password', 'device_name' => 'test'])
        ->assertOk()->assertJsonStructure(['token', 'user']);
});

it('rejects bad credentials with a validation error on email', function () {
    User::factory()->create(['email' => 'john@example.com']);
    $this->postJson('/api/auth/login', ['email' => 'john@example.com', 'password' => 'wrong', 'device_name' => 't'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('throttles after five failed attempts', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 't']);
    }
    $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 't'])
        ->assertTooManyRequests();
});

it('revokes only the current token on logout and others on logout-others', function () {
    $user = User::factory()->create();
    $current = $user->createToken('a')->plainTextToken;
    $user->createToken('b');
    $this->withToken($current)->postJson('/api/auth/logout-others')->assertNoContent();
    expect($user->tokens()->count())->toBe(1);
    $this->withToken($current)->postJson('/api/auth/logout')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});
```

- [ ] **Step 2:** Run both files — FAIL. **Step 3:** implement. **Step 4:** Run — PASS.
- [ ] **Step 5:** Pint, commit `feat: token based register, login and logout`.

### Task 6: Two-factor login challenge

**Files:**
- Create: `app/Actions/Auth/TwoFactorLoginChallenge.php`, `app/Http/Controllers/Api/Auth/ApiTwoFactorChallengeController.php`
- Modify: `app/Http/Controllers/Api/Auth/ApiLoginController.php`, `routes/api.php`
- Test: `tests/Feature/Auth/TwoFactorChallengeTest.php`

**Interfaces:**
- Produces:
  - `TwoFactorLoginChallenge::create(User $user, string $deviceName): string` (cache `2fa-challenge:{token}` → `['user_id', 'device_name', 'attempts']`, TTL 5 min),
    `::resolve(string $challengeToken): ?array{user: User, device_name: string}`, `::recordFailure(string $challengeToken): void` (forgets after 5th failure), `::consume(string $challengeToken): void`.
  - Login returns `{two_factor: true, challenge_token}` only when `two_factor_confirmed_at` is not null.
  - `POST /api/auth/two-factor-challenge` {challenge_token, code?|recovery_code?} → `IssueAuthToken` response. Code checked with Fortify `TwoFactorAuthenticationProvider::verify(decrypt(secret), code)`; recovery code via `$user->recoveryCodes()` + `$user->replaceRecoveryCode()`. Invalid/expired → 422 on `code`.

- [ ] **Step 1: Write the failing test**

```php
it('asks for a challenge when two factor is confirmed', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 't'])
        ->assertOk()->assertJsonPath('two_factor', true)->assertJsonMissingPath('token');
});

it('does not ask for a challenge when two factor is pending confirmation', function () {
    $user = User::factory()->create(['two_factor_secret' => encrypt('SECRET'), 'two_factor_confirmed_at' => null]);
    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 't'])
        ->assertJsonStructure(['token']);
});

it('issues a token for a valid totp code and refuses replay', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');
    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
    $this->postJson('/api/auth/two-factor-challenge', compact('code') + ['challenge_token' => $challenge])
        ->assertOk()->assertJsonStructure(['token']);
    $this->postJson('/api/auth/two-factor-challenge', compact('code') + ['challenge_token' => $challenge])
        ->assertUnprocessable();
});

it('accepts a recovery code once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $recovery = $user->recoveryCodes()[0];
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');
    $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => $challenge, 'recovery_code' => $recovery])->assertOk();
    expect($user->fresh()->recoveryCodes())->not->toContain($recovery);
});

it('invalidates the challenge after five wrong codes', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => $challenge, 'code' => '000000']);
    }
    expect(app(TwoFactorLoginChallenge::class)->resolve($challenge))->toBeNull();
});
```

- [ ] **Step 2:** FAIL. **Step 3:** implement. **Step 4:** PASS. **Step 5:** Pint, commit `feat: two-step login with 2fa challenge token`.

### Task 7: Forgot / reset password

**Files:**
- Create: `app/Http/Controllers/Api/Auth/ApiPasswordResetController.php` (methods `sendLink`, `reset`)
- Modify: `app/Providers/FortifyServiceProvider.php` (`ResetPassword::createUrlUsing`), `routes/api.php`
- Test: `tests/Feature/Auth/PasswordResetTest.php`

**Interfaces:**
- Produces: `POST /api/auth/forgot-password` (name `password.email`, throttle 6/min) → 200 `{message}` always; `POST /api/auth/reset-password` (name `password.update.api`) reusing `ResetUserPassword` action; on success also deletes all the user's tokens.

- [ ] **Step 1: Write the failing test**

```php
it('mails a reset link pointing to the frontend', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
    Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
        $url = $n->toMail($user)->actionUrl;
        return str_starts_with($url, 'http://localhost:3000/reset-password/') && str_contains($url, 'email=');
    });
});

it('answers the same for unknown emails', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
});

it('resets the password and revokes tokens', function () {
    $user = User::factory()->create();
    $user->createToken('old');
    $token = Password::createToken($user);
    $this->postJson('/api/auth/reset-password', [
        'token' => $token, 'email' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!',
    ])->assertOk();
    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});
```

- [ ] **Step 2–4:** FAIL → implement → PASS. Also re-run `tests/Feature/CurrentUserTest.php` (French translation test now active) — PASS.
- [ ] **Step 5:** Pint, commit `feat: api password reset with frontend links`.

### Task 8: Email verification

**Files:**
- Create: `app/Http/Controllers/Api/Auth/ApiEmailVerificationController.php` (`verify`, `resend`)
- Modify: `app/Providers/FortifyServiceProvider.php` (`VerifyEmail::createUrlUsing`), `routes/api.php`
- Test: `tests/Feature/Auth/EmailVerificationTest.php`

**Interfaces:**
- Produces: `VerifyEmail::createUrlUsing` builds a temporary signed route `api.verification.verify` (60 min) for `{id, hash}`, extracts `id, hash, expires, signature` and returns `{FRONTEND_URL}/verify-email?` + those params. `POST /api/auth/email/verify` {id, hash, expires, signature} (auth:sanctum) rebuilds the signed URL and validates with `URL::hasCorrectSignature` + expiry, checks `id` matches the token user and `hash` = `sha1(email)`; 403 `forbidden` otherwise. `POST /api/auth/email/verification-notification` (throttle 6/min) → 202.

- [ ] **Step 1: Write the failing test**

```php
it('sends a verification link pointing to the frontend', function () {
    $user = User::factory()->unverified()->create();
    $url = (new VerifyEmail)->toMail($user)->actionUrl;
    expect($url)->toStartWith('http://localhost:3000/verify-email?')->toContain('signature=');
});

it('verifies the email from the link parameters', function () {
    $user = User::factory()->unverified()->create();
    parse_str(parse_url((new VerifyEmail)->toMail($user)->actionUrl, PHP_URL_QUERY), $params);
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', $params)->assertOk();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('rejects a tampered signature', function () {
    $user = User::factory()->unverified()->create();
    parse_str(parse_url((new VerifyEmail)->toMail($user)->actionUrl, PHP_URL_QUERY), $params);
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', ['signature' => 'bad'] + $params)->assertForbidden();
});

it('blocks unverified users from verified routes with a code', function () {
    Sanctum::actingAs(User::factory()->unverified()->create());
    $this->putJson('/api/user/preferences', ['theme_mode' => 'dark'])
        ->assertForbidden()->assertJsonPath('code', 'email_not_verified');
})->skip(fn () => ! Route::has('api.preferences.update'), 'route added in Task 9');
```

- [ ] **Step 2–4:** FAIL → implement → PASS. **Step 5:** Pint, commit `feat: api email verification with frontend links`.

### Task 9: Profile, password, avatar, preferences, account deletion

**Files:**
- Create: `app/Http/Controllers/Api/{ApiProfileController,ApiPasswordController,ApiAvatarController,ApiPreferencesController,ApiAccountController}.php`
- Modify: `app/Actions/Fortify/UpdateUserProfileInformation.php` (lower-case email), `routes/api.php` (inside `verified` + `two-factor.enforced` group)
- Test: `tests/Feature/Account/{ProfileTest,PasswordTest,AvatarTest,PreferencesTest,DeleteAccountTest}.php`

**Interfaces:**
- Produces routes (all return `UserResource` except delete → 204):
  `PUT /api/user/profile` (Fortify `UpdateUserProfileInformation`; email change → unverified + mail),
  `PUT /api/user/password` (Fortify `UpdateUserPassword`, `current_password` required; deletes other tokens),
  `POST /api/user/avatar` (`avatar` image max 2048 KB → `public` disk `avatars/`; old file deleted), `DELETE /api/user/avatar`,
  `PUT /api/user/preferences` (name `api.preferences.update`; `theme_mode` in light|dark|system, `theme_accent` string max 30, `locale` in en|fr — all `sometimes`),
  `DELETE /api/user` (`password` validated `current_password:sanctum`; 422 on `password` with message "last admin" when the user is the only admin).
- `UserResource.avatar_url` = `Storage::disk('public')->url($avatar_path)` or null.

- [ ] **Step 1: Write the failing tests** (one `it` per bullet, assertions as listed):
  - profile: update name → 200, `data.name`; change email to `New@Example.com` → stored lower-case, `email_verified_at` null, `VerifyEmail` sent.
  - password: wrong `current_password` → 422 `current_password`; correct → 200 and other tokens deleted, current kept.
  - avatar (`Storage::fake('public')`): upload `UploadedFile::fake()->image('a.png')` → file exists, `data.avatar_url` not null; upload a 3000 KB file → 422; delete → file missing, `avatar_url` null.
  - preferences: `{theme_mode: 'dark', locale: 'fr'}` → persisted; `theme_mode: 'pink'` → 422.
  - delete account: wrong password → 422; correct → 204 and user missing; sole admin → 422 `password`; one of two admins → 204.
- [ ] **Step 2–4:** FAIL → implement → PASS. Re-run `EmailVerificationTest` (skipped test now active) — PASS.
- [ ] **Step 5:** `php artisan storage:link` in Sail; Pint; commit `feat: account profile, password, avatar, preferences and deletion`.

### Task 10: Tokens (sessions/devices)

**Files:**
- Create: `app/Http/Controllers/Api/ApiTokenController.php`, `app/Http/Resources/TokenResource.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/Account/TokensTest.php`

**Interfaces:**
- Produces: `GET /api/user/tokens` → `TokenResource` collection `{id, name, last_used_at, created_at, is_current}` ordered by `last_used_at` desc; `DELETE /api/user/tokens/{tokenId}` → 204, 404 if not the user's token, 422 if it is the current one (use logout instead).

- [ ] **Step 1: Write the failing test**

```php
it('lists the user tokens and flags the current one', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop')->plainTextToken;
    $user->createToken('phone');
    $this->withToken($current)->getJson('/api/user/tokens')->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['name' => 'laptop', 'is_current' => true]);
});

it('revokes another device but not someone else token', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop')->plainTextToken;
    $phone = $user->createToken('phone')->accessToken;
    $foreign = User::factory()->create()->createToken('x')->accessToken;
    $this->withToken($current)->deleteJson("/api/user/tokens/{$phone->id}")->assertNoContent();
    $this->withToken($current)->deleteJson("/api/user/tokens/{$foreign->id}")->assertNotFound();
});
```

- [ ] **Step 2–4:** FAIL → implement → PASS. **Step 5:** Pint, commit `feat: list and revoke api tokens`.

### Task 11: Two-factor management and forced 2FA

**Files:**
- Create: `app/Http/Controllers/Api/ApiTwoFactorController.php`
- Modify: `routes/api.php` (2FA routes inside `auth:sanctum` + `verified`, **outside** `two-factor.enforced`)
- Test: `tests/Feature/Account/TwoFactorManagementTest.php`, `tests/Feature/ForcedTwoFactorTest.php`

**Interfaces:**
- Consumes: Fortify `EnableTwoFactorAuthentication`, `ConfirmTwoFactorAuthentication`, `GenerateNewRecoveryCodes`, `DisableTwoFactorAuthentication`; `TwoFactorRequirement` (Task 4).
- Produces:
  `POST /api/user/two-factor` {password} → `{secret, qr_svg}`;
  `POST /api/user/two-factor/confirm` {code} → `{recovery_codes}` (422 on `code` when invalid);
  `POST /api/user/two-factor/recovery-codes/show` {password} → `{recovery_codes}`;
  `POST /api/user/two-factor/recovery-codes` {password} → new `{recovery_codes}`;
  `DELETE /api/user/two-factor` {password} → 204; 403 `two_factor_required` when `TwoFactorRequirement::appliesTo($user)`.
  All `password` fields: `required|current_password:sanctum`.

- [ ] **Step 1: Write the failing tests**
  - management: enable with wrong password → 422; enable → `qr_svg` starts with `<svg`, `two_factor_confirmed_at` still null; confirm with valid OTP → recovery codes (8 items), `two_factor_confirmed_at` set; confirm with `000000` → 422; show codes requires password; regenerate changes codes; disable → secret null.
  - forced:

```php
beforeEach(fn () => Setting::setValue(Setting::TwoFactorRequiredRoles, ['manager']));

it('blocks forced users without 2fa from protected routes', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    $this->getJson('/api/user/tokens')->assertForbidden()->assertJsonPath('code', 'two_factor_required');
});

it('still lets forced users reach what they need to comply', function () {
    $user = User::factory()->manager()->create();
    Sanctum::actingAs($user);
    $this->getJson('/api/user')->assertOk();
    $this->postJson('/api/user/two-factor', ['password' => 'password'])->assertOk();
    $this->postJson('/api/auth/logout')->assertNoContent();
});

it('lets unforced roles through', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/user/tokens')->assertOk();
});

it('refuses to disable 2fa for a forced role', function () {
    Sanctum::actingAs(User::factory()->manager()->withTwoFactor()->create());
    $this->deleteJson('/api/user/two-factor', ['password' => 'password'])->assertForbidden();
});
```

- [ ] **Step 2–4:** FAIL → implement → PASS. **Step 5:** Pint, commit `feat: manage 2fa and enforce it per role`.

### Task 12: Admin API and make-admin command

**Files:**
- Create: `app/Http/Controllers/Api/{ApiUserController,ApiRoleController,ApiSettingController}.php`, `app/Http/Resources/RoleResource.php`, `app/Http/Requests/Admin/{UpdateUserRolesRequest,UpdateSettingsRequest}.php`, `app/Console/Commands/MakeAdminCommand.php`
- Modify: `routes/api.php` (prefix `admin`, inside `verified` + `two-factor.enforced`)
- Test: `tests/Feature/Admin/{AdminUsersTest,AdminRolesTest,AdminSettingsTest}.php`, `tests/Feature/MakeAdminCommandTest.php`

**Interfaces:**
- Consumes: `UserPolicy::updateRoles` (Task 3), `UserResource`.
- Produces:
  `GET /api/admin/users?search=&role=&page=&per_page=` → paginated `UserResource` (search on name/email; `per_page` ≤ 100, default 15), `authorize('viewAny', User::class)`;
  `PUT /api/admin/users/{user}/roles` {roles: string[] existing names, min 1} → `UserResource`; `authorize('updateRoles', [$user, $roles])`; last-admin guard → 422 `roles`;
  `GET /api/admin/roles` → `RoleResource` `{id, name, description, active, level, users_count}`;
  `GET /api/admin/settings` → `{two_factor_required_roles: string[]}`; `PUT` same shape (each item must exist in `roles.name`).
  Command `app:make-admin {email}` → attaches `admin`, exit 0; unknown email → error, exit 1.

- [ ] **Step 1: Write the failing tests** — one `it` per row:
  - users: manager lists & searches (`?search=john` returns only John); plain user → 403; manager promotes user → `['user','manager']`; manager grants admin → 403; admin grants admin → 200; admin removes own admin when sole admin → 422; unknown role name → 422.
  - roles: admin → 200 with 3 rows and `users_count`; manager → 403.
  - settings: admin reads `[]`, updates to `['admin','manager']` and reads it back; unknown role → 422; manager → 403.
  - command: `artisan('app:make-admin', ['email' => $u->email])->assertSuccessful()` and user has `admin`; unknown → `assertFailed()`.
- [ ] **Step 2–4:** FAIL → implement → PASS.
- [ ] **Step 5:** Run the whole backend suite `php artisan test --compact` — all PASS. Pint, commit `feat: admin users, roles, settings api and make-admin command`.

---

## Frontend (`/nuxt`)

Frontend verification (no JS test suite, per spec non-goals): each task ends with `npx nuxi typecheck` (no errors) and `npm run build` (succeeds), then the manual checks listed, run against `sail up`.

### Task 13: Nuxt scaffold, Sail service, API plugin, auth store

**Files:**
- Create: `nuxt/` (via `npx nuxi@latest init nuxt --template minimal --packageManager npm --gitInit false`), `nuxt/nuxt.config.ts`, `nuxt/app/app.config.ts`, `nuxt/app/plugins/api.ts`, `nuxt/app/stores/auth.ts`, `nuxt/app/composables/useForm.ts`, `nuxt/app/composables/useTheme.ts`, `nuxt/i18n/locales/{en,fr}.json`, `nuxt/.env.example`
- Modify: `compose.yaml` (add `nuxt` service), `.gitignore` (nuxt build dirs are covered by `nuxt/.gitignore`)

**Interfaces:**
- Produces:
  - `nuxt.config.ts`: `ssr: false`; modules `nuxt-quasar-ui`, `@pinia/nuxt`, `@nuxtjs/i18n`; quasar plugins `Notify, Dialog, Dark, Loading, LocalStorage`, extras `material-icons`; i18n locales `en`, `fr`, `strategy: 'no_prefix'`, `defaultLocale: 'en'`; `runtimeConfig.public.apiBase` (`NUXT_PUBLIC_API_BASE`, default `http://localhost/api`).
  - `app.config.ts`: `{ brand: { name: 'Starter Kit', logo: '/logo.svg' }, accents: { indigo: '#3f51b5', teal: '#009688', orange: '#ef6c00', rose: '#e91e63', slate: '#546e7a' } }`.
  - `$api` (provided by plugin): `$fetch` instance with `Accept: application/json`, `Accept-Language` = current locale, `Authorization: Bearer <token>` when present. `onResponseError`: 401 → `auth.clear()` + `navigateTo('/login?redirect=…')` (skip when already on a guest page); 403 `two_factor_required` → `/account/security?forced=1`; 403 `email_not_verified` → `/verify-email`.
  - `useAuthStore()`: state `token: string|null`, `user: User|null`, `ready: boolean`; actions `init()`, `fetchUser()`, `login(email, password): Promise<'ok'|'two_factor'>` (keeps `challengeToken`), `completeTwoFactor({code?, recovery_code?})`, `register(payload)`, `logout()`, `setToken()`, `clear()`; getters `isAuthenticated`, `can(flag: keyof User['can'])`. `device_name` = `navigator.userAgent` trimmed to 255.
  - `useForm<T>(submit: (data: T) => Promise<unknown>)` → `{ data, loading, errors: Record<string, string>, fieldProps(name) /* {error, errorMessage} */, run() }`; maps 422 `errors` to first message per field; non-422 errors → `Notify` negative.
  - `useTheme()` → `{ mode, accent, setMode(m), setAccent(a), applyFromUser(user) }`; applies `Dark.set(mode === 'system' ? 'auto' : mode === 'dark')` and `setCssVar('primary', accents[accent])`; persists to `localStorage` and, if authenticated, `PUT /user/preferences`.
  - Sail `nuxt` service: `image: node:22`, `working_dir: /app`, `volumes: ['./nuxt:/app']`, `command: sh -c "npm install && npm run dev -- --host 0.0.0.0"`, `ports: ['${NUXT_PORT:-3000}:3000']`, `environment: NUXT_PUBLIC_API_BASE=http://localhost/api`, network `sail`.

- [ ] **Step 1:** Scaffold, install deps listed in Global Constraints.
- [ ] **Step 2:** Write config, plugin, store, composables as specified; a placeholder `app/pages/index.vue`.
- [ ] **Step 3:** `cd nuxt && npx nuxi typecheck && npm run build` — expected: no errors.
- [ ] **Step 4:** `./vendor/bin/sail up -d` — `http://localhost:3000` loads with Quasar styles; devtools network shows no CORS error calling `/api/user` (401 expected).
- [ ] **Step 5:** Commit `feat(nuxt): scaffold nuxt spa with quasar, pinia, i18n and api client`.

### Task 14: Route middleware and auth layout pages

**Files:**
- Create: `nuxt/app/middleware/{auth,guest,verified,two-factor-enforced,can}.ts`, `nuxt/app/layouts/auth.vue`, `nuxt/app/components/{ThemeToggle,LocaleSwitch}.vue`, `nuxt/app/pages/{login,register,forgot-password,two-factor-challenge,verify-email}.vue`, `nuxt/app/pages/reset-password/[token].vue`, `nuxt/app/plugins/auth-init.ts`

**Interfaces:**
- Consumes: `useAuthStore`, `useForm`, `useTheme` (Task 13).
- Produces: page meta conventions used by later tasks — `definePageMeta({ layout: 'auth', middleware: 'guest' })`; protected pages `middleware: ['auth', 'verified', 'two-factor-enforced']`; admin pages add `'can'` with `meta.can: 'manage_users' | 'manage_settings' | 'view_roles'`.
  - `auth-init.ts` awaits `auth.init()` (fetch user if token) before the first navigation.
  - `verified` → `/verify-email` when `!user.email_verified`; `two-factor-enforced` → `/account/security?forced=1` when `user.two_factor_required && !user.two_factor_enabled`; `can` → `abortNavigation` 403 page.
  - `two-factor-challenge` page: only reachable with a pending `challengeToken`; toggle code ↔ recovery code.
  - `verify-email` page: if query has `signature` → POST verify then `navigateTo('/')`; else shows notice + resend button + logout.

- [ ] **Step 1:** Implement middleware, layout and pages (all strings via `$t`, keys in both locale files).
- [ ] **Step 2:** typecheck + build — no errors.
- [ ] **Step 3: Manual (Sail up, Mailpit open):** register → verify-email notice → mail in Mailpit → link opens SPA and verifies → `/`. Logout, forgot password → mail → reset page → login with new password. Wrong password shows field error under email. Switch to `fr` on login page → labels and API validation errors in French.
- [ ] **Step 4:** Commit `feat(nuxt): auth pages and route middleware`.

### Task 15: Main layout, menu, theme, account pages

**Files:**
- Create: `nuxt/app/config/menu.ts`, `nuxt/app/layouts/default.vue`, `nuxt/app/components/{AppDrawerMenu,UserMenu}.vue`, `nuxt/app/pages/index.vue`, `nuxt/app/pages/account/{profile,password,security,sessions}.vue`, `nuxt/app/error.vue`

**Interfaces:**
- Produces: `menu.ts` exports `menu: MenuSection[]` with `MenuSection = { label: string /* i18n key */, items: { label: string; icon: string; to: string; can?: keyof User['can'] }[] }` — sections `menu.main` (Dashboard), `menu.account` (Profile, Password, Security, Sessions), `menu.admin` (Users `manage_users`, Roles `view_roles`, Settings `manage_settings`). Sections with no visible items are hidden.
  - `UserMenu`: avatar/initials; Profile · Password · Security · Logout. Header: drawer toggle, brand name, `ThemeToggle` (light/dark/system + accent swatches), `LocaleSwitch`.
  - `security.vue`: states disabled → (password dialog) QR `v-html` of `qr_svg` + secret + code input → recovery codes list (copy/download .txt) → enabled: show codes (password), regenerate (password), disable (password; hidden when `two_factor_required`). Banner when `?forced=1`.
  - `sessions.vue`: `QList` of tokens, "this device" badge, revoke (Dialog confirm), "log out other devices".
  - `profile.vue`: name/email form, avatar `QFile` upload/remove, danger zone delete (password dialog) → `auth.clear()` → `/login`.

- [ ] **Step 1:** Implement.
- [ ] **Step 2:** typecheck + build.
- [ ] **Step 3: Manual:** dark/system/light + accent persist after logout/login and on a second browser; enable 2FA with an authenticator app, logout, login asks the code, recovery code works once; sessions page shows two browsers, revoking one makes that browser land on `/login` on next action (**Review Focus 5:** reload the revoked browser → clean `/login`, `auth_token` removed, no loop); delete account works; plain user sees no Administration section.
- [ ] **Step 4:** Commit `feat(nuxt): main layout, theme and account pages`.

### Task 16: Admin pages

**Files:**
- Create: `nuxt/app/pages/admin/{users,roles,settings}.vue`, `nuxt/app/components/admin/EditUserRolesDialog.vue`

**Interfaces:**
- Consumes: admin API (Task 12), `can` middleware (Task 14).
- Produces: `users.vue` — `QTable` server-side (`@request` → `GET /admin/users` with `page`, `per_page`, `search`, `role`), role badges, edit roles dialog (`QOptionGroup` checkboxes of roles from `GET /admin/roles`; options at or above the manager's own level disabled when the actor is not admin; 403/422 shown via Notify). `roles.vue` — read-only table. `settings.vue` — multi-select of roles for `two_factor_required_roles`, save.

- [ ] **Step 1:** Implement. **Step 2:** typecheck + build.
- [ ] **Step 3: Manual:** `sail artisan app:make-admin you@example.com`; admin forces 2FA for `manager`; promote a user to manager; that user's next action redirects to `/account/security?forced=1` and every other page is blocked until 2FA is confirmed. Manager cannot see Roles/Settings and cannot tick `admin`.
- [ ] **Step 4:** Commit `feat(nuxt): admin users, roles and settings pages`.

### Task 17: Docs and final verification

**Files:**
- Modify: `README.md` (setup with Sail, URLs, `app:make-admin`, "API-only: no web controllers", how to add a menu entry / role / setting / scope column)
- Create: `nuxt/README.md` (structure, `app.config.ts` rebrand, menu, middleware, i18n)

- [ ] **Step 1:** Write both READMEs.
- [ ] **Step 2:** From a clean state: `sail down -v && sail up -d && sail artisan migrate:fresh --seed` → login as `admin@example.com` / `password` at `http://localhost:3000` works.
- [ ] **Step 3:** `php artisan test --compact` — all PASS; `cd nuxt && npx nuxi typecheck && npm run build` — OK; `vendor/bin/pint --dirty --format agent` — clean.
- [ ] **Step 4:** Commit `docs: starter kit setup and extension guide`.
