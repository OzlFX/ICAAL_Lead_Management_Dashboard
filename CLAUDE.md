# CLAUDE.md — ICAAL Lead Management Dashboard

This file is the source of truth for how this project is built. Read it before
changing code, and keep it up to date when a rule or structure changes.

## Stack

| Layer        | Choice                                                          |
|--------------|-----------------------------------------------------------------|
| Backend      | PHP 8.4, Laravel 13                                             |
| Frontend     | Vue 3 (Composition API, `<script setup>`, plain JavaScript), Vue Router 5, Vite 8 |
| ORM          | **Doctrine ORM 3.x** (attribute mapping, native lazy objects). Docs: https://www.doctrine-project.org/projects/doctrine-orm/en/3.8/index.html |
| Migrations   | Doctrine Migrations 3.x (exposed through artisan)               |
| Database     | **SQLite file inside the project**: `database/database.sqlite`. Free, no server, nothing external. **Swappable**: no code or migration is SQLite-specific, so any DBAL-supported database (PostgreSQL, MySQL, …) works by changing `.env` and `config/doctrine.php`. |
| Mail         | App-owned wrapper (`MailerInterface`). Current driver: **local mail catcher** (stores mail in the DB, viewable at `/inbox`; development only). |
| Auth         | Laravel session guard + custom Doctrine user provider; Admin and Client portals |
| Code style   | **PSR-12**, enforced by Laravel Pint (`pint.json`)              |
| Tests        | PHPUnit 12, in-memory SQLite                                    |

Everything must stay free to run locally. Do not add paid or hosted services.

## Non-negotiable rules

### 1. Mappers are the only way to reach the database
- Every table has a Doctrine **entity** in `app/Entities/` and a **mapper** in
  `app/Mappers/` (e.g. `User` → `UsersMapper`).
- A mapper holds **all** reads and writes for its entity: `find`, `findAll`,
  `findBy…`, `insert`, `update`, `delete`, custom queries, and so on.
- `Doctrine\ORM\EntityManagerInterface` may be injected **only** into classes in
  `app/Mappers/`. Nothing else (services, controllers, commands, jobs, views)
  touches the EntityManager, repositories, DBAL, PDO or SQL.
- Each mapper has an interface in `app/Contracts/Mappers/`. Code depends on the
  **interface**, never on the concrete mapper. Bindings live in
  `App\Providers\MapperServiceProvider`.
- Shared mapper logic lives in `App\Mappers\AbstractMapper` (`find`,
  `findOrFail`, `findAll`, `count`, `findOneBy`, `select`, `save`, `remove`,
  `removeAll`). Don't repeat it in concrete mappers.
- **Not allowed:** Eloquent models, `DB::` facade / query builder,
  `Schema::` builder, Laravel migrations, Laravel factories, Laravel's
  password broker / `Password::` facade, the `database` session/cache/queue
  drivers, and the validation rules `unique:` / `exists:`. All of these query
  the DB behind the mappers' back.
  Uniqueness and existence checks go through a mapper, called from a service.

### 2. External libraries sit behind wrappers
Application code depends on an app-owned interface, never directly on a
third-party library that might be swapped later. Mail is the first example:

```
Service ──► MailerInterface ──► App\Mail\Mailer ──► MailTransportInterface ──► Drivers\LocalMailCatcher
            (app code uses)     (shared behaviour:                          (future: Drivers\SymfonyMailerTransport, …)
                                 default sender…)
```

- App code calls `App\Contracts\Mail\MailerInterface::send(MailMessage)` only.
- `MailMessage` / `MailAddress` are library-agnostic, immutable value objects.
- A driver implements `App\Contracts\Mail\MailTransportInterface` and only
  delivers. Behaviour shared by all drivers goes in `App\Mail\Mailer`.
- The active driver is chosen in `config/mailer.php` (`MAILER_DRIVER`).
- Never use `Illuminate\Support\Facades\Mail`, `Mailable`, Symfony Mailer, or a
  provider SDK outside a driver class.
- Email content gets its own class in `app/Mail/Messages/` (see `WelcomeEmail`).

**Adding a real mail library later:**
1. `composer require` the library.
2. Create `app/Mail/Drivers/<Name>Transport.php` implementing `MailTransportInterface`.
3. Register it under a key in `config/mailer.php` → `drivers`.
4. Set `MAILER_DRIVER=<key>` in `.env`. No other code changes.

**The rule applies to everything that might be swapped, not just named
libraries.** The database is the second example: entities and mappers go
through Doctrine, and migrations go through `TableBlueprint` (see "Migration
naming and order"). Nothing outside `EntityManagerFactory` may know which
database engine is in use. Before adding anything tied to one vendor, engine
or library version, put an app-owned interface or wrapper in front of it.

The frontend follows the same rule: every HTTP call goes through
`resources/js/api/httpClient.js`, wrapped per resource (`usersApi.js`,
`mailApi.js`). Components never call `fetch` directly.

### 3. SOLID and DRY
- **S**: one reason to change per class. Controllers handle HTTP only;
  services hold business logic; mappers hold persistence; FormRequests hold
  input validation; Resources shape JSON; Messages build email content.
- **O**: extend through new classes and config (new driver, new mapper), not
  by editing switch statements.
- **L**: any implementation of an interface must be usable wherever the
  interface is expected.
- **I**: small, focused interfaces (`MailerInterface` vs `MailTransportInterface`,
  one mapper interface per entity).
- **D**: depend on interfaces in `app/Contracts/`. Wire them in service providers.
- **DRY**: before writing something, look for an existing base class, trait,
  composable or helper (`AbstractMapper`, `HasIntegerId`, `HasCreatedAt`,
  `HasUpdatedAt`, `FormatsDates`, `useRequest`, `formatDate`, `httpClient`).
  When the same logic appears twice, extract it.

### 4. PSR-12 and PHP conventions
- All PHP follows **PSR-12** (Pint `psr12` preset). Run `composer lint` to fix
  and `composer lint:check` to verify. **Work is not done until
  `composer lint:check` and `composer test` both pass.**
- Every PHP file starts with `declare(strict_types=1);` (enforced by Pint).
- PSR-4 autoloading: `App\` → `app/`, `Database\Migrations\` → `database/migrations/`.
- Type everything: parameters, returns, properties. Use `readonly` and `final`
  by default; drop `final` only when a class is designed for extension.
  **Entities are not `final`** (Doctrine creates lazy objects from them).
- Use PHPDoc for generics and array shapes (`@template`, `list<User>`,
  `array{email: string}`), not to repeat native types.
- Files must be saved as UTF-8 **without BOM** (a BOM breaks `declare(strict_types=1)`).

### 5. Authentication and portals
- **One sign-in for everyone** (`/login`, email + password). Each user has a
  `UserType` (`App\Enums\UserType`: `admin`, `client`). The type decides the
  one portal they may use: `/{type}/home` in the browser, `/api/{type}/...` on
  the server.
- **Session-cookie auth** through Laravel's session guard. Users are loaded by
  `App\Auth\DoctrineUserProvider` → `UsersMapperInterface` (driver `doctrine`
  in `config/auth.php`). The `User` entity stays framework-free. Laravel sees
  the `App\Auth\AuthenticatedUser` adapter, and `->entity()` gives the entity back.
- App code signs users in and out through `App\Services\AuthService`, which
  depends on the `StatefulGuard` contract. Don't call `Auth::` facades in services.
- **Portal enforcement is server-side**: portal API routes are generated per
  `UserType` in `routes/api.php` with middleware `auth` + `user.type:{type}`
  (`EnsureUserType`), which returns 403 with `redirectTo`. The Vue router guard
  (`resources/js/router/index.js`) mirrors this for navigation only. Never rely
  on the frontend check alone.
- **Password reset does NOT use Laravel's password broker** (its token table
  bypasses the mappers). `App\Services\PasswordResetService` handles it. Tokens
  are 32 random bytes, stored only as SHA-256 hashes (`PasswordResetToken` /
  `PasswordResetTokensMapper`), single-use, and expire after
  `auth.passwords.users.expire` minutes (60). They're invalidated when a new
  link is requested. "Forgot password" always returns the same message, so it
  never reveals whether an account exists.
- Login failures always say "These credentials do not match our records."
  Login is throttled to 5 per minute and reset requests to 3 per minute, keyed
  by email + IP (`AuthServiceProvider`).
- Password rules live once in `App\Http\Requests\Concerns\PasswordRules`
  (min 8, letters + numbers). It's used by the reset form and `users:create`.
- No public sign-up: accounts are created with `php artisan users:create`.
- Domain errors tied to an input field extend `App\Exceptions\FieldErrorException`
  and render as Laravel-style 422 JSON.
- **Adding a user type**: add a case and a `label()` to `UserType`, add the portal to
  `PORTALS` in `resources/js/router/index.js` with its Home page component, and
  write a migration if existing data needs it. Routes, middleware and redirects
  derive from the enum.

### 6. Theme
- White background, accent **rgb(2 111 176)**. All colours are CSS variables at
  the top of `resources/css/app.css` (`--accent`, `--accent-dark`, `--on-accent`, …).
  Never hard-code colours in components.
- The accent colour with **white text** is used for: the header (`AppHeader`),
  the footer (`AppFooter`), buttons (`.button`), the left nav buttons
  (`SideNav`), and **every section that contains form inputs**. Wrap forms in
  `<FormSection>` (text inputs, radio buttons and checkboxes all get white text).
- Plain content without inputs goes in a white `.panel`.

## Folder structure

```
app/
├── Auth/                AuthenticatedUser (adapter), DoctrineUserProvider
├── Console/Commands/    Artisan commands (users:create)
├── Contracts/           Interfaces only
│   ├── Mail/            MailerInterface, MailTransportInterface
│   └── Mappers/         MapperInterface (shared reads) + one interface per entity
├── Doctrine/            EntityManagerFactory, SchemaAssetsFilter (bootstrapping only)
│   └── Migrations/      SchemaMigration + TableBlueprint (database-agnostic migrations),
│                        ListedMigrationFinder + MigrationOrder (descriptive names, configured order)
├── Entities/            Doctrine entities (= tables): User, PasswordResetToken, CaughtEmail
│   └── Concerns/        Shared entity traits: HasIntegerId, HasCreatedAt, HasUpdatedAt
├── Enums/               UserType (admin, client) → portal
├── Exceptions/          Domain exceptions that render their own JSON (FieldErrorException base)
├── Http/
│   ├── Controllers/Api/ Thin JSON controllers (Auth/: SessionController, PasswordResetController)
│   ├── Middleware/      EnsureUserType ("user.type:admin"), EnsureMailInboxEnabled ("mail.inbox")
│   ├── Requests/        FormRequest validation (shape only — no DB rules) + Concerns/PasswordRules
│   └── Resources/       Entity → JSON (UserResource, AuthSessionResource, …)
├── Mail/                Mailer (wrapper), MailMessage, MailAddress
│   ├── Drivers/         One class per mail transport
│   └── Messages/        One class per email (WelcomeEmail, PasswordResetEmail)
├── Mappers/             AbstractMapper + one mapper per entity (ONLY EntityManager users)
├── Providers/           Doctrine, DoctrineConsole, Mapper, Mail, Auth service providers
└── Services/            Business logic (AuthService, PasswordResetService, UserService, MailInboxService)
config/doctrine.php      Connection, entity paths, dev mode, ignored tables, migrations
config/mailer.php        Active mail driver, driver registry, default sender
database/database.sqlite Local DB (git-ignored)
database/migrations/     Doctrine migrations with descriptive names; run order set in config/doctrine.php → migration_order
resources/js/
├── api/                 httpClient.js (CSRF, 401 hook) + authApi, portalApi, mailApi
├── components/          Reusable UI (FormSection, FormField, AlertMessage, PageHeader, EmptyState)
│   ├── layout/          AppHeader, AppFooter, SideNav
│   └── portal/          Shared portal widgets (PortalWelcome)
├── composables/         useAuth (shared session state), useRequest (loading/errors)
├── config.js            Runtime settings from <meta> tags (app name, inbox enabled)
├── layouts/             SimpleLayout (sign-in pages, inbox), PortalLayout (left nav)
├── pages/               auth/ (Login, ForgotPassword, ResetPassword), admin/, client/, portal/LeadsPage, InboxPage
├── router/index.js      Routes + auth guard; PORTALS generates /{type}/home and /{type}/leads
└── utils/               Pure helpers (formatDate)
resources/views/app.blade.php  Single Blade shell that mounts Vue
routes/api.php           JSON API under /api (web middleware: session + CSRF)
routes/web.php           Catch-all → Vue app (excludes /api and /up)
tests/
├── Support/DoctrineTestCase.php  Fresh in-memory schema per test
├── Unit/                Mail, mapper and migration-order tests
└── Feature/             HTTP API, auth, console and SPA route tests
    └── Database/MigrationsTest.php  Runs the real migrations up/down and checks they match the entities
```

## Request flow

```
Vue page → api/*.js → httpClient.js → /api/... → [auth, user.type] → Controller → Service → Mapper interface → Mapper → Doctrine → SQLite
```

Sign-in: `LoginPage` → `useAuth().login()` → `POST /api/auth/login` →
`AuthService` → session guard → `DoctrineUserProvider` → `UsersMapper`. The
response includes `portal.homePath`, and the page redirects there.

## Recipes

### Add a new entity / table
1. `app/Entities/Thing.php`: `#[ORM\Entity]`, `#[ORM\Table(name: 'things')]`,
   `#[ORM\HasLifecycleCallbacks]` if it uses the timestamp traits, plus
   `use HasIntegerId;` (and `HasCreatedAt` / `HasUpdatedAt` as needed).
2. `app/Contracts/Mappers/ThingsMapperInterface.php`: extends
   `MapperInterface` with `@extends MapperInterface<Thing>`; declare typed
   `insert/update/delete` and any custom queries.
3. `app/Mappers/ThingsMapper.php`: `final`, extends `AbstractMapper`
   (`@extends AbstractMapper<Thing>`), implements the interface,
   `entityClass()` returns `Thing::class`.
4. Bind it in `MapperServiceProvider::$singletons`.
5. `php artisan migrations:diff`, then follow "Adding a migration" under
   "Migration naming and order" below: rename it, add it to
   `migration_order`, give it a `getDescription()`, and only then run
   `php artisan migrations:migrate`.
6. Add mapper tests extending `Tests\Support\DoctrineTestCase`.

### Migration naming and order
Migrations have **plain descriptive StudlyCaps names**, with no `Version`
prefix and no numbers. The file and class names must match, e.g.
`CreateLeadsTable.php` → `final class CreateLeadsTable`. No underscores,
because PSR-1/PSR-12 require StudlyCaps class names.

**The run order comes from `config/doctrine.php` → `migration_order`**, a list
from first to last. Doctrine's defaults (only `Version*.php` files, run
alphabetically) are replaced in `DoctrineConsoleServiceProvider` with:
- `App\Doctrine\Migrations\ListedMigrationFinder`: loads every migration class
  in `database/migrations/`. It **fails loudly** if a migration isn't in
  `migration_order`, so nothing runs out of order or gets skipped.
- `App\Doctrine\Migrations\MigrationOrder`: orders migrations by that list.
- `Tests\Unit\Doctrine\MigrationOrderTest` fails if the list and the files
  drift apart (missing entry, typo, deleted file).

**Migrations are database-agnostic. No hand-written DDL.** Every migration
extends `App\Doctrine\Migrations\SchemaMigration` and describes tables with
`App\Doctrine\Migrations\TableBlueprint`. The connected platform writes the
SQL, so the same files run on SQLite, PostgreSQL, MySQL, …:

```php
final class CreateLeadsTable extends SchemaMigration
{
    public function up(Schema $schema): void
    {
        $this->createTable('leads', static fn (TableBlueprint $t) => $t
            ->id()
            ->string('name')
            ->foreignId('client_id', references: 'users', constraintName: 'FK_…', indexName: 'IDX_…')
            ->createdAt()
            ->updatedAt());
    }

    public function down(Schema $schema): void
    {
        $this->dropTable($schema, 'leads');
    }
}
```

- Use `createTable()`, `alterTable()` and `dropTable()` only. Blueprint methods:
  `id`, `string`, `text`, `json`, `integer`, `dateTime`, `createdAt`,
  `updatedAt`, `foreignId`, `unique`, `index`, `required`, `nullable`,
  `dropColumn`. If something is missing, **add it to `TableBlueprint`**
  rather than writing SQL in a migration.
- `$this->addSql()` is allowed only for **data** changes (`UPDATE`/`INSERT`)
  written in standard SQL with bound parameters (`?`). Never use it for `CREATE`, `ALTER` or `DROP`.
- **Adding a required column to a table with rows** takes three steps in one
  migration: add it nullable → `UPDATE` existing rows → `required()`. No
  database accepts a NOT NULL column without values (see `AddUserAuthentication`).
- Never import application code (enums, entities, services) into a
  migration. Use literal values, so the migration does the same thing forever.
- Index and foreign-key names must match what Doctrine generates for the
  entity (copy them from the `migrations:diff` output). Otherwise
  `orm:validate-schema` reports a difference.
- Don't use DBAL's deprecated mutating API (`$schema->createTable()`,
  `$table->addColumn()`). It's removed in DBAL 5. `TableBlueprint` wraps the
  current editor API, so a DBAL upgrade only touches that one class.

**Adding a migration:**
1. `php artisan migrations:diff` creates `Version<timestamp>.php` with raw
   SQL for the current database. Use it **only as a reference** for column
   types and index/foreign-key names.
2. Rename the file **and** class to what it does, e.g. `CreateLeadsTable`,
   change it to `extends SchemaMigration`, and replace the SQL with
   `TableBlueprint` calls.
3. Add `Database\Migrations\CreateLeadsTable::class` to the **end** of
   `migration_order`.
4. Add a `getDescription()`, run `php artisan migrations:migrate`, then
   `php artisan orm:validate-schema`, then `composer test`
   (`MigrationsTest` re-runs every migration up and down).

**Rules:**
- Only append to `migration_order`. Never reorder or remove an entry that has
  run anywhere, and never edit a pushed migration. Add a new one instead.
- The class name is what's recorded in `doctrine_migration_versions`.
  Renaming a migration after it has run means re-pointing that record:
  `php artisan migrations:version --delete --all --no-interaction`, then
  `php artisan migrations:version --add --all --no-interaction`. Only do this
  when every migration has run on that database.

| Order | Migration | What it does |
|---|---|---|
| 1 | `CreateUsersAndCaughtEmailsTables` | Creates `users` (name, email) and `caught_emails` (local mail catcher) |
| 2 | `AddUserAuthentication` | Adds `password` and `type` to `users` (nullable → backfill existing rows with `''` / `client` → required); creates `password_reset_tokens` |

### Add an API endpoint
Service method (uses mapper interfaces) → FormRequest (if input) → Resource
(if new shape) → thin controller method → route in `routes/api.php` → feature
test → `resources/js/api/<thing>Api.js` method.

### Add a page
- **Portal page:** add a child to `portalRoutes()` in `resources/js/router/index.js`
  with `meta: { title, nav: 'Label' }`, so it appears in every portal's left nav.
  Add the matching API route inside the per-portal group in `routes/api.php`,
  so the server enforces access too.
- **Public page:** add it as a child of a `SimpleLayout` route.
- Use `useRequest()` for loading and error state, and `<FormSection>` for anything with inputs.

## Commands

| Task                              | Command |
|-----------------------------------|---------|
| Run app (PHP server + Vite)       | `composer dev` |
| Build frontend                    | `npm run build` |
| Run tests                         | `composer test` |
| Fix code style (PSR-12)           | `composer lint` |
| Check code style                  | `composer lint:check` |
| Generate migration from entities  | `php artisan migrations:diff` |
| Run migrations                    | `php artisan migrations:migrate` (also `php artisan migrate`, a Doctrine alias) |
| Migration status                  | `php artisan migrations:status` |
| Validate mapping vs. database     | `php artisan orm:validate-schema` |
| Describe an entity's mapping      | `php artisan orm:mapping:describe User` |
| Create a user (Admin or Client)   | `php artisan users:create` |

## Gotchas

- **`php artisan migrate` runs Doctrine**, not Laravel's migrator (Doctrine
  registers `migrate` as an alias of `migrations:migrate`). Never add Laravel
  migration files.
- **Ignored tables:** `doctrine_migration_versions` has no entity, so it's listed
  in `config/doctrine.php` → `ignored_tables`. `SchemaAssetsFilter` hides it,
  but **only while an `orm:*` command runs** (switched on by a console event).
  It's off by default, because Doctrine Migrations must always see its own
  table, including from `Artisan::call()`, where console events don't fire.
  Add any other entity-less tables to that list.
- **SQLite table rebuilds:** SQLite can't alter most columns in place, so DBAL
  rebuilds the table (copy → `DROP TABLE` → recreate → copy back). With foreign
  keys on, that `DROP` cascade-deletes rows in every table pointing at it.
  `SchemaMigration::alterTable()` **aborts** such a migration with an
  explanation. Make the change additive (e.g. a nullable column), or alter
  the parent table before child tables reference it (as `AddUserAuthentication`
  does). PostgreSQL and MySQL alter in place, so they aren't affected.
- **Migrations run against the database that's connected.** Tests use
  SchemaTool for speed, and `Tests\Feature\Database\MigrationsTest` runs the
  real migrations, so both paths are checked.
- **Doctrine cache:** dev mode (`DOCTRINE_DEV_MODE=true`) caches metadata in
  memory. Otherwise it uses PHP files in `storage/framework/cache/doctrine`;
  clear that folder after changing entities in non-dev mode.
- **Symfony version pin:** `composer.json` → `conflict` blocks Symfony
  8.0.x–8.1.12 packages with known CVEs. Symfony 8.1.13+ needs PHP ≥ 8.4.1. On
  PHP 8.4.0 Composer therefore resolves to patched Symfony 7.4 LTS. Upgrading
  PHP and running `composer update` moves to Symfony 8.1 automatically.
- **Windows / PowerShell + Composer:** `composer.bat` swallows `^` in version
  constraints typed on the command line. Quote and use `~`, or edit
  `composer.json` and run `composer update`.
- **No `unique:` validation rule:** it would query the DB outside a mapper.
  `UserService` checks via `UsersMapperInterface::emailExists()` and throws
  `DuplicateEntityException`, which renders the same 422 JSON shape as
  validation errors.
- **Caught HTML email** is rendered in a sandboxed `<iframe srcdoc>` so it can
  never run scripts in the dashboard. Keep it that way.
- **The `/api` routes use the `web` middleware group** (session + CSRF), not
  Laravel's stateless `api` group. They're registered in `bootstrap/app.php`
  (`then:`). Don't move them to `api:` or login sessions stop working.
- **Mail inbox is development-only.** It shows password reset links, so
  `mailer.inbox_enabled` defaults to off when `APP_ENV=production`. Never
  enable it in production.
- **SQLite foreign keys** are switched on per connection by DBAL's
  `EnableForeignKeys` middleware (in `EntityManagerFactory`). Without it,
  `ON DELETE CASCADE` silently does nothing.
- **Bulk deletes** (`AbstractMapper::removeWhere`) detach only that mapper's
  entity type. Never call `EntityManager::clear()` in a mapper: it detaches
  everything, and the next insert that references a detached entity fails.
