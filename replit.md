# WEVA frontend prototype

## Run locally

The project uses native PHP templates and does not require Composer, Node.js, SQLite, or a database for this frontend phase.

- Replit preview: start the configured `Start application` workflow.
- Local PHP: `php -S 0.0.0.0:5000`
- French: `/fr/`
- English: `/en/`
- Separate administration demo: `/admin/login.php`

## Run on WampServer

1. Place the project folder at `C:\wamp64\www\weva`.
2. Start WampServer and use PHP 8.0 or newer with Apache.
3. Open `http://localhost/weva/`; page and asset URLs detect the `/weva` folder automatically.
4. MySQL is not needed for this frontend-only version. Internet access is needed for Bootstrap, Bootstrap Icons, and the web fonts loaded from CDNs.
5. URL rewriting is not required. If Apache rejects `.htaccess`, enable overrides for the WampServer `www` directory and restart Apache.

New pages should keep their French and English copy together in the page file where practical. The current prototype still uses the shared `i18n/fr.php` and `i18n/en.php` dictionaries; migrate existing pages separately if requested.

The pages use fictional demonstration content. Forms, verification, payments, sign-in, publishing, and administrative actions are presentation-only and do not save or send data. Favorites and comparison selections are stored only in the current browser's local storage for demo interactions. The admin pages are not linked from the public navigation and live under `/admin/`, but this frontend-only login is not an authentication or security boundary; server-side access control must be added with the backend.

The service worker caches static assets only. It does not cache HTML pages, admin screens, form content, or personal data. Bootstrap 5, Bootstrap Icons, and the DM Sans / DM Serif Display fonts load from public CDNs; there are no project package installs.
