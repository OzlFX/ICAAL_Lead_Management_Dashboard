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

### Try it out

1. Go to **Users** and add a user. This writes through `UsersMapper` → Doctrine → SQLite.
2. Go to **Mail inbox**. The welcome email sent through the mail wrapper is
   there, caught by the local mail catcher.

---

## Editor setup (VS Code)

The repo includes shared VS Code config in `.vscode/`:

- **Extensions**: open the folder and accept the "Install recommended
  extensions" prompt, or run `Extensions: Show Recommended Extensions`.
  The list is Intelephense, Vue (Official), Laravel, Laravel Pint, EditorConfig,
  PHPUnit test explorer and PHP Debug. Disable *PHP IntelliSense*
  (`zobo.php-intellisense`) for this workspace if you have it, as it duplicates
  Intelephense.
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
| Generate a migration after changing entities | `php artisan migrations:diff` |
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

---

## Troubleshooting

- **`could not find driver`**: enable `pdo_sqlite` and `sqlite3` in your
  `php.ini` (uncomment `extension=pdo_sqlite` and `extension=sqlite3`).
- **`No application encryption key has been specified`**: run `php artisan key:generate`.
- **`Vite manifest not found`**: run `npm run build`, or keep `npm run dev` running.
- **Reset the database:** delete `database/database.sqlite`, then run
  `php artisan migrations:migrate --no-interaction`.
- **Windows: Composer ignores `^` in a version you typed**: PowerShell and
  `composer.bat` strip it. Quote the constraint and use `~`
  (`composer require "vendor/pkg:~1.2"`), or edit `composer.json` directly.
- **Composer picks Symfony 7.4 instead of 8.x**: expected on PHP 8.4.0. The
  patched Symfony 8.1 releases need PHP 8.4.1+. Upgrade PHP and run
  `composer update` to move up.
