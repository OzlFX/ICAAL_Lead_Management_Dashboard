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
   portal has a left menu with **Home** and **Leads** (Leads is a placeholder
   for now).
3. A user can only open the portals they have access to. Visiting another one
   sends them back, and the API refuses it too. Users with access to both
   portals land on Management and get a button in the header to switch.

### Who can do what

| Portal / role | Users page | Businesses page |
|---|---|---|
| Management Super Admin | All users except Super Admins. Can edit them all except themselves. | Yes |
| Management Admin | All users except Super Admins. Can edit them all except themselves. | No |
| Management Staff | No | No |
| Installer Admin | Users of their own business (except Super Admins). Can edit them all except themselves. | No |
| Installer Staff | No | No |

The server enforces all of this. Pages and buttons are hidden for people
who can't use them, and the API refuses them too. Any user id outside your
scope is "not found". The same goes for leads:
- Management users see every enquiry.
- Installer users see only the enquiries that match their business's type.

Customers (still to come) will follow the same rules.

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

You can't edit or remove your own account, and nobody can give out the Super
Admin role from the page. Use `php artisan users:create` for that.

### Manage businesses (Management Super Admins)

Open **Businesses** (`/management/businesses`). **Add business** and **Edit**
open a popup with these fields, all required:
- business name;
- **type** (Solar, Boiler, Air Conditioning, Conservatory, Bathroom, Kitchen
  or General);
- primary contact name and email;
- phone;
- address and postcode.

Installer users are then assigned to a business on the Users page.

### Enquiries and leads

- **Enquiry form:** http://localhost:8000/enquiry is public, so no sign-in is
  needed. Visitors give their name, email and phone number, choose a home
  improvement from the dropdown, and can add up to 2000 characters of
  details. Each IP address can send 5 enquiries a minute.
- **Leads page:** every enquiry appears here (`/management/leads`,
  `/installer/leads`).
  - Management users see all of them.
  - Installer users see the enquiries whose home improvement matches their
    business's type. For example, a Solar business sees Solar enquiries.
- **Message column:** the start of the visitor's message (up to 55
  characters).
- **Opening a lead:** click a lead (anywhere on its row) to open a popup.
  - It shows the full details: name, email, phone, home improvement, when it
    was received, and the whole message.
  - Below them is a box to write the client an email.
  - The email is sent through the site (locally, it lands in
    http://localhost:8000/inbox).
  - When the client replies, the reply goes to the business: its primary
    contact email, or the address set on **Business settings**.
  - For Management users, replies go to their own email.

### Business settings (Installer Admins)

Open **Business settings** (`/installer/business`) to see your business and
choose the email address that clients' replies go to. **Edit email address**
opens a popup. Leave the field empty to use the primary contact email.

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
