# WEVA

## Run locally

The app uses native PHP and PDO; no Composer packages or framework are required.

- Replit preview: start the configured `Start application` workflow. It initializes the local SQLite schema before serving the app.
- Local PHP: `php database/migrate.php && php -S 0.0.0.0:5000 -t . server/router.php`
- French: `/fr/`
- English: `/en/`
- Separate administration demo: `/admin/login.php`
- Replit defaults to SQLite at `storage/weva.sqlite`. The file is ignored by Git and blocked from web access.

## Run on WampServer

1. Place the project folder at `C:\wamp64\www\weva`.
2. Start WampServer with PHP 8.0 or newer, PDO, and `pdo_mysql` enabled.
3. Open `http://localhost/weva/`; page and asset URLs detect the `/weva` folder automatically.
4. Create an empty MySQL database using `utf8mb4`. Copy `config/database.example.php` to `config/database.local.php` and enter the local database details there. That local file is ignored by Git and protected from web access.
5. From a terminal in the project folder, run `php database/migrate.php`; alternatively, import `database/schema.mysql.sql` into the selected database using phpMyAdmin.
6. URL rewriting is not required for page routes. Keep Apache overrides enabled and `mod_rewrite` active so private folders and dotfiles stay blocked. Internet access is needed for Bootstrap, Bootstrap Icons, and the web fonts loaded from CDNs.

Hostinger uses the same MySQL schema. Supply connection settings through environment variables or a server-only `config/database.local.php`; never commit real credentials.

New pages should keep their French and English copy together in the page file where practical. The current prototype still uses the shared `i18n/fr.php` and `i18n/en.php` dictionaries; migrate existing pages separately if requested.

The database foundation is ready, but the current screens still use fictional demonstration content. Forms, verification, payments, sign-in, publishing, and administrative actions are not yet connected to the database; those behaviors are in later tasks. Favorites and comparisons remain browser-only demo interactions. The admin pages are not linked from public navigation; their demo login is not an authentication or security boundary.

The service worker caches static assets only. It does not cache HTML pages, admin screens, form content, or personal data. Bootstrap 5, Bootstrap Icons, and the DM Sans / DM Serif Display fonts load from public CDNs; there are no project package installs.
