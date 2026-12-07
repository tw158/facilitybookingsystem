# Facilities Booking System

Laravel 12 application for facility browsing, maintenance, booking and administration. The Git repository contains the Laravel app at its root.

## Requirements

- Windows with XAMPP Apache and MariaDB (tested with MariaDB 10.4; MySQL 8 is also supported by Laravel's MySQL driver).
- PHP 8.2 or newer, Composer 2, and a database created for this installation.
- PHP extensions: `ctype`, `curl`, `dom`/`xml`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, and `tokenizer`. Composer also needs ZIP support or an unzip tool.
- Node/npm are optional for this app's committed static CSS and JavaScript. The current Blade pages do not load a Vite bundle.

## First installation on Windows/XAMPP

Start Apache and **the intended MariaDB instance** in the XAMPP Control Panel. If port 3306 belongs to another MySQL installation, choose a free port for XAMPP MariaDB in `XAMPP\mysql\bin\my.ini` and use that same port in your `.env`. Do not change the other installation's port or point the app at an unrelated database.

```powershell
cd C:\xampp\htdocs
git clone https://github.com/tw158/facilitybookingsystem.git my-facility-app
cd .\my-facility-app
git switch integrated-system
```

Create a **new, empty database** in the chosen MariaDB instance using phpMyAdmin or its CLI. For example, after confirming your XAMPP instance is on 3307:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --protocol=TCP -h 127.0.0.1 -P 3307 -u root -e 'CREATE DATABASE facility_booking_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
```

If MariaDB uses a password, use its interactive `-p` option; do not put a password in the command line. Change the database name to a unique local name if needed. Never run this database creation command against an existing project database.

Run the setup script from the repository root. It detects this project's path under the selected XAMPP `htdocs`, creates `.env` and a secure app key only if missing, installs Composer dependencies, checks storage permissions and runs additive migrations. It does not reset tables or replace an existing key. An interrupted first installation can be rerun safely.

```powershell
.\setup-local.ps1 -XamppPath 'C:\xampp' -DbPort 3307 -DbName 'facility_booking_system' -SeedAdmin
```

Use `-PhpPath` and `-ComposerPath` if those tools are installed elsewhere. Use `-AppUrl` if the project is outside the selected `htdocs` directory. The script asks for the new administrator email and a hidden password when `-SeedAdmin` is used. It does not store or print that password. An existing administrator is never reset by the seeder. Register a Student account through `/register`; an administrator can assign the Lecturer role from user management.

If `.env` already exists, review its `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` yourself. The script deliberately leaves the file and its `APP_KEY` untouched. To generate a key manually on a **genuinely new** installation only, run `php artisan key:generate` after copying `.env.example`.

The script scopes `SESSION_COOKIE` and `SESSION_PATH` to the new app URL. If setting up manually, use a unique cookie name for each Laravel project on `localhost`, and set `SESSION_PATH` to the path portion of `APP_URL` (for example `/my-facility-app/public`). Keep CSRF middleware enabled.

## Existing checkout after the repository move

If you previously ran the app from the `facilitybookingsystem` subfolder, copy that folder's existing `.env` to the repository root **before** running setup here. Keep its `APP_KEY` and database settings. Update `APP_URL` and `SESSION_PATH` to the new root-level `/public` URL, and choose a unique `SESSION_COOKIE` for that URL. Then run `php artisan config:clear` and the root-level `setup-local.ps1`; migrations are additive. Install Composer dependencies at the new root. Do not generate a new key for an existing installation.

On a machine where XAMPP MariaDB listens only on the IPv6 loopback address, `DB_HOST=localhost` may work while `127.0.0.1` does not. Verify the intended MariaDB port before changing this machine-local `.env` setting.
## Module API configuration

The Facility module calls the Booking Schedule API through HTTP. By default its URL is derived from `APP_URL` plus `/api/bookings/schedule`, so it works with different folder names and localhost ports. If Booking runs separately, set `FACILITY_BOOKING_SCHEDULE_URL` and a matching `FACILITY_BOOKING_API_TOKEN` in `.env`. The `USER_API_*_TOKEN_HASH` variables configure separate module credentials. For the same Laravel installation, the code derives scoped local tokens from `APP_KEY`; leave those token settings empty. The Booking submission controller calls the Facility Information and Availability APIs over HTTP before its database transaction. The final check under a facility row lock remains authoritative.

Serve the app with Apache while using the local HTTP API. A single-worker `php artisan serve` process can deadlock when a request calls its own Booking API. If using `artisan serve`, run the API on a separate worker/server and configure its URL explicitly.

The Facility availability screen and API use `BookingSchedule`, implemented by `FacilityBookingClient`. The client translates the Booking API's `unitNumber`, `startTime`, `endTime`, and `bookingStatus` fields into Facility's internal schedule format. If the API fails or returns an unassigned unit, the screen does not offer that slot for booking. `FacilityApiClient` performs Booking's HTTP preflight using a separate booking-scoped bearer credential.

Both APIs require a UUID `requestID` query parameter and a bearer token. Responses use `status`, UTC `timeStamp`, `requestID`, `message`, and `data`. For example, `GET /api/facilities/1/availability?requestID=<uuid>&from=2026-12-14T09:00:00%2B08:00&to=2026-12-14T10:00:00%2B08:00&unitNumber=1` returns `data.facilityId`, `data.unitNumber`, `data.available`, and `data.reason`. `GET /api/bookings/schedule` takes `facilityId`, `from`, `to`, and `requestID`, and returns booking intervals with `unitNumber` and `bookingStatus`. Generate the bearer token through the application's existing module credential setup; do not place tokens in source control.

Facilities can have a sport classification, numbered reservable units, per-unit capacity, operating days/hours, 30- or 60-minute slots, amenities, and booking rules. Administrators can schedule a closure of a whole facility or a numbered unit, with a reason, and reopen it later. Existing maintenance records continue to block booking, although maintenance controls are hidden from the new Facility Management listing.

## SQL submission scripts

`database/sql/schema.sql` contains the complete MariaDB table structure and migration history; `database/sql/seed.sql` contains only four fictional sample facilities. Import them **only into a new disposable database**. The schema script creates and selects `facility_booking_system`; change the database name in both scripts before import if it could collide with an existing installation. Existing tables are never dropped by these scripts. Never run either script against a database containing real users or bookings. For ordinary project setup, prefer `php artisan migrate` and `php artisan db:seed` as described above. No user passwords or API tokens are included in the SQL scripts.

## Local password reset demonstration

This checkout already contains Laravel's `password_reset_tokens` table. The existing Apache URL in `APP_URL` is the correct base for reset links; do not change it to port 8091 unless a separate, compatible web server is actually serving this application there. For local demonstration only, set `MAIL_MAILER=log` in your machine-local `.env` (this installation already uses it), then run `php artisan config:clear`. The log mailer writes reset notifications to `storage/logs/laravel.log` with the current default logging channel. This is not a production mail delivery method.

Open `/login`, choose **Forgot Password?**, and submit a registered email. The page always gives the same confirmation for registered and unknown addresses. Find the latest reset notification in the local log and open its URL in a private browser session. Choose a new password, then sign in from the Login page. Keep the log and reset URL private; never commit either. Reset tokens expire after 60 minutes, can be used once, and are rate limited by IP and normalized email. If the browser URL has the wrong host or project path, correct `APP_URL` to the URL actually serving this installation and clear the config cache. Keep Apache available for the existing cross-module HTTP calls.

The reset email is plain text in the Laravel log. To print only the latest reset URL privately from the project root in PowerShell, run `.\show-reset-link.ps1`. The helper also warns that the URL may already be expired or used. Do not paste the link into a shared chat or screenshot. A reset invalidates other database-backed sessions for that user; after resetting, sign in again.

## Daily startup

Start Apache and the correct MariaDB instance in XAMPP, then run:

```powershell
cd C:\xampp\htdocs\my-facility-app
.\start-local.ps1 -XamppPath 'C:\xampp'
```

The script checks the existing key, dependencies, database migrations, storage write/rename/remove access and the login page, then opens the configured URL. It does not reinstall dependencies, regenerate keys or clear caches. Use `-NoBrowser` for a diagnostic check without opening a tab.

## Tests

```powershell
& 'C:\xampp\php\php.exe' vendor\bin\phpunit
& 'C:\xampp\php\php.exe' artisan migrate:status
```

The test suite uses in-memory SQLite according to `phpunit.xml`; it does not wipe the configured MariaDB database. The project has no required npm build step. If you intentionally change Vite assets, install Node/npm and run `npm install` followed by `npm run build`.

## Troubleshooting

- **Database refused / HTTP 500:** Check that the intended MariaDB process is listening on the `DB_PORT` in `.env`, and that `DB_DATABASE` exists on that instance. Another MySQL service may own port 3306 while XAMPP fails to start. Check `XAMPP\mysql\data\mysql_error.log`. Database-backed sessions make even the login page fail when the database is down.
- **MissingAppKeyException:** On a new installation, copy `.env.example` and run `php artisan key:generate` once. On an existing installation, restore the original key from your own backup; changing it invalidates encrypted data and sessions. If configuration was cached before `.env` changed, run `php artisan config:clear` once.
- **HTTP 419:** A form opened before a login, logout, session expiry, or cookie-setting change can contain an old CSRF token. Use the **Return to sign in** link (or enter the login URL in the address bar) to make a fresh GET request, then submit the new form. Do not use the browser's **Resubmit** option for the expired POST. Use the same host as `APP_URL` (`127.0.0.1` and `localhost` have separate cookies). If a fresh form still fails, clear cookies for only that host, check that cookies are enabled, and confirm `SESSION_COOKIE` is unique, `SESSION_PATH` covers both the login page and its POST URL, and the session database is reachable. Keep CSRF protection enabled.
- **Blade cache rename access denied:** Run `start-local.ps1 -NoBrowser` to test write, rename and delete access in `storage` and `bootstrap/cache`. Check the directory ACL, read-only attributes, Windows Defender history and concurrent PHP processes. Stop competing processes before retrying. `php artisan view:clear` removes only generated Blade views if a stale compiled file is locked. Do not grant `Everyone` full access or edit `vendor`.
- **No Composer:** Install Composer 2 and pass `-ComposerPath` if it is not on `PATH`. A clone does not include `vendor`.
- **Wrong folder URL:** The Laravel app is at the repository root. Set `APP_URL` to the repository path followed by `/public`, or pass the correct `-AppUrl` during first setup.

Never use `migrate:fresh`, `db:wipe`, or `key:generate` on an existing installation to fix a startup problem.
