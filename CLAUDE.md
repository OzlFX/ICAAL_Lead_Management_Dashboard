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
| Auth         | Laravel session guard + custom Doctrine user provider; Management and Installer portals, granted per user in `user_permissions` |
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

File storage is the third example. App code uses only
`App\Contracts\Files\FileStorageInterface` (`put`, `get`, `delete`). The driver
is chosen in `config/files.php` (`FILES_DRIVER`; today `laravel_disk`, which
uses the private `local` disk, `storage/app/private`). Files are never given
public URLs: the app serves each one only to whoever may see it (see the
profile picture endpoint).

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
- PHP 8.3+/8.4 syntax (typed class constants, `readonly` classes, …) is
  intended. If an editor flags it (e.g. `'=' expected` on `const string`),
  the editor's parser is out of date. Don't change the code. See the README's
  "Editor setup".

### 5. Authentication and portals
- **One sign-in for everyone** (`/login`, email + password). What a user may
  open comes from **`user_permissions`**: one row per portal they may use, with
  their role in it. Portals (`portals`: Management, Installer) and roles
  (`roles`: Super Admin, Admin, Staff) are reference tables seeded by
  migrations. In code they're `App\Enums\PortalType` and `App\Enums\RoleType`,
  whose **values are the seeded row ids** (`MigrationsTest` checks they match).
  A portal's slug is its URL: `/{slug}/home` in the browser, `/api/{slug}/...`
  on the server.
- A user may have several portals. They land on their first (lowest portal
  id). `App\Auth\AuthSession` (user + permissions) answers `canAccess()`,
  `permissionFor()` and `defaultPortal()`. `AuthService::currentSession()`
  signs out a user who has no portal left, and login refuses one with
  `NoPortalAccessException`.
- **User ids are UUID v4**, generated by the application
  (`App\Doctrine\Ids\UuidV4Generator` via the `HasUuid` trait, using PHP's
  `random_bytes`, with no library), so they work the same on every database.
- **Users are soft-deleted** (`deleted`, `deleted_at`). `deleted` is a
  required boolean that **defaults to false (0)**, in the entity and as the
  database default. `deleted_at` is NULL by default. "Active" means
  `deleted = false`. `markDeleted()` sets `true` + `deleted_at`, and
  `restore()` puts back `false` / NULL. Use
  `UsersMapperInterface::findActive()` / `findActiveByEmail()` /
  `findAllActive()` for anything user-facing, so deleted users can't sign in
  or reset a password. `emailExists()` includes deleted users, because
  `email` is unique.
- **Timestamps:** `created_at` is set on insert (`HasCreatedAt`, PrePersist).
  `updated_at` is **NULL until the first change**, then set on every update
  (`HasUpdatedAt`, PreUpdate only, which Doctrine fires only when a mapped
  field really changed).
- **Businesses** (`businesses`, `Business` entity): installer businesses.
  A user's business lives on their **Installer** permission
  (`user_permissions.business_id`, nullable). Management permissions never
  have one. Created and edited on the **Businesses page**
  (`/management/businesses`, `pages/management/BusinessesPage`, API
  `/api/management/businesses`), behind
  `portal.can:management,manage-businesses`: Management Super Admins only.
  Every business has a **type** (`businesses.type` → `home_improvements.id`),
  which decides which enquiries it sees as leads.
- **Enquiries and leads:**
  - **Public enquiry form** (`/enquiry`, `pages/EnquiryPage`, no sign-in):
    name, email, phone, a home improvement (dropdown from `home_improvements`:
    Solar, Boiler, Air Conditioning, Conservatory, Bathroom, Kitchen, General)
    and optional details of up to `Enquiry::MAX_DETAILS_LENGTH` (2000)
    characters. API: `GET /api/enquiries/options` and `POST /api/enquiries`,
    rate-limited to 5 a minute per IP (`throttle:enquiries`,
    `AppServiceProvider`). The public API never returns stored enquiries.
  - **Leads page** (`/{portal}/leads`, shared `pages/portal/LeadsPage`, API
    `/api/{portal}/leads`): anyone with the portal. **Which** enquiries come
    back is decided on the server by `App\Auth\LeadScope`
    (`AuthService::leadScope()`):
    - Management (any role) sees every enquiry.
    - Installer users see only enquiries whose home improvement is their
      business's type, and none if they have no business.

    Each row shows the contact's name and an extract of the **Message** (the
    enquiry's details, at most 55 characters, `utils/truncate`). The whole row
    is clickable (and keyboard-focusable). It opens a popup with the lead's
    full details (name, email, phone, home improvement, received, full
    message) and a box to **email the client**:
    `POST /api/{portal}/leads/{id}/email` (`EnquiryService::emailLead()`).
    It checks `LeadScope::canSee()` and answers 404 outside the scope, and
    is rate-limited to 20 a minute per user (`throttle:lead-emails`).
    - The email (`LeadReplyEmail`) is sent through `MailerInterface` from the
      site's address, with **Reply-To** set to the business's lead email
      (`Business::leadEmail()`: the custom `lead_email`, else the primary
      contact email).
    - Management users' emails reply to their own address.
    - The site sends from its own address so a real mail provider will
      deliver the email. `MailMessage::$replyTo` carries the business
      address, and the local inbox shows it.
- **Business settings** (`/installer/business`,
  `pages/installer/BusinessSettingsPage`, API `/api/installer/business`, behind
  `portal.can:installer,manage-own-business`): an Installer (Super) Admin
  changes their own business's lead email. There's no id in the URL: it's
  always `AuthService::ownBusiness()`.
- **Profile** (the cog under the user at the bottom of the left nav opens
  `components/profile/ProfileModal`). It shows the user's row in
  **`profiles`** (`Profile` entity, `ProfilesMapper`):
  - It has its own UUID v4 `id`, and **`user_id`**: a unique foreign key to
    `users.id` (one profile per user, deleted with them). The settings popup
    finds the signed-in user's profile by `user_id`
    (`ProfilesMapper::findForUser()`).
  - `name` and `phone_number` (nullable) are edited by the user.
  - `portal_access` → portals, `role` → roles and `business` → businesses
    (nullable) are shown read-only.
  - The picture lives on `users.avatar_path`.
  - The email can't be changed there.
  - **`user_permissions` stays the source of truth for access.** The
    profile's portal, role and business mirror the user's first permission,
    copied by `ProfileService::syncAccess()` whenever access changes
    (`UserService::replaceAccess()`). Never edit those columns any other way.
  - API `/api/profile` (`PUT /`, `GET|POST|DELETE /avatar`, `ProfileService`)
    has no user id, so it only ever acts on the signed-in user.
  - Pictures: JPG/PNG/WebP up to 2 MB. The type is checked from the file's
    contents (`getimagesizefromstring`), never its name, and there's no SVG.
    They're stored privately through `FileStorageInterface` and served only
    to their owner by `GET /api/profile/avatar` (with `nosniff`).
  - The session's `user` is a `ProfileResource` built from the `AuthSession`
    (which carries the profile): `name`, `phone`, `portalAccess`, `role`,
    `business`, `avatarUrl`.
- **Abilities** (`App\Enums\Ability`) are the one definition of what a
  portal permission allows:
  - `manage-users`: Management Super Admin or Admin, or an Installer
    (Super) Admin whose permission has a business;
  - `manage-businesses`: Management Super Admin;
  - `manage-own-business`: Installer (Super) Admin whose permission has a
    business.

  Routes use them through `portal.can:{slug},{ability}`
  (`EnsurePortalAbility`). The session sends each portal's `abilities`, and
  Vue pages declare `meta.ability` (nav + router guard hide them). See rule 6.
- **User management** (`/{portal}/users`, shared `pages/portal/UsersPage`,
  API `/api/{portal}/users`, registered for every portal behind
  `portal.can:{slug},manage-users`). Which users a manager sees and may
  change is decided per record by `App\Auth\UserManagementScope`, built
  from the manager's permission in that portal (`AuthService::userManagementScope()`):
  - **Super Admin accounts are never shown** on the Users page, to anyone.
  - Management (Super Admin or Admin): sees every other user (all managers
    and all installers), gives either portal and any business.
  - Installer Admin: sees only Installer users **of their own business**,
    and always adds users to that business.
  - Managers can **edit and remove every user they can see, except
    themselves**.
  - Ids outside the scope (including any Super Admin) give **404**. Each row
    carries `canManage` (false only on your own row), so the page only shows
    Edit/Remove where the server will allow it.
  - The Add/Edit user popup sends `{email, portal, role, business_id}`: one
    portal (radio buttons), a role, and a business for Installer users
    (`SaveUserRequest` → `App\Data\UserDetails`). The role list never offers
    Super Admin, and the server rejects it (`UserAssignmentException`). Only
    `php artisan users:create` can make Super Admins.
    `UserService::replaceAccess()` keeps, changes, adds and removes
    `user_permissions` rows to match.
  - Added users get no password: `UserService::inviteUser()` emails a
    single-use "choose your password" link (`UserInvitationEmail`, the same
    token as password reset). Adding a removed user's email restores them.
  - Managers can't remove or edit their own account (`OwnAccountException`),
    so nobody can lock themselves out.
- **Session-cookie auth** through Laravel's session guard. Users are loaded by
  `App\Auth\DoctrineUserProvider` → `UsersMapperInterface` (driver `doctrine`
  in `config/auth.php`). The `User` entity stays framework-free. Laravel sees
  the `App\Auth\AuthenticatedUser` adapter, and `->entity()` gives the entity back.
- App code signs users in and out through `App\Services\AuthService`, which
  depends on the `StatefulGuard` contract. Don't call `Auth::` facades in services.
- **Portal enforcement is server-side**: portal API routes are generated per
  `PortalType` in `routes/api.php` with middleware `auth` + `portal:{slug}`
  (`EnsurePortalAccess`), which returns 403 with `redirectTo`. The Vue router guard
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
- No public sign-up: accounts are created by a Super Admin on the Users page,
  or with `php artisan users:create`.
- Domain errors tied to an input field extend `App\Exceptions\FieldErrorException`
  and render as Laravel-style 422 JSON.
- **Adding a portal or role**: write a migration that `INSERT`s the row with
  the next explicit id, then add a case with that value (plus `label()` and
  `slug()`) to `PortalType` / `RoleType`. For a portal, also add it to
  `PORTALS` in `resources/js/router/index.js` with its Home page component.
  Routes, middleware and redirects derive from the enum.

### 6. Access control is enforced on the server
- **Every access rule is enforced server-side.** Route middleware decides who
  may call an endpoint (`auth`, `portal:{slug}`, `portal.can:{slug},{ability}`).
  The service then decides **which records** that caller may read or change.
  Hiding a page, link or button in Vue is a convenience, **never** the
  protection.
- **No id or URL tied to one user's data may be usable by another user.**
  Every endpoint that takes an id (`/users/{id}`, later leads, customers, …)
  loads the record and checks it against the caller's scope before doing
  anything:
  - **404** for records outside what the caller may see (don't confirm they
    exist);
  - **403** for records they may see but not change.
  List endpoints return only the caller's scope.
- Rules live in one place on the server: `App\Enums\Ability` (what a
  permission allows, e.g. `manage-users`) and scope classes such as
  `App\Auth\UserManagementScope` (which records). The session API sends each
  portal's `abilities` to the frontend, so Vue never re-derives the rules.
- Every new endpoint gets feature tests that call it as each role, and with
  another business's or user's id, expecting 403/404.

**Who sees what** (customers will follow these rules when built):

| Portal / role | Users page | Businesses page | Business settings | Leads (see and email) |
|---|---|---|---|---|
| Management Super Admin | All users except Super Admins. Edits them all except themselves. | Yes: create and edit | No | All |
| Management Admin | All users except Super Admins. Edits them all except themselves. | No | No | All |
| Management Staff | No | No | No | All |
| Installer Admin | Users of their own business, except Super Admins. Edits them all except themselves. | No | Their own business | Only those matching their business's type |
| Installer Staff | No | No | No | Only those matching their business's type |

Everyone can edit their own profile (name, phone, picture; not email).

Nobody can give out the Super Admin role from the UI (only `users:create`).

### 7. Theme
- White background, accent **rgb(2 111 176)**. All colours are CSS variables at
  the top of `resources/css/app.css` (`--accent`, `--accent-dark`, `--on-accent`, …).
  Never hard-code colours in components.
- The accent colour with **white text** is used for: the header (`AppHeader`),
  the footer (`AppFooter`), buttons (`.button`), the left nav buttons
  (`SideNav`), and **every section that contains form inputs**. Wrap forms in
  `<FormSection>` (text inputs, radio buttons and checkboxes all get white text).
- Plain content without inputs goes in a white `.panel`.
- **Every "Add …" and "Edit …" button opens a popup** (`<AppModal>`) holding
  the fields to fill in or change. No inline add/edit forms. The modal body is
  accent-coloured like `<FormSection>`, because it contains inputs.

## Folder structure

```
app/
├── Auth/                AuthenticatedUser (adapter), DoctrineUserProvider, UserAccount (user + portal permissions),
│                        AuthSession (signed-in UserAccount), PortalAccess (portal + role + business),
│                        UserManagementScope (who may see/change which users), ManagedUser (account + canManage),
│                        LeadScope (which enquiries a user sees as leads)
├── Console/Commands/    Artisan commands (users:create)
├── Data/                Input value objects from requests to services (UserDetails, BusinessDetails, EnquiryDetails, ProfileDetails)
├── Contracts/           Interfaces only
│   ├── Files/           FileStorageInterface
│   ├── Mail/            MailerInterface, MailTransportInterface
│   └── Mappers/         MapperInterface (shared reads) + one interface per entity
├── Doctrine/            EntityManagerFactory, SchemaAssetsFilter (bootstrapping only)
│   ├── Ids/             UuidV4Generator (UUID primary keys, no library)
│   └── Migrations/      SchemaMigration + TableBlueprint (database-agnostic migrations),
│                        ListedMigrationFinder + MigrationOrder (descriptive names, configured order)
├── Entities/            Doctrine entities (= tables): User, UserPermission, Portal, Role, Business,
│                        HomeImprovement, Enquiry, Profile, ManagementPermission, PasswordResetToken, CaughtEmail
│   └── Concerns/        Shared entity traits: HasIntegerId, HasUuid, HasCreatedAt, HasUpdatedAt
├── Enums/               PortalType, RoleType (values = seeded row ids in portals / roles), Ability (what a permission allows)
├── Exceptions/          Domain exceptions that render their own JSON (FieldErrorException base)
├── Http/
│   ├── Controllers/Api/ Thin JSON controllers (Auth/: SessionController, PasswordResetController)
│   ├── Middleware/      EnsurePortalAccess ("portal:management"), EnsurePortalAbility ("portal.can:management,manage-users"),
│   │                    EnsureMailInboxEnabled ("mail.inbox")
│   ├── Requests/        FormRequest validation (shape only — no DB rules): SaveUserRequest, SaveBusinessRequest, … + Concerns/PasswordRules
│   └── Resources/       Entity → JSON (UserResource, UserAccountResource, AuthSessionResource, PortalPermissionResource, BusinessResource,
│                        LeadResource, HomeImprovementResource, …)
├── Files/               StoredFile + Drivers/LaravelDiskStorage (behind FileStorageInterface)
├── Mail/                Mailer (wrapper), MailMessage (with replyTo), MailAddress
│   ├── Drivers/         One class per mail transport
│   └── Messages/        One class per email (WelcomeEmail, UserInvitationEmail, PasswordResetEmail) + Concerns/
├── Mappers/             AbstractMapper + one mapper per entity (ONLY EntityManager users)
├── Providers/           Doctrine, DoctrineConsole, Mapper, Mail, Auth service providers
└── Services/            Business logic (AuthService, PasswordResetService, UserService, BusinessService, EnquiryService, ProfileService,
                         HomeImprovementService, MailInboxService)
config/doctrine.php      Connection, entity paths, dev mode, ignored tables, migrations
config/mailer.php        Active mail driver, driver registry, default sender
config/files.php         Active file storage driver, driver registry, disk
database/database.sqlite Local DB (git-ignored)
database/migrations/     Doctrine migrations with descriptive names; run order set in config/doctrine.php → migration_order
resources/js/
├── api/                 httpClient.js (CSRF, 401 hook) + authApi, portalApi, usersApi, businessesApi, businessSettingsApi,
│                        enquiriesApi, leadsApi, profileApi, mailApi
├── components/          Reusable UI (AppModal popup, UserAvatar, FormSection, FormField [+ multiline], FormSelect, FormRadioGroup,
│                        AlertMessage, PageHeader, EmptyState)
│   ├── layout/          AppHeader, AppFooter, SideNav
│   ├── portal/          Shared portal widgets (PortalWelcome)
│   ├── profile/         ProfileModal (the nav cog: name, phone, picture)
│   ├── users/           UserFormFields (Add/Edit user popup fields)
│   └── businesses/      BusinessFormFields (Add/Edit business popup fields)
├── composables/         useAuth (shared session state), useRequest (loading/errors)
├── config.js            Runtime settings from <meta> tags (app name, inbox enabled)
├── layouts/             SimpleLayout (sign-in pages, inbox), PortalLayout (left nav)
├── pages/               auth/ (Login, ForgotPassword, ResetPassword), management/ (+ BusinessesPage), installer/ (+ BusinessSettingsPage),
│                        portal/ (LeadsPage, UsersPage: shared by portals), EnquiryPage (public), InboxPage
├── router/index.js      Routes + auth guard; PORTALS generates /{portal}/home, /leads and per-portal `pages` (meta.ability)
└── utils/               Pure helpers (formatDate, truncate)
resources/views/app.blade.php  Single Blade shell that mounts Vue
routes/api.php           JSON API under /api (web middleware: session + CSRF)
routes/web.php           Catch-all → Vue app (excludes /api and /up)
tests/
├── Support/DoctrineTestCase.php  Fresh in-memory schema per test, portals + roles seeded, createUser()/grantPortal()
├── Unit/                Mail, mapper and migration-order tests
└── Feature/             HTTP API, auth, console and SPA route tests
    └── Database/MigrationsTest.php  Runs the real migrations up/down and checks they match the entities
```

## Request flow

```
Vue page → api/*.js → httpClient.js → /api/... → [auth, portal] → Controller → Service → Mapper interface → Mapper → Doctrine → SQLite
```

Sign-in: `LoginPage` → `useAuth().login()` → `POST /api/auth/login` →
`AuthService` → session guard → `DoctrineUserProvider` → `UsersMapper`. The
response includes `portal.homePath`, and the page redirects there.

## Recipes

### Add a new entity / table
1. `app/Entities/Thing.php`: `#[ORM\Entity]`, `#[ORM\Table(name: 'things')]`,
   `#[ORM\HasLifecycleCallbacks]` if it uses the timestamp traits, plus
   `use HasIntegerId;` or `use HasUuid;` (and `HasCreatedAt` / `HasUpdatedAt`
   as needed). Migrations use `->id()` or `->uuidId()` to match.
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
  `id` (auto-increment), `uuidId` (UUID primary key), `string`, `text`,
  `json`, `integer`, `boolean` (optional `default:`), `uuid`, `dateTime`, `createdAt`, `updatedAt`,
  `foreignId` / `foreignUuid` (column + index + foreign key; `onDelete`
  defaults to `CASCADE`, optional `nullable:`, and `unique:` on
  `foreignUuid` for a one-to-one link), `unique`, `index`, `required`,
  `nullable`, `dropColumn`, `dropIndex`, `dropForeignKey`. If something is
  missing, **add it to `TableBlueprint`**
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
| 3 | `CreatePortalsAndRolesTables` | Creates `portals` and `roles`; seeds Management (1), Installer (2) and Super Admin (1), Admin (2), Staff (3) |
| 4 | `CreateManagementPermissionsTable` | Creates `management_permissions` (id, description), empty |
| 5 | `RecreateUsersTableWithUuids` | Drops `users` (**deleting every user**) and `password_reset_tokens`; recreates `users` with UUID ids, email, password, `created_at`, `updated_at` / `deleted_at` (NULL by default) and `deleted` (bool, NOT NULL, default false); recreates `password_reset_tokens` with a UUID `user_id` |
| 6 | `CreateUserPermissionsTable` | Creates `user_permissions` (UUID id, `user_id` → users CASCADE, `portal_id` → portals RESTRICT, `role_id` → roles RESTRICT, unique per user + portal) |
| 7 | `CreateHomeImprovementsTable` | Creates `home_improvements` (id, improvement); seeds Solar (1), Boiler (2), Air Conditioning (3), Conservatory (4), Bathroom (5), Kitchen (6), General (7) |
| 8 | `CreateBusinessesTable` | Creates `businesses` (UUID id, business_name, primary_contact_name, primary_contact_email, phone, address, postcode, `type` → home_improvements RESTRICT; all required) |
| 9 | `AddBusinessToUserPermissions` | Adds nullable `business_id` → businesses RESTRICT to `user_permissions`. Not on `users`: rebuilding `users` on SQLite would cascade-delete permissions |
| 10 | `CreateEnquiriesTable` | Creates `enquiries` (id, name, email, phone, `home_improvement_id` → home_improvements RESTRICT, details nullable text, created_at) |
| 11 | `AddAvatarPathToUsers` | Adds nullable `avatar_path` to `users` (in place, no rebuild) |
| 12 | `AddLeadEmailToBusinesses` | Adds nullable `lead_email` to `businesses` (NULL = use the primary contact email) |
| 13 | `AddReplyToToCaughtEmails` | Adds nullable `reply_to_address`, `reply_to_name` to `caught_emails` |
| 14 | `CreateProfilesTable` | Creates `profiles` (UUID v4 id; `user_id` → users CASCADE, unique; name, phone_number nullable; `portal_access` → portals, `role` → roles, `business` → businesses nullable, all RESTRICT; created_at). Fills one row per existing user from their first permission |

### Add an API endpoint
Service method (uses mapper interfaces) → FormRequest (if input) → Resource
(if new shape) → thin controller method → route in `routes/api.php` → feature
test → `resources/js/api/<thing>Api.js` method.

### Add a page
- **Portal page:** add a child to `portalRoutes()` in `resources/js/router/index.js`
  with `meta: { title, nav: 'Label' }`, so it appears in every portal's left
  nav, or add it to one portal's `pages` in `PORTALS`. Add the matching API
  route inside the per-portal group in `routes/api.php`, so the server
  enforces access too.
- **Page for some roles only:** add a case to `App\Enums\Ability` (with its
  rule in `allows()`), put the API routes behind `portal.can:{slug},{ability}`,
  and set `meta: { ability: '{ability}' }` on the route. If the page works
  with records, add a scope class (like `UserManagementScope`) and check
  every id against it in the service (404 outside the scope). See rule 6.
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
| Create a user (portal + role)     | `php artisan users:create` |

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
  - `SchemaMigration::alterTable()` **aborts** such a migration, with an
    explanation, when a table pointing at it **has rows**. With empty
    referencing tables the rebuild is harmless, so rolling back an empty
    database works.
  - Adding a plain **nullable column** (no index, no foreign key) is done in
    place with `ALTER TABLE … ADD COLUMN`, with no rebuild: prefer that.
  - Otherwise alter the parent table before child tables reference it (as
    `AddUserAuthentication` does).
  - PostgreSQL and MySQL alter in place, so they aren't affected.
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
- **Integer primary keys are always auto-increment.** On SQLite a
  single-column `INTEGER PRIMARY KEY` auto-assigns ids no matter what, and
  DBAL reads it back that way, so a "fixed" integer id can never validate.
  Reference rows with known ids (portals, roles) use a normal `id()` column,
  and the seeding migration inserts the ids explicitly.
- **SQLite foreign keys** are switched on per connection by DBAL's
  `EnableForeignKeys` middleware (in `EntityManagerFactory`). Without it,
  `ON DELETE CASCADE` silently does nothing.
- **Bulk deletes** (`AbstractMapper::removeWhere`) detach only that mapper's
  entity type. Never call `EntityManager::clear()` in a mapper: it detaches
  everything, and the next insert that references a detached entity fails.
