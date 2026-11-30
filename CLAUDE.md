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
| Database     | **SQLite file inside the project**: `database/database.sqlite`. Free, no server, nothing external. |
| Mail         | App-owned wrapper (`MailerInterface`). Current driver: **local mail catcher** (stores mail in the DB, viewable at `/inbox`). |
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
  `Schema::` builder, Laravel migrations, Laravel factories, and the validation
  rules `unique:` / `exists:`, which query the DB behind the mappers' back.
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

## Folder structure

```
app/
├── Contracts/           Interfaces only
│   ├── Mail/            MailerInterface, MailTransportInterface
│   └── Mappers/         MapperInterface (shared reads) + one interface per entity
├── Doctrine/            EntityManagerFactory, SchemaAssetsFilter (bootstrapping only)
├── Entities/            Doctrine entities (= tables)
│   └── Concerns/        Shared entity traits: HasIntegerId, HasCreatedAt, HasUpdatedAt
├── Exceptions/          Domain exceptions that render their own JSON response
├── Http/
│   ├── Controllers/Api/ Thin JSON controllers
│   ├── Requests/        FormRequest validation (shape only — no DB rules)
│   └── Resources/       Entity → JSON (+ Concerns/FormatsDates)
├── Mail/                Mailer (wrapper), MailMessage, MailAddress
│   ├── Drivers/         One class per mail transport
│   └── Messages/        One class per email
├── Mappers/             AbstractMapper + one mapper per entity (ONLY EntityManager users)
├── Providers/           Doctrine, DoctrineConsole, Mapper, Mail service providers
└── Services/            Business logic
config/doctrine.php      Connection, entity paths, dev mode, ignored tables, migrations
config/mailer.php        Active mail driver, driver registry, default sender
database/database.sqlite Local DB (git-ignored)
database/migrations/     Doctrine migration classes (Database\Migrations\VersionYYYYMMDDHHMMSS)
resources/js/
├── api/                 httpClient.js + one *Api.js per resource
├── components/          Reusable UI (PageHeader, FormField, AlertMessage, EmptyState)
├── composables/         Reusable logic (useRequest)
├── pages/               One component per route
├── router/index.js      Route list (meta.nav adds it to the top navigation)
└── utils/               Pure helpers (formatDate)
resources/views/app.blade.php  Single Blade shell that mounts Vue
routes/api.php           JSON API, served under /api
routes/web.php           Catch-all → Vue app (excludes /api and /up)
tests/
├── Support/DoctrineTestCase.php  Fresh in-memory schema per test
├── Unit/                Mail + mapper tests
└── Feature/             HTTP API + SPA route tests
```

## Request flow

```
Vue page → api/*.js → httpClient.js → /api/... → Controller → Service → Mapper interface → Mapper → Doctrine → SQLite
```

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
5. `php artisan migrations:diff`, review the generated file in
   `database/migrations/`, give it a description, then `php artisan migrations:migrate`.
6. Add mapper tests extending `Tests\Support\DoctrineTestCase`.

### Add an API endpoint
Service method (uses mapper interfaces) → FormRequest (if input) → Resource
(if new shape) → thin controller method → route in `routes/api.php` → feature
test → `resources/js/api/<thing>Api.js` method.

### Add a page
Component in `resources/js/pages/`, entry in `resources/js/router/index.js`
(add `meta: { nav: 'Label' }` to show it in the nav). Use `useRequest()` for
loading and error state, and the shared components.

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

## Gotchas

- **`php artisan migrate` runs Doctrine**, not Laravel's migrator (Doctrine
  registers `migrate` as an alias of `migrations:migrate`). Never add Laravel
  migration files.
- **Ignored tables:** `doctrine_migration_versions` has no entity, so it's listed
  in `config/doctrine.php` → `ignored_tables`. `SchemaAssetsFilter` hides it from
  `orm:validate-schema`, and is switched off automatically while `migrations:*`
  commands run. Add any other entity-less tables to that list.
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
- **Authentication is not implemented.** `config/auth.php` still names the
  Eloquent driver but has no model. When auth is added, write a custom
  `UserProvider` backed by `UsersMapperInterface`.
