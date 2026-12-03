# WEVA

## Run locally

The app uses native PHP and PDO; no Composer packages or framework are required.

- Replit preview: start the configured `Start application` workflow. It initializes the local SQLite schema before serving the app.
- Local PHP: `php database/migrate.php && php -S 0.0.0.0:5000 -t . server/router.php`
- French: `/fr/`
- English: `/en/`
- Separate administrator workspace: `/admin/login.php`
- The administrator workspace uses `/admin/fr/` and `/admin/en/`; only active administrator accounts can open it.
- Run the isolated database tests with `php tests/admin.test.php`, `php tests/billing.test.php`, and `php tests/deployment.test.php`. They use temporary SQLite databases by default.
- For MySQL compatibility tests, set `WEVA_TEST_DB_DRIVER=mysql` and configure the existing database variables for a disposable database named `weva_billing_test`; the tests refuse any other database name.
- Replit defaults to SQLite at `storage/weva.sqlite`. Outside Replit, MySQL is the default so a missing production config fails instead of creating a SQLite database. The Replit file is ignored by Git and blocked from web access.

## Run on WampServer

1. Place the project folder at `C:\wamp64\www\weva`.
2. Start WampServer with PHP 8.0 or newer, PDO, and `pdo_mysql` enabled.
3. Open `http://localhost/weva/`; page and asset URLs detect the `/weva` folder automatically.
4. Create an empty MySQL database using `utf8mb4`. Copy `config/database.example.php` to `config/database.local.php` and enter the local database details there. That local file is ignored by Git and protected from web access.
5. From a terminal in the project folder, run `php database/migrate.php`; alternatively, import `database/schema.mysql.sql` into the selected database using phpMyAdmin.
6. URL rewriting is not required for page routes. Keep Apache overrides enabled and `mod_rewrite` active so private folders and dotfiles stay blocked. Internet access is needed for Bootstrap, Bootstrap Icons, and the web fonts loaded from CDNs.
7. Create the first administrator from a private terminal with `php database/create-admin.php`; the password is entered without being written into the project or command history. Admin accounts cannot be registered from the public site.

Hostinger uses the same MySQL schema. Supply connection settings through environment variables or a server-only `config/database.local.php`; never commit real credentials. Set `storage_path` there to an absolute uploads directory outside `public_html` when available. See `HOSTINGER_DEPLOYMENT.md` for the shared-host checklist; it is preparation only, not a completed Hostinger preproduction or deployment.

## Accounts

- Public registration is limited to users, property owners, and agents. Login accepts a phone number or email and sends each role to its own protected area.
- Admin pages require an active admin session. Create admins only with the private CLI command above.
- Passwords are hashed, auth forms use CSRF tokens, and sessions use strict, HTTP-only cookies with role checks on every protected page.
- Password reset tokens are one-use and expire after one hour. No SMS or email is sent unless `config/password-reset.local.php` defines a sender callback; start from `config/password-reset.example.php` after choosing a delivery method.

New pages should keep their French and English copy together in the page file where practical. The current prototype still uses the shared `i18n/fr.php` and `i18n/en.php` dictionaries; migrate existing pages separately if requested.

Accounts, listings, favorites, comparison sets, contact requests, status history, and in-app notifications use the configured database. Owners and agents can create, edit, publish, hide, mark rented, and remove listings; public search and comparison use published, available records. Listing photos and supporting documents are stored under private storage, and only an administrator’s approval enables the verified-property badge. The administrator workspace reads live accounts, listings, requests, wallet transactions, and category settings. Administrators can review property documents, suspend or reactivate public accounts, and review the audit history; sensitive changes are checked server-side, revoke old sessions when needed, and are written to `admin_logs`. Private documents are served through an access-checked endpoint. A visitor’s unsynced favorite or comparison choices stay in that browser and merge into the account after sign-in. Contact requests do not create internal messages; a requester’s WhatsApp number is disclosed only after acceptance and explicit sharing. WEVA credit debits, pricing rules, and automatic refunds are stored in the database. External payment providers and top-ups are not enabled until one is selected. Admin pages are not linked from public navigation.

## WEVA credit and refunds

- The first accepted contact for each listing is free. Individual and group rates are editable in the administrator’s settings.
- Group rates use the number of requests accepted together for one listing. Acceptance and wallet debit are one transaction; an insufficient balance leaves every selected request pending.
- Paid contacts are refunded to the listing owner’s WEVA wallet when the requester has not shared a number by the configured deadline. Sharing before expiry prevents the refund.
- Authenticated page loads process due refunds opportunistically. For reliable processing without site traffic, schedule `php /path/to/project/database/refund-expired-requests.php` as a command-line job about every five minutes. The script refuses web requests.
- The wallet and transaction ledger are available to owners and agents; administrators can review real request charges and refunds. No external payment method or provider is shown as active.

The service worker caches static assets only. It does not cache HTML pages, admin screens, form content, or personal data. Bootstrap 5, Bootstrap Icons, and the DM Sans / DM Serif Display fonts load from public CDNs; there are no project package installs.
