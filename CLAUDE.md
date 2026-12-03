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
profile picture endpoints: your own at `/api/profile/avatar`, and the users
a manager may see at `/api/{portal}/users/{id}/avatar`).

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
  have one. Managed on the **Installers page**
  (`/management/installers`, `pages/management/InstallersPage`; the old
  `/management/businesses` address redirects there. API
  `/api/management/businesses`), behind
  `portal.can:management,manage-businesses`: Management Super Admins
  and Admins. Rows open a **wide** details popup (`AppModal size="wide"`):
  - `BusinessDetails`;
  - **Leads** (`components/businesses/BusinessLeads`): the leads assigned
    to it, newest first, one table row each (received, the customer's
    name, email, phone and address, home improvement and source, message
    extract, status). API `GET /api/management/businesses/{id}/leads`
    (`BusinessLeadsController`, `EnquiryService::leadsAllocatedTo()`, same
    ability; 404 for unknown or archived businesses);
  - **Users** with a **Manage Users** button, which opens its users
    (`BusinessUsers`) in their own popup on top, at the usual size.

  Add and Edit open a popup, and
  **Delete archives** the business after a confirmation popup:
  - `businesses.archived` (bool, default false) and `archived_at`.
    `BusinessService::archiveBusiness()`:
    - every lead allocated to it goes back to **Unallocated**
      (`EnquiryService::unassignAllFrom()`, recorded in each lead's
      history as done by the manager);
    - every account whose only access is that business is
      **archived** (soft-deleted, `UserService::archiveAccountsOf()`).
      An account that also has other access just loses the business,
      and its profile follows.
  - The row stays, so history, notes and sent emails keep its name.
    Archived businesses are left out of every list and choice
    (`BusinessesMapper::findAllActive()` / `findActive()`). Editing or
    deleting one by id gives 404, and choosing one when assigning a
    lead or a user gives 422.
  - The API answers with `{unassignedLeads, archivedAccounts,
    removedAccess}` for the page's message.
  - **Restoring:** the page's **Archived businesses** button lists them
    (`GET /api/management/businesses/archived`, newest archived first),
    each with **Restore** (confirmation popup,
    `POST /api/management/businesses/{id}/restore`,
    `BusinessService::restoreBusiness()`; 404 unless it's archived). It's
    listed and choosable again. Its leads stay where they are, and the
    accounts archived with it stay **disabled** until enabled from its
    users (below).
  - **A business's users** (the Manage Users popup and below the Edit
    business form, both `BusinessUsers`; API
    `/api/management/businesses/{id}/users`, `BusinessMembersController`,
    `BusinessMemberService`, same ability). "Its users" are the accounts
    whose Installer permission is for it, disabled ones included. Which
    ones a manager may see and change is `App\Auth\BusinessMemberScope`
    (`AuthService::businessMemberScope()`):
    - **Super Admin accounts** are never listed (404 by id), and only
      Admin or Staff can be given.
    - Nobody changes their own account (403).
    - A **Management Admin** can't change an account that also has
      Management access (403, `managementAccess` / `canManage` on each
      row): that's left to a Super Admin.
    - **Add user** (popup, `{user_id, role}`): a dropdown of the accounts
      that can be added, sent as `meta.available`
      (`BusinessMemberService::availableUsers()`,
      `UserPermissionsMapper::findUnassignedInstallers()`). Those are
      **active accounts whose only access is Installer, with no
      business**, never Super Admins or the manager. Assigned accounts
      aren't offered. Choosing one gives its Installer permission this
      business and role. Any other id gives 422 on `user_id`. New emails
      can't be invited here.
    - **Remove** (`DELETE …/users/{userId}`, confirmation popup): an
      installer-only account **keeps its Installer permission with no
      business** (it can sign in but sees no leads), so it's back on the
      Add user list. An account that also has Management access loses its
      Installer permission.
    - **Disable** (`POST …/users/{userId}/disable`, confirmation popup)
      soft-deletes the account; **Enable** (`POST …/enable`) restores it
      with its old password.
    - Users of another business give 404, and an archived business
      gives 404 for all of these.
  Every business has a **type** (`businesses.type` → `home_improvements.id`).
  It's shown when assigning leads, but it **no longer decides** which leads a
  business sees: allocation does (below).
- **Enquiries and leads:**
  - **Public enquiry form** (`/enquiry`, `pages/EnquiryPage`, no sign-in):
    name, email, phone, address, postcode (all required), a home improvement
    (dropdown from `home_improvements`: Solar, Boiler, Air Conditioning,
    Conservatory, Bathroom, Kitchen, General) and optional details of up to
    `Enquiry::MAX_DETAILS_LENGTH` (2000) characters. API:
    `GET /api/enquiries/options` and `POST /api/enquiries`, rate-limited to
    5 a minute per IP (`throttle:enquiries`, `AppServiceProvider`). The public
    API never returns stored enquiries.
    **Honeypot:** the form has a `website` field hidden from people (off
    screen, `aria-hidden`, `tabindex="-1"`), so only bots fill it in. Then
    `SubmitEnquiryRequest::isTrapped()` skips validation and
    `EnquiriesController` answers the usual 201 but stores nothing, so the
    bot can't tell.
    Signed-in users (who reach it from the left nav) get a **Back to
    dashboard** button in the top left, to their first portal's Home page.
  - **Source** (`enquiries.source`, required text): where an enquiry came
    from. The Make An Enquiry form sets `form/site`
    (`Enquiry::SOURCE_ENQUIRY_FORM`), and the constructor requires one. The
    Leads API sends it as `source`.
  - **Customers** (`customers`, `Customer` entity: UUID v4 id, name, email,
    phone, address, postcode): **one customer per email address**, and a
    customer can have several enquiries (`enquiries.customer_id`). Emails
    are always stored and looked up **trimmed and in lower case**
    (`Customer::normaliseEmail()`, also applied by `EnquiryRules`;
    `CustomersMapper::findByEmail()`).
    - **Public form** with a known email: the enquiry goes to that customer
      and their stored details are **kept** (the submitted name, phone and
      address are ignored). Anyone can type any email there, so it must
      never change someone else's details.
    - **Add lead** (Management) with a known email: the lead goes to that
      customer, and the details typed in **update** them.
    - **Edit**: contact details belong to the customer, so they change on
      **every one of that customer's leads**. Changing the email to one
      another customer has **moves the lead** to that customer (who gets the
      typed details). A customer left with no lead is deleted.
    - There's no unique index on `customers.email` (adding one on SQLite
      would rebuild the referenced table). `EnquiryService` enforces it.
  - **Statuses** (`lead_statuses`, `LeadStatus` entity,
    `App\Enums\LeadStatusType` with values = seeded ids): Unallocated (1),
    Allocated (2), In Progress (3), Won (4), Lost (5), Rejected (6), stored in
    `enquiries.status_id`. New enquiries start Unallocated. Assigning makes a
    lead Allocated; un-assigning makes it Unallocated. The business it's
    assigned to then moves it on, and Management can reject it (below).
  - **Adding, editing and deleting leads** (Management, any role:
    `manage-leads`, `LeadScope::$canManage`, sent as `meta.canManageLeads`).
    Routes exist only under `/api/management/leads`, behind
    `portal.can:management,manage-leads`, so installers get 403 (and their
    own portal has no such routes).
    - **Add lead** (page header, popup `components/leads/LeadFormFields`,
      `POST /api/management/leads`, `SaveLeadRequest`,
      `EnquiryService::createLead()`): the customer's details, home
      improvement, message, a **source** typed by Management (existing
      sources are suggested) and optionally a business to assign it to at
      once. It's recorded in the history as made by that user.
    - **Edit** (row and details popup, `PUT /api/management/leads/{id}`,
      `EnquiryService::updateLead()`): the same fields except the business.
      Status and business only change through Assign, Reject and Update
      status.
    - **Delete** (row and details popup, confirmation popup,
      `DELETE /api/management/leads/{id}`, `EnquiryService::deleteLead()`):
      **permanent**. The lead goes (and its customer, unless they have
      other leads), and the database deletes
      its status history, notes and sent-email records with it (ON DELETE
      CASCADE; `EnquiriesMapper::delete()` also forgets any of those already
      loaded).
    - The public form and the popup share their validation
      (`Http\Requests\Concerns\EnquiryRules`).
  - **Allocation** (`enquiries.business_id`, nullable): Management assigns,
    reassigns or unassigns ("Not assigned") a lead with the **Assign**
    button on the Leads page (row or details popup).
    - API `PUT /api/management/leads/{id}/allocation` `{business_id|null}`,
      behind `portal.can:management,allocate-leads`
      (`EnquiryService::allocate()`).
    - Any business can be chosen, whatever its type.
    - Saving the business the lead already has changes nothing, so the
      status that business gave it (e.g. Won) is kept. Another business
      starts it again at Allocated.
    - The exception is a Rejected lead: assigning it again (even to the same
      business, or "Not assigned") brings it back as Allocated / Unallocated.
  - **Updating the status**: API `PUT /api/{portal}/leads/{id}/status`
    `{status: slug}`, behind `portal.can:{slug},update-lead-status`
    (`EnquiryService::changeStatus()`).
    - What each portal may choose is `LeadStatusType::choicesIn()`, held in
      `LeadScope::$statusChoices` and sent as `meta.statusChoices`. Any
      other status gives 422, and leads outside `LeadScope` give 404.
    - **Management** (any role) can set any lead to **Rejected** with the
      **Reject** button (confirmation popup). The lead keeps its business,
      and that business sees it as Rejected.
    - **Installers** (every role whose permission has a business) get an
      **Update status** button (popup with radio buttons): In Progress,
      Won, Lost. Any of them can be chosen again later.
    - **A Rejected lead is locked for installers**
      (`LeadScope::canChangeStatusOf()`, sent as `meta.lockedStatuses`). They
      can see it but get 403 if they try to change it, and the button is
      hidden.
  - **Leads page** (`/{portal}/leads`, shared `pages/portal/LeadsPage`, API
    `/api/{portal}/leads`, `?limit=` for just the newest few, up to 50):
    anyone with the portal. **Which** enquiries come back is decided on the
    server by `App\Auth\LeadScope` (`AuthService::leadScope()`):
    - Management (any role) sees every enquiry, and can add, edit, delete,
      assign and reject them.
    - Installer users see only enquiries **assigned to their business**, and
      none if they have no business. They can update their status.
    - **Status filter** (every role): `?status={slug}` lists only the leads
      with that status (`ListLeadsRequest::filters()` → `App\Data\LeadFilters`,
      passed to `EnquiriesMapper::findNewestFirst()` / `findAllocatedTo()`).
      - It only ever narrows the caller's `LeadScope`, so an installer
        filtering by any status still gets only their business's leads.
      - An unknown status gives 422. The options come from
        `meta.statusFilters`.
      - The page shows a Status dropdown above the table and keeps the
        choice in its URL (`/installer/leads?status=won`).
      - A lead whose status changes out of the filter leaves the list.
    - **Source filter** (every role): `?source={source}` (e.g. `form/site`)
      works the same way and combines with the status filter.
      - The options come from `meta.sourceFilters`: only the sources among
        the leads the caller may see (`EnquiryService::sourcesFor()`,
        `EnquiriesMapper::findSources()`), so an installer is never shown a
        source that only another business's leads have.
      - An unknown source just lists nothing, and over 255 characters gives
        422.
      - The page shows a Source dropdown beside Status, and the URL keeps
        both (`/installer/leads?status=won&source=form/site`).

    Each row shows the customer's name, home improvement, **Source**, an extract of the **Message** (the
    enquiry's details, at most 55 characters, `utils/truncate`) and the
    status. Management also sees the business and **Assign** and **Reject**
    buttons; installers with a business see **Update status**. The
    whole row is clickable (and keyboard-focusable). It opens a popup with
    the lead's full details (customer name, email, phone, address, postcode,
    home improvement, status, received, source, full message) and a box to **email
    the client**:
    `POST /api/{portal}/leads/{id}/email` (`EnquiryService::emailLead()`).
    It checks `LeadScope::canSee()` and answers 404 outside the scope, and
    is rate-limited to 20 a minute per user (`throttle:lead-emails`).
    - The email (`LeadReplyEmail`) is sent through `MailerInterface`
      **from the business's sender email**: `Business::leadEmail()`, which
      is the custom `lead_email` (shown as "Sender Email" in the UI), else
      the primary contact email. It's named after the business. No separate
      Reply-To is set, so the client's reply goes straight back there.
    - Management users' emails are sent from their own address (with their
      profile name).
    - `EnquiryService::senderAddress()` decides the address, and the Leads
      API sends it as `meta.sender`.
    - **Before using a real mail provider:** it will only deliver mail "from"
      domains it's allowed to send for (SPF/DKIM). Each business's sender
      domain has to be verified with that provider, or the provider has to
      be set up to relay for them.
  - **Status history** (`lead_status_changes`, `LeadStatusChange` entity,
    `LeadStatusChangesMapper`, `LeadHistoryService`): one row each time a
    lead's status is set. Rows are only ever added.
    - Each row has the status, the business the lead was with at the time,
      `changed_by` (→ users, SET NULL) and `portal_id`. Both are NULL for
      the public enquiry form.
    - It's recorded by `EnquiryService` on submit, assign and status
      changes. Saves that change nothing aren't recorded.
    - Shown at the bottom of the lead's details popup
      (`components/leads/LeadStatusHistory`). API
      `GET /api/{portal}/leads/{id}/history`, 404 outside `LeadScope`.
    - **Management** sees every row, with each person's profile name (else
      their email).
    - **Installers** see only the rows from while the lead was **theirs**
      (`LeadScope::limitedToBusiness()`), so never another business's time
      with it. Changes made in the Management portal show as **ICAAL**
      (`LeadScope::seesWhoMade()`).
    - Other labels: "Enquiry form"; "A removed user"; "Not recorded" for
      statuses set before history was kept (backfilled by the migration).
  - **Notes** (`lead_notes`, `LeadNote` entity, `LeadNotesMapper`,
    `LeadNoteService`): the installer business a lead is allocated to adds
    notes to it. Each note keeps the business that wrote it and its
    `author` (→ users, SET NULL). Up to 2000 characters.
    - Shown in the lead's details popup (`components/leads/LeadNotes`). The
      **Add note** button opens its own popup on top.
    - API: `GET /api/{portal}/leads/{id}/notes` (anyone who sees the lead,
      404 outside `LeadScope`) and `POST` with `{body}`, behind
      `portal.can:{slug},add-lead-notes` (`meta.canAddNotes`).
    - **Each business only ever sees its own notes**
      (`LeadScope::limitedToBusiness()`, as for status history): if the
      lead moves to another business, the new one sees none of the old
      one's notes. **Management reads every note** (with the business that
      wrote it) but can't add any.
    - Authors show by profile name, else email ("A removed user" once
      deleted; `ProfileService::displayName()`).
    - **Only a note's author can edit or delete it**:
      `PUT|DELETE /api/{portal}/leads/{id}/notes/{noteId}`, same ability.
      - A note on another lead, or another business's note, gives 404.
      - A colleague's note (even for their Admin) gives 403.
      - Each note carries `canManage` (true only on your own), so Edit and
        Delete only show there. Both open a popup, and Delete asks to
        confirm.
      - Delete is permanent.
      - `updated_at` is NULL until the first edit, and the popup marks
        edited notes.
      - Once the lead moves to another business, the author can't reach
        their note any more.
  - **Dashboard Leads card** (`components/leads/RecentLeadsCard`, on the left
    of both Home pages): the 10 newest leads the user may see (same API and
    scope, `?limit=10`), with name, home improvement, date and status, and a
    button to the Leads page. It's shown to every role.
  - **Dashboard layout** (`components/portal/PortalDashboard`, used by both
    Home pages): the installer's business card on top (when they have
    `view-own-business`), then Leads on the left and Users beside it, then
    the Sent Emails card (installers with a business) below them, full width
    (`.dashboard-below`). Without the Users card, Leads takes the full
    width (`.dashboard-grid-single`).
    In the Management portal, two more cards sit below them, side by side:
    - **Emails** (`components/mail/InboxEmailsCard`, left): the 10 newest
      emails in the local mail inbox (`GET /api/mail/inbox?limit=10`), each
      opening in the inbox (`/inbox?email={id}`), and a **View inbox**
      button. Shown only while the development inbox is enabled
      (`config.mailInboxEnabled`), to every Management role.
    - **Installers** (`components/businesses/InstallersCard`, right): the
      first 10 businesses by name (`GET /api/management/businesses?limit=10`)
      with type, primary contact, phone and address, and a **View all
      installers** button. Shown only with `manage-businesses`.
    - Either takes the full width on its own.
- **Dashboard Users card** (`components/users/RecentUsersCard`): the first
  10 **other** users alphabetically by email (never your own account:
  `?others=1`, `UserManagementScope::isSelf()`), with their portal and role
  (`utils/describeAccess`), and a **View all users** button.
  - It uses the Users page API (`GET /api/{portal}/users?limit=10&others=1`, the
    shared `LimitsResults` request trait, up to 50), so it lists exactly the
    users that page shows.
  - It's shown only to users whose permission in that portal grants
    `manage-users` (checked from the session's `abilities`). The API
    refuses everyone else with 403.
- **The installer's own business** (API `/api/installer/business`, no id in
  the URL: always `AuthService::ownBusiness()`):
  - `GET` needs `view-own-business` (every Installer role whose permission
    has a business). It returns every detail: name, type, primary contact
    name and email, phone, address, postcode, and the sender email
    (`customLeadEmail` / `leadEmail`).
  - `PUT` (the sender email, stored as `lead_email`) needs `manage-own-business`.
  - **Dashboard business card** (`components/businesses/OwnBusinessCard`,
    above the other cards on the installer Home page): all of those
    details, with a **Business Settings** button for admins.
  - **Business settings page** (`/installer/business`,
    `pages/installer/BusinessSettingsPage`, Installer (Super) Admins): the
    same details and an Edit popup for the sender email.
  - Both list the details with `components/businesses/BusinessDetails`, so
    they always match.
- **Sent emails** (`lead_emails`, `LeadEmail` entity, `LeadEmailsMapper`,
  `LeadEmailLogService`): the app's own record of every email sent to a
  lead's customer from the Leads page, whatever mail driver delivers it.
  Rows are only ever added.
  - Recorded by `EnquiryService::emailLead()` right after the mailer takes
    it, so a failed send isn't recorded. Each row has the lead, the business
    that sent it (NULL from Management), `sent_by` (→ users, SET NULL), the
    from and to addresses and names, the subject and the message written
    (without the greeting and signature).
  - **Dashboard Sent Emails card** (`components/businesses/SentEmailsCard`,
    below the Leads/Users cards on the installer Home page): the business's
    10 newest. Each shows who it went to, an extract of the message, the
    subject, who sent it and when.
  - API `GET /api/installer/business/emails?limit=10`, behind
    `view-own-business`, always the signed-in user's own business.
  - **Each business only ever sees the emails it sent.** It keeps them
    after a lead moves to another business, and the new business doesn't
    see them. Management's emails belong to no business, so no installer
    sees them.
  - Emails sent before the table existed weren't recorded.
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
  - `manage-businesses`: Management Super Admin or Admin (the Installers
    page: businesses and their users);
  - `manage-own-business`: Installer (Super) Admin whose permission has a
    business;
  - `allocate-leads`: anyone in the Management portal;
  - `manage-leads`: anyone in the Management portal (add, edit, delete leads);
  - `update-lead-status`: anyone in the Management portal (Rejected), or any
    Installer role whose permission has a business (In Progress, Won, Lost);
  - `add-lead-notes`: any Installer role whose permission has a business;
  - `view-own-business`: any Installer role whose permission has a business.

  Routes use them through `portal.can:{slug},{ability}`
  (`EnsurePortalAbility`). The session sends each portal's `abilities`, and
  Vue pages declare `meta.ability` (nav + router guard hide them). See rule 6.
- **User management** (`/{portal}/users`, shared `pages/portal/UsersPage`,
  API `/api/{portal}/users`, registered for every portal behind
  `portal.can:{slug},manage-users`). Which users a manager sees and may
  change is decided per record by `App\Auth\UserManagementScope`, built
  from the manager's permission in that portal (`AuthService::userManagementScope()`):
  - **Super Admin accounts are never shown** on the Users page, to anyone.
  - Management Super Admin: sees every other user (all managers and all
    installers), gives either portal and any business.
  - Management Admin: sees only users whose access is **Management only**,
    and only gives the Management portal. Installer users, and anyone who
    also has Installer access, are left to a Super Admin (404 by id, and a
    422 if an Installer portal is asked for). Saving a two-portal user from
    the one-portal form would take their Installer access away.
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
  - **Rows are clickable** (and keyboard-focusable), as on the Leads page.
    Each opens a read-only **profile popup**: picture, name, email, phone,
    portal and role, business and date added. It has **Edit user** and
    **Remove** for users the manager may change; those buttons also stay on
    the row.
    - Each listed user carries `profile` (`name`, `phone`, `avatarUrl`),
      loaded for the whole list in one query (`ProfilesMapper::findForUsers()`,
      on `ManagedUser`).
    - Pictures come from `GET /api/{portal}/users/{id}/avatar`
      (`UserService::avatarOf()`), behind the same `manage-users` ability.
      It returns 404 for users outside the manager's scope (another
      business's, Super Admins, removed users) or without a picture. It's
      served private and `nosniff` (`ServesPrivateFiles`, shared with
      `/api/profile/avatar`).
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

| Portal / role | Users page | Installers page (businesses and their users) | Business settings | Leads (see and email) | Assign leads | Update lead status | Lead notes |
|---|---|---|---|---|---|---|---|
| Management Super Admin | All users except Super Admins (managers and installers). Edits them all except themselves. | Yes: create, view, edit, delete (archive), restore; add, remove, disable and enable any business's users except themselves | No | All: add, edit, delete | Yes | Rejected | Read all |
| Management Admin | Management users only (not installers, not Super Admins). Edits them all except themselves. | Yes: as Super Admin, but not accounts that also have Management access | No | All: add, edit, delete | Yes | Rejected | Read all |
| Management Staff | No | No | No | All: add, edit, delete | Yes | Rejected | Read all |
| Installer Admin | Users of their own business, except Super Admins. Edits them all except themselves. | No | Their own business: see it and change the sender email | Only those assigned to their business | No | In Progress, Won, Lost (not once Rejected) | Add and read their business's; edit and delete their own |
| Installer Staff | No | No | See their own business (dashboard card), not change it | Only those assigned to their business | No | In Progress, Won, Lost (not once Rejected) | Add and read their business's; edit and delete their own |

Every role sees the dashboard's Leads card, filled with the leads they may see.
Those with the Users page also get the dashboard's Users card, with the same users.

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
- **Headings** on every page (`h1`–`h6`, popup titles and the header's app
  name) use **Helvetica** (`--font-heading`), bold, with **every word
  capitalised**. Write them in Title Case ("Business Settings", "Add A
  User"), and `text-transform: capitalize` covers data shown in them (e.g.
  a customer's name).
  - Never put an email address in a heading or popup title, because it
    would be capitalised. Put it in the description or body instead (as
    the Edit User popup does).
- **Information cards** (details rather than a list, e.g. the business
  card and Business Settings) lay their details out with `<dl class="detail-grid">`
  and one `<div>` per label/value pair. As many pairs sit side by side as
  fit (at least 13rem each), flowing onto more rows as the window narrows,
  down to one per row.
- **Dashboard cards** have a header row with the title and a button, and a
  3px accent-blue line just below it (`.dashboard-card-header`).
- **Every "Add …" and "Edit …" button opens a popup** (`<AppModal>`) holding
  the fields to fill in or change. No inline add/edit forms. The modal body is
  accent-coloured like `<FormSection>`, because it contains inputs.

## Folder structure

```
app/
├── Auth/                AuthenticatedUser (adapter), DoctrineUserProvider, UserAccount (user + portal permissions),
│                        AuthSession (signed-in UserAccount), PortalAccess (portal + role + business),
│                        UserManagementScope (who may see/change which users), ManagedUser (account + canManage + profile),
│                        BusinessMemberScope (which of a business's users a manager may change, Installers page),
│                        LeadScope (which enquiries a user sees as leads), LeadHistoryEntry (status change + who, as a viewer sees it),
│                        LeadNoteEntry (note + author name), LeadEmailEntry (sent email + who sent it)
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
│                        HomeImprovement, Enquiry, Customer, LeadStatus, Profile,
│                        LeadStatusChange, LeadNote, LeadEmail, PasswordResetToken, CaughtEmail
│   └── Concerns/        Shared entity traits: HasIntegerId, HasUuid, HasCreatedAt, HasUpdatedAt
├── Enums/               PortalType, RoleType, LeadStatusType (values = seeded row ids), Ability (what a permission allows)
├── Exceptions/          Domain exceptions that render their own JSON (FieldErrorException base)
├── Http/
│   ├── Controllers/Api/ Thin JSON controllers (Auth/: SessionController, PasswordResetController)
│   ├── Controllers/Concerns/ ResolvesLeadScope (the caller's LeadScope in the route's portal),
│   │                    ServesPrivateFiles (private, nosniff file responses, e.g. profile pictures)
│   ├── Middleware/      EnsurePortalAccess ("portal:management"), EnsurePortalAbility ("portal.can:management,manage-users"),
│   │                    EnsureMailInboxEnabled ("mail.inbox")
│   ├── Requests/        FormRequest validation (shape only — no DB rules): SaveUserRequest, SaveBusinessRequest, SaveLeadRequest, … + Concerns/PasswordRules, Concerns/EnquiryRules
│   └── Resources/       Entity → JSON (UserResource, UserAccountResource, AuthSessionResource, PortalPermissionResource, BusinessResource,
│                        LeadResource, HomeImprovementResource, …)
├── Files/               StoredFile + Drivers/LaravelDiskStorage (behind FileStorageInterface)
├── Mail/                Mailer (wrapper), MailMessage (with replyTo), MailAddress
│   ├── Drivers/         One class per mail transport
│   └── Messages/        One class per email (WelcomeEmail, UserInvitationEmail, PasswordResetEmail) + Concerns/
├── Mappers/             AbstractMapper + one mapper per entity (ONLY EntityManager users)
├── Providers/           Doctrine, DoctrineConsole, Mapper, Mail, Auth service providers
└── Services/            Business logic (AuthService, PasswordResetService, UserService, BusinessService, BusinessMemberService, EnquiryService,
                         ProfileService, LeadHistoryService, LeadNoteService, LeadEmailLogService, HomeImprovementService, MailInboxService)
config/doctrine.php      Connection, entity paths, dev mode, ignored tables, migrations
config/mailer.php        Active mail driver, driver registry, default sender
config/files.php         Active file storage driver, driver registry, disk
database/database.sqlite The app's data, committed so a clone starts with the same accounts, businesses and leads (see Gotchas)
database/migrations/     Doctrine migrations with descriptive names; run order set in config/doctrine.php → migration_order
resources/js/
├── api/                 httpClient.js (CSRF, 401 hook) + authApi, portalApi, usersApi,
│                        businessesApi, businessSettingsApi,
│                        enquiriesApi, leadsApi, profileApi, mailApi
├── components/          Reusable UI (AppModal popup, UserAvatar, FormSection, FormField [+ multiline], FormSelect, FormRadioGroup,
│                        AlertMessage, PageHeader, EmptyState)
│   ├── layout/          AppHeader, AppFooter, SideNav (portal pages + a Make An Enquiry link)
│   ├── portal/          Shared portal widgets (PortalWelcome, PortalDashboard: the Home page cards)
│   ├── profile/         ProfileModal (the nav cog: name, phone, picture)
│   ├── users/           UserFormFields (Add/Edit user popup fields), RecentUsersCard (dashboard Users card)
│   ├── businesses/      BusinessFormFields (Add/Edit business popup fields), BusinessDetails (every detail of a business),
│   │                    BusinessUsers (a business's users: Manage Users popup and Edit popup, Installers page),
│   │                    BusinessLeads (its leads in that popup), OwnBusinessCard and SentEmailsCard (installer dashboard),
│   │                    InstallersCard (Management dashboard)
│   ├── mail/            InboxEmailsCard (Management dashboard: the mail inbox's newest emails)
│   └── leads/           RecentLeadsCard (dashboard Leads card), LeadFormFields (Add/Edit lead popup), LeadStatusBadge, LeadStatusHistory and LeadNotes (details popup)
├── composables/         useAuth (shared session state), useRequest (loading/errors)
├── config.js            Runtime settings from <meta> tags (app name, inbox enabled)
├── layouts/             SimpleLayout (sign-in pages, inbox), PortalLayout (left nav)
├── pages/               auth/ (Login, ForgotPassword, ResetPassword), management/ (+ InstallersPage: businesses and their users), installer/ (+ BusinessSettingsPage),
│                        portal/ (LeadsPage, UsersPage: shared by portals), EnquiryPage (public), InboxPage
├── router/index.js      Routes + auth guard; PORTALS generates /{portal}/home, /leads and per-portal `pages` (meta.ability)
└── utils/               Pure helpers (formatDate, truncate, describeAccess)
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
  `json`, `integer`, `boolean`, `string` and `text` (each with an optional constant `default:`), `uuid`, `dateTime`, `createdAt`, `updatedAt`,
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
| 4 | `CreateManagementPermissionsTable` | Creates `management_permissions` (id, description), empty. Dropped again by `DropManagementPermissionsTable` |
| 5 | `RecreateUsersTableWithUuids` | Drops `users` (**deleting every user**) and `password_reset_tokens`; recreates `users` with UUID ids, email, password, `created_at`, `updated_at` / `deleted_at` (NULL by default) and `deleted` (bool, NOT NULL, default false); recreates `password_reset_tokens` with a UUID `user_id` |
| 6 | `CreateUserPermissionsTable` | Creates `user_permissions` (UUID id, `user_id` → users CASCADE, `portal_id` → portals RESTRICT, `role_id` → roles RESTRICT, unique per user + portal) |
| 7 | `CreateHomeImprovementsTable` | Creates `home_improvements` (id, improvement); seeds Solar (1), Boiler (2), Air Conditioning (3), Conservatory (4), Bathroom (5), Kitchen (6), General (7) |
| 8 | `CreateBusinessesTable` | Creates `businesses` (UUID id, business_name, primary_contact_name, primary_contact_email, phone, address, postcode, `type` → home_improvements RESTRICT; all required) |
| 9 | `AddBusinessToUserPermissions` | Adds nullable `business_id` → businesses RESTRICT to `user_permissions`. Not on `users`: rebuilding `users` on SQLite would cascade-delete permissions |
| 10 | `CreateEnquiriesTable` | Creates `enquiries` (id, name, email, phone, `home_improvement_id` → home_improvements RESTRICT, details nullable text, created_at) |
| 11 | `AddAvatarPathToUsers` | Adds nullable `avatar_path` to `users` (in place, no rebuild) |
| 12 | `AddLeadEmailToBusinesses` | Adds nullable `lead_email` to `businesses` (the "Sender Email" for emails to clients; NULL = use the primary contact email) |
| 13 | `AddReplyToToCaughtEmails` | Adds nullable `reply_to_address`, `reply_to_name` to `caught_emails` |
| 14 | `CreateProfilesTable` | Creates `profiles` (UUID v4 id; `user_id` → users CASCADE, unique; name, phone_number nullable; `portal_access` → portals, `role` → roles, `business` → businesses nullable, all RESTRICT; created_at). Fills one row per existing user from their first permission |
| 15 | `CreateCustomersTable` | Creates `customers` (UUID v4 id, name, email, phone; address and postcode nullable) |
| 16 | `CreateLeadStatusesTable` | Creates `lead_statuses` (id, description); seeds Unallocated (1), Allocated (2), In Progress (3), Won (4), Lost (5), Rejected (6) |
| 17 | `MoveEnquiryContactsToCustomers` | On `enquiries`: adds `customer_id` → customers, `status_id` → lead_statuses and nullable `business_id` → businesses (all RESTRICT). Turns each existing enquiry's name, email and phone into a customer and makes it Unallocated, then drops `name`, `email`, `phone`. `down()` copies the details back |
| 18 | `CreateLeadStatusChangesTable` | Creates `lead_status_changes` (id, created_at, `enquiry_id` → enquiries CASCADE, `status_id` → lead_statuses RESTRICT, nullable `business_id` → businesses RESTRICT, `changed_by` → users SET NULL, `portal_id` → portals RESTRICT). Backfills each existing enquiry with Unallocated at its `created_at`, plus its current status as of the migration if different |
| 19 | `DropManagementPermissionsTable` | Drops the unused, empty `management_permissions` (what a permission allows lives in `App\Enums\Ability`). `down()` recreates it as migration 4 did |
| 20 | `CreateLeadNotesTable` | Creates `lead_notes` (id, body text, created_at, `enquiry_id` → enquiries CASCADE, `business_id` → businesses RESTRICT, `author` → users SET NULL) |
| 21 | `AddUpdatedAtToLeadNotes` | Adds nullable `updated_at` to `lead_notes` (in place, no rebuild): when the author last edited the note |
| 22 | `CreateLeadEmailsTable` | Creates `lead_emails` (id, from/to addresses and names, subject, message text, created_at, `enquiry_id` → enquiries CASCADE, nullable `business_id` → businesses RESTRICT, `sent_by` → users SET NULL). Starts empty |
| 23 | `AddSourceToEnquiries` | Adds required text `source` to `enquiries` (default `'form/site'`, added in place with no rebuild) and backfills every existing enquiry with `'form/site'` |
| 24 | `AddArchivedToBusinesses` | Adds required bool `archived` (default false) and nullable `archived_at` to `businesses`, in place with no rebuild. Every existing business starts active |
| 25 | `MergeCustomersByEmail` | Data only: merges customers sharing an email (trimmed, any case) into the one with the newest enquiry, moves the others' enquiries to it and deletes them, then stores every email in lower case. `down()` changes nothing |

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

- **The SQLite file is committed and setup never replaces it.** `composer setup`
  only creates `database/database.sqlite` when it's missing, and
  `migrations:migrate` only runs migrations not yet recorded in its
  `doctrine_migration_versions`, so existing rows are kept. Tests never touch
  it: `phpunit.xml` points Doctrine at `:memory:`. Uploaded profile pictures
  live in `storage/app/private` (git-ignored), so they don't travel with it.
  Never add a migration that drops and recreates a table with data (like
  `RecreateUsersTableWithUuids` did) without a way to keep the rows.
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
    explanation, when a table pointing at it has rows that **actually
    reference it** (a non-NULL foreign key). Rows with an empty foreign
    key aren't touched by the rebuild, so rolling back an empty database,
    or one whose leads were never assigned, still works.
  - Adding a plain **nullable column** (no index, no foreign key) is done in
    place with `ALTER TABLE … ADD COLUMN`, with no rebuild: prefer that.
  - A **required column with a constant `default:`** is added in place too.
    Use that instead of nullable → fill → required when other tables point
    at the table (as `AddSourceToEnquiries` does), and still `UPDATE` the
    existing rows explicitly.
  - **Dropping a column always rebuilds the table**, so on SQLite a
    `down()` that drops one is refused while referencing rows exist. For
    example, `AddSourceToEnquiries` can't be rolled back while
    `lead_status_changes`, `lead_notes` or `lead_emails` have rows.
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
