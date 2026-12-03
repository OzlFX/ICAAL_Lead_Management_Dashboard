# ICAAL Lead Management Dashboard

A project built for the ICAAL interview.

Laravel 13 + Vue 3, with **Doctrine ORM** over a **local SQLite database**
stored inside the project folder. No paid or external services are needed.
Outgoing mail goes through an app-owned wrapper. For now it is captured by a
**local mail catcher**, so nothing leaves your machine. Caught emails are
viewable at `/inbox`.

See [CLAUDE.md](CLAUDE.md) for the architecture rules (mappers, wrappers,
SOLID/DRY, PSR-12) and folder structure.

---

## Requirements

| Tool     | Version | Notes |
|----------|---------|-------|
| PHP      | 8.4+    | Extensions: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype` |
| Composer | 2.x     | https://getcomposer.org/download/ |
| Node.js  | 20.19+ (22+ recommended) | Includes npm |
| Git      | any     | |

Check what you have:

```powershell
php -v
```

```powershell
php -m
```

```powershell
composer --version
```

```powershell
node -v
```

> **No database server is needed.** SQLite is built into PHP, and the database is
> a single file at `database/database.sqlite`.

---

## Installation

### Option A: one command

```powershell
composer setup
```

This installs PHP and JS dependencies, creates `.env` from `.env.example`,
generates the app key, creates the SQLite file, runs the Doctrine migrations
and builds the frontend.

### Option B: step by step

1. **Install PHP dependencies**

   ```powershell
   composer install
   ```

2. **Create your environment file**

   ```powershell
   Copy-Item .env.example .env
   ```

   (macOS/Linux: `cp .env.example .env`)

3. **Generate the application key**

   ```powershell
   php artisan key:generate
   ```

4. **Create the SQLite database file**

   ```powershell
   New-Item -ItemType File database\database.sqlite
   ```

   (macOS/Linux: `touch database/database.sqlite`. PHP will also create it
   automatically on first connection.)

5. **Create the tables (Doctrine Migrations)**

   ```powershell
   php artisan migrations:migrate --no-interaction
   ```

6. **Install and build the frontend**

   ```powershell
   npm install
   ```

   ```powershell
   npm run build
   ```

---

## Running the app

**Development (PHP server + Vite hot reload together):**

```powershell
composer dev
```

Then open http://localhost:8000.

Or run them separately in two terminals:

```powershell
php artisan serve
```

```powershell
npm run dev
```

### Create a user

There's no public sign-up. Create accounts from the terminal:

```powershell
php artisan users:create
```

It asks for an email, a portal (**Management** or **Installer**), a role in
that portal (**Super Admin**, **Admin** or **Staff**) and a password, which is
hidden as you type. Passwords need at least 8 characters, with letters and
numbers. You can also pass the details as options:

```powershell
php artisan users:create --email=jane@example.com --portal=management --role=admin
```

Portal access is stored in the `user_permissions` table, one row per portal.
A user can have access to both portals.

### Sign in

1. Open http://localhost:8000. You'll land on the **sign-in** page.
2. Sign in with the email and password you just created. Management users are
   taken to `/management/home` and installers to `/installer/home`. Each
   portal has a left menu with **Home** and **Leads**.
3. A user can only open the portals they have access to. Visiting another one
   sends them back, and the API refuses it too. Users with access to both
   portals land on Management and get a button in the header to switch.

### Who can do what

| Portal / role | Users page | Installers page (businesses and their users) | Leads | Assign leads | Update lead status | Lead notes |
|---|---|---|---|---|---|---|
| Management Super Admin | All users except Super Admins (managers and installers). Can edit them all except themselves. | Yes: create, view, edit, delete (archive), restore; add, remove, disable and enable any business's users except themselves | All: add, edit, delete | Yes | Reject | Read all |
| Management Admin | Management users only (not installers, not Super Admins). Can edit them all except themselves. | Yes: as Super Admin, but not accounts that also have Management access | All: add, edit, delete | Yes | Reject | Read all |
| Management Staff | No | No | All: add, edit, delete | Yes | Reject | Read all |
| Installer Admin | Users of their own business (except Super Admins). Can edit them all except themselves. | No | Assigned to their business | No | In Progress, Won, Lost | Add and read their business's; edit and delete their own |
| Installer Staff | No | No | Assigned to their business | No | In Progress, Won, Lost | Add and read their business's; edit and delete their own |

The server enforces all of this. Pages and buttons are hidden for people
who can't use them, and the API refuses them too. Any user or lead id
outside your scope is "not found".

### Manage users

Open **Users** in the left menu (`/management/users` or `/installer/users`):

- **Add user** opens a popup. Enter the email, pick the portal (radio
  buttons) and a role (Admin or Staff), and for Installer users their
  business. They're emailed a link to choose their password (open
  http://localhost:8000/inbox locally).
- **Edit user** opens the same popup to change the email, portal, role or
  business.
- **Remove** stops the user signing in. Adding the same email again brings
  them back.
- **Click a user** (anywhere on their row) to see their profile in a popup:
  picture, name, email, phone, portal and role, business and when they were
  added. It also has **Edit user** and **Remove** for users you can change.
  Pictures are only shown to managers who can see that user.

A Management Admin only sees and manages Management users, and can only give
the Management portal. Installer users (and anyone with both portals) are
managed by a Management Super Admin or their business's own Installer Admin.

You can't edit or remove your own account, and nobody can give out the Super
Admin role from the page. Use `php artisan users:create` for that.

### Manage installers (Management Super Admins and Admins)

Open **Installers** (`/management/installers`; the old
`/management/businesses` address still works) to manage the installer
businesses and their users. Click a business to see all its details and
its users. **Add business** and **Edit** open a popup with these fields,
all required:
- business name;
- **type** (Solar, Boiler, Air Conditioning, Conservatory, Bathroom, Kitchen
  or General);
- primary contact name and email;
- phone;
- address and postcode.

**Delete** asks you to confirm, then **archives** the business:
- every lead assigned to it goes back to Unallocated, ready to assign again;
- every account connected only to it is archived, so it can no longer sign
  in. An account that also has Management access just loses the business.
- its leads keep their history, notes and sent emails.

The business then disappears from every list and choice.

**Archived businesses** lists the archived ones. **Restore** (after a
confirmation) brings one back on every list. Leads unassigned when it was
deleted stay where they are, and its accounts stay disabled until you
enable them from its users.

**A business's users** are listed in its details popup and below the fields
in its **Edit** popup, disabled ones included. Changes to users take effect
straight away; **Save changes** only saves the business's details.
- **Add user** opens a popup: choose a user from the list and a role
  (Admin or Staff). The list only has active accounts whose only access is
  the Installer portal and that aren't in a business yet. New installer
  accounts are created on the Users page.
- **Remove** (after a confirmation) takes them out of the business. An
  installer-only account keeps its Installer access with no business (it
  sees no leads), so it's back on the Add user list for any business.
- **Disable** (after a confirmation) stops the account signing in. **Enable**
  lets it back in with the same password.

Super Admin accounts aren't listed, and you can't change your own account
here. A Management Admin can't change an account that also has Management
access: that's left to a Management Super Admin.

The type is shown when assigning leads, but it doesn't decide which leads a
business sees: Management's assignment does.

### Enquiries and leads

- **Enquiry form:** http://localhost:8000/enquiry is public, so no sign-in is
  needed. Signed-in users can also open it with **Make An Enquiry** in the
  left menu.
  - Visitors give their name, email, phone number, address and postcode.
    These are saved as a new **customer**.
  - They choose a home improvement from the dropdown, and can add up to 2000
    characters of details.
  - Each IP address can send 5 enquiries a minute.
  - Each enquiry records where it came from in its **source**: `form/site`
    for this form (enquiries sent before this was added were set to it too).
- **Statuses:** every lead has one of Unallocated, Allocated, In Progress,
  Won, Lost or Rejected.
  - New leads are Unallocated.
  - Assigning a lead makes it Allocated; un-assigning makes it Unallocated
    again. Assigning it to the business it already has keeps its status.
  - The installer business it's assigned to moves it on with **Update
    status** on the Leads page: a popup to choose In Progress, Won or Lost.
    They can change it again later.
  - Management can reject any lead with **Reject** (it asks you to confirm).
    The lead stays with its business, marked Rejected, and the business
    can't change its status any more. To bring it back, assign it again.
- **Dashboard:** the Home page has a **Leads** card on the left with your 10
  newest leads and a **View all leads** button.
  - Installers with a business also get a card above it with all of their
    business's details (admins get a **Business Settings** button there).
  - If you can manage users, a **Users** card sits beside it with the first
    10 other users you can see (alphabetically, never yourself) and a **View all users** button.
  - Otherwise the Leads card takes the full width.
  - Installers with a business get a **Sent Emails** card below them: the 10
    newest emails their business sent to its leads' customers, with who
    they went to, the message, who sent it and when. Each business only
    sees its own (even after a lead moves to another business). Emails sent
    before this card was added weren't recorded.
- **Leads page:** `/management/leads` and `/installer/leads`.
  - Management users see every lead.
  - Installer users see only the leads assigned to their business.
  - Everyone can narrow the list with the **Status** and **Source**
    dropdowns above it (on their own or together). Installers only ever
    filter their own business's leads, and the Source list only offers
    sources their leads have. The choices stay in the address (e.g.
    `/installer/leads?status=won&source=form/site`), so reloading or
    sharing the link keeps them.
- **Adding, editing and deleting leads (Management, any role):**
  - **Add lead** (top of the page) opens a popup: the customer's name,
    email, phone, address and postcode, the home improvement, where the
    lead came from (**Source**, e.g. phone; existing sources are suggested),
    a message, and optionally the business to assign it to straight away.
  - **Edit** (on the row, or **Edit lead** in its popup) changes those
    details. Its status and business stay as they are.
  - **Delete** asks you to confirm, then deletes the lead **for good**,
    with its customer, status history, notes and the record of emails sent
    about it.
  - Installers can't add, edit or delete leads, or assign them.
- **Assigning (Management):** the **Assign** button at the end of a lead
  (or in its popup) opens a popup. Choose the installer business that
  should get it, another business to reassign it, or "Not assigned" to
  take it away. Only that business will see it.
- **Source column:** where the enquiry came from (e.g. `form/site`).
- **Message column:** the start of the visitor's message (up to 55
  characters).
- **Opening a lead:** click a lead (anywhere on its row) to open a popup.
  - It shows the full details: the customer's name, email, phone, address
    and postcode, the home improvement, status, when it was received, its source, and the
    whole message.
  - Under them is the lead's **status history**: each status it was given,
    when, and by whom.
    - Management sees all of it.
    - Installers only see the part from while the lead was theirs, never
      another business's time with it. Changes made by Management show as
      "ICAAL".
    - Leads that existed before history was kept show "Not recorded" for
      their status at that point.
  - **Notes:** installers can add notes to their leads with **Add note**
    (it opens a popup). Each business only sees its own notes, so if a lead
    moves to another business, the new one doesn't see the old one's.
    Management can read every note but not add any.
  - **Your own notes** get **Edit** and **Delete** buttons (each opens a
    popup). Nobody else can change them, not even your business's admin.
    Edited notes are marked "edited". Deleting is permanent.
  - Below them is a box to write the client an email.
  - The email is sent from the business's **Sender Email** (set on
    **Business Settings**; by default, its primary contact email), so the
    client's reply goes straight back there. Locally, it lands in
    http://localhost:8000/inbox.
  - Management users' emails are sent from their own email address.
  - With a real mail provider, each sender's domain will need to be verified
    with it before it will deliver these emails.

### Business Settings (Installer Admins)

Open **Business Settings** (`/installer/business`) to see all of your
business's details: name, type, primary contact, contact email, phone,
address, postcode, and **Sender Email**. **Edit sender email** opens a popup
to choose the address your emails to clients are sent from (their replies
come back to it). Leave the field empty to use the primary contact email.

### Your profile

The left menu shows who's signed in at the bottom. Click the **cog** to open
your profile (stored in the `profiles` table).
- **You can change:** your name and phone number (both optional), and your
  profile picture (add, change or remove; JPG, PNG or WebP, up to 2 MB).
- **Shown read-only:** your portal access, role and business, which an
  administrator sets on the Users page.
- Your email address can't be changed here.
- Your picture is stored privately, and nobody else can open it.

### Forgot password (local mail catcher)

1. On the sign-in page, click **Forgot password?**, enter the email and submit.
2. Nothing is really sent. Open http://localhost:8000/inbox to see the email.
3. Click **Reset password** in the email, choose a new password, and sign in.

Reset links expire after 60 minutes (`AUTH_PASSWORD_RESET_EXPIRE`), work once,
and stop working when a newer link is requested. The inbox is turned off
automatically when `APP_ENV=production`.

---

## Editor setup (VS Code)

The repo includes shared VS Code config in `.vscode/`:

- **Extensions**: open the folder and accept the "Install recommended
  extensions" prompt, or run `Extensions: Show Recommended Extensions`.
  The list is Intelephense, Vue (Official), Laravel, Laravel Pint, EditorConfig,
  PHPUnit test explorer and PHP Debug.
- **Disable *PHP IntelliSense*** (`zobo.php-intellisense`) for this workspace
  if you have it. It's also installed by the *PHP Extension Pack*
  (`xdebug.php-pack`). Its parser predates PHP 8.3, so it reports false
  `'=' expected` errors on typed class constants
  (`private const string X = …`), which are valid in the PHP 8.4 this project
  uses. Intelephense covers everything it did. Go to Extensions → *PHP
  IntelliSense* → **Disable (Workspace)**, then reload the window.
- **`jsconfig.json`** tells VS Code that `@/…` imports mean `resources/js/…`
  (the same alias as `vite.config.js`), so Vue files resolve imports and
  go-to-definition works.
- **Formatting**: PHP is formatted to PSR-12 with the project's Pint config on save.
- **Tasks** (`Terminal → Run Task…`): start the app, run tests, lint, Doctrine
  migrations and schema validation. `Ctrl+Shift+P → Tasks: Run Test Task` runs the tests.
- **Debugging**: `launch.json` has "Listen for Xdebug" and "Debug current
  PHPUnit test file". These need the Xdebug PHP extension
  (https://xdebug.org/wizard).

---

## Everyday commands

| Task | Command |
|------|---------|
| Run tests | `composer test` |
| Fix code style (PSR-12) | `composer lint` |
| Check code style | `composer lint:check` |
| Generate a migration after changing entities | `php artisan migrations:diff`, then rename it to what it does (e.g. `CreateLeadsTable`) and add it to the end of `migration_order` in `config/doctrine.php` before running it (see CLAUDE.md, "Migration naming and order") |
| Apply migrations | `php artisan migrations:migrate` |
| Migration status | `php artisan migrations:status` |
| Check entity mapping matches the database | `php artisan orm:validate-schema` |
| Build frontend for production | `npm run build` |

---

## Configuration

All settings live in `.env` (see `.env.example` for defaults).

| Variable | Default | Purpose |
|----------|---------|---------|
| `DOCTRINE_DATABASE_PATH` | `database/database.sqlite` | SQLite file (relative to project root), or `:memory:` |
| `DOCTRINE_DEV_MODE` | `true` | In-memory metadata cache; set `false` in production |
| `MAILER_DRIVER` | `local_catcher` | Which mail transport sits behind the mail wrapper |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | `no-reply@icaal.local` / app name | Default sender |
| `MAIL_INBOX_ENABLED` | on unless `APP_ENV=production` | Show the local mail inbox at `/inbox` |
| `AUTH_PASSWORD_RESET_EXPIRE` | `60` | Minutes a password reset link stays valid |
| `APP_URL` | `http://localhost:8000` | Base URL, used in links in emails sent from the command line |

---

## Troubleshooting

- **`could not find driver`**: enable `pdo_sqlite` and `sqlite3` in your
  `php.ini` (uncomment `extension=pdo_sqlite` and `extension=sqlite3`).
- **`No application encryption key has been specified`**: run `php artisan key:generate`.
- **`Vite manifest not found`**: run `npm run build`, or keep `npm run dev` running.
- **Reset the database:** delete `database/database.sqlite`, then run
  `php artisan migrations:migrate --no-interaction`. This also removes all users.
- **My users disappeared after migrating**: expected once. The
  `RecreateUsersTableWithUuids` migration replaces the `users` table (UUID ids,
  portal access moved to `user_permissions`), so earlier accounts are deleted.
  Create them again with `php artisan users:create`.
- **"CSRF token mismatch" (419)**: reload the page. The session cookie expired
  or was cleared.
- **"Too many attempts" (429)**: sign-in is limited to 5 tries a minute and
  reset requests to 3 a minute. Wait a minute.
- **Windows: Composer ignores `^` in a version you typed**: PowerShell and
  `composer.bat` strip it. Quote the constraint and use `~`
  (`composer require "vendor/pkg:~1.2"`), or edit `composer.json` directly.
- **Composer picks Symfony 7.4 instead of 8.x**: expected on PHP 8.4.0. The
  patched Symfony 8.1 releases need PHP 8.4.1+. Upgrade PHP and run
  `composer update` to move up.
