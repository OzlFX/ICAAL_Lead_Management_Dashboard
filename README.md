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

SQLite is built into PHP, and the database is a single file at `database/database.sqlite`.

---

## Installation

### Option A: one command

composer setup

This will install PHP and JS dependencies, creates `.env` from `.env.example`,
generates the app key, creates the SQLite file, runs the Doctrine migrations
and builds the frontend.

### Option B: step by step

1. **Install PHP dependencies**
   composer install

2. **Create your environment file**
   Copy-Item .env.example .env (macOS/Linux: `cp .env.example .env`)

3. **Generate the application key**
   php artisan key:generate

4. **Create the SQLite database file**
   New-Item -ItemType File database\database.sqlite (macOS/Linux: `touch database/database.sqlite`. PHP will also create it
   automatically on first connection.)

5. **Create the tables (Doctrine Migrations)**
   php artisan migrations:migrate --no-interaction

6. **Install and build the frontend**
   npm install
   npm run build

---

## Running the app

**Development (PHP server + Vite hot reload together):**
composer dev

Hosted at http://localhost:8000.

## Sign in

1. Go to http://localhost:8000. You'll be redirected to the sign-in.
2. Sign in with the email and password, new accounts or password reset can go through forgot password or the /inbox page to set their new password.
3. A user can only open the portals they have access to. Attempting to visit the other portal will redirect them to the portal they have access to.

## Accounts currently available

Ozlatus@gmail.com: Super Admin, Management Portal, can manage all Users for either portal.
test_management_admin@icaal.com: Admin, Management Portal.
test_management_staff@icaal.com: Staff, Management Portal.
test_installer_admin@icaal.com: Admin, Installer Portal.
test_installer_staff@icaal.com: Staff, Installer Portal.

Password for each account here is: password123 (I know, very secure).

## Submitting a Test Lead

1. Navigate to the /enquiry page either via the link on the portal or in the address bar.
2. Enter the information as requested on the page, selecting a 'home improvement' from the dropdown and any additional information and/or requests.
3. Submit the Enquiry, which will then create a new customer if their email does not exist within the system and create a new, unassigned lead.
4. Leads contain the customer information as well as ticket information provided on submit.
5. Managers can then assign and edit leads that enter the system.

## Current Protections

1. Honeypot website field, which is invisible to users - when filled in skips validation, does not submit and sends a thank you.
2. Rate limit: 5 submissions a minute per IP address (throttle:enquiries, AppServiceProvider).
3. Validation - every field has a length limit (details up to 2000 characters), the phone number must look like one, and the home improvement must exist. Oversized or malformed input gets 422.
4. No returned stored data - the response is only a thank-you message, thus it can't be used to read leads or customers.
5. No email is sent on submission, so it can't be used to bomb someone's inbox.
6. Output is escaped - Vue escapes the values it shows, so script typed into a field is shown as text and not run.
6. Basic CSRF and SQL injection protection - prevents malicious attacks and attempts to brute force access by adding or changing Users.

## Additional Protections

1. CAPTCHAs would be a valid addition to help prevent bot attempts.

## Key Decisions

1. Dashboard cards displaying most recents for each system with option to view all - provides context as to what the User can see and gives basic information about the most recents so they don't need to go digging if not needed.
2. Navigation Menu - Ease of navigation for all areas of the site without the need to provide context.
3. Current Signed In User in Navigation Menu - email and profile details editing (separate from User details for more indepth separation later).
4. Local Mailer to simulate email handling.
5. Claude Code development first with Opus 5.5 on High - this is to help prepare me for the role as a whole, allowing me to break down the requirements and create prompts for different stages of development e.g. Authentication.
6. Pop-up Menus - I personally like the idea of pop up menus with additional information as it reduces clutter on the page which helps improve the site UX.
7. Colour scheme - Tried to replicate the ICAAL colours for consistency.
8. Existing customers - No need to replicate emails if they are already in the system which helps reduce the unnecessary database clutter.
9. Archiving - Users and businesses/installers are soft deleted instead for consistent logging of data and future reactivation if needed.
10. SOLID and DRY with PSR-12 - these are guiding principles I have enforced as part of the codebase as it allows for better readability and code extension without the need to rewrite methods unless absolutely necessary.

## Assumptions

1. Two separate portals for each User Type, rather than a single portal with different access and visibility levels - how I interperated it from the brief.
2. Dashboard having navigation to the different sections to be additional details as to not be an empty page with only links or buttons - logically made sense from a basic UX design standpoint and from a 'testing your skills' standpoint.
3. Managers can only see and create users for the management portal and not for the installer portal but can assign unassigned users on the installer portal to a business - hense the need for the Super Admin since that is how I interperated it from the brief.
4. Service is a set list (Solar, Conservatory, etc.) which can be picked from and not typed by a customer - made sense from the idea of testing my skills.

## Next Time

Split the enquiry's address fields into multiple inputs and store separately for later usage to allow for better scalability; this was not done due to it being a low priority. I would also split the project into feature sections for multiple agents to work on, I am not too familiar with how this works currently but I am slowly getting to grips with AI in coding; with this I would also be looking at better security for the site too with more time as it is just a basic honeypot and XSRF token. Additionally, I would be looking to make the UI more uniform and consistent, as the cards will change size and cause other elements to shift and change.

## Time Spent

Roughly 6.5 hours over the span of 3 days.
