# P00 environment discovery

Observed 2026-12-10. Theme root is the repository root `wp-content/themes/poustaTheme`; WordPress root is `wp5`, under the WAMP web root. No parent Git repository was found. Existing active theme: ipsum 1.0. Do not overwrite or activate an incomplete theme.

- Windows 11 build 26300; PowerShell 7.6.9; Git 2.53.0.windows.1.
- Local WAMP Apache vhost: localhost, document root WAMP `www`. Running httpd and mysqld processes observed. `http://localhost/wp5/` HTTP 200; `/wp5/wp-admin/` HTTP 302; `/wp5/wp-json/` HTTP 200. No browser-authentication or checkout performed.
- PHP CLI 8.2.29, WAMP php.ini, WP-CLI 2.12.0; php -m reported curl, dom, gd, intl, mbstring, mysqli, openssl, PDO MySQL and zip. Apache 2.4.65 configuration points to the PHP 8.2.29 Apache module and the Apache bin php.ini; live web PHP version was not independently exposed or verified. CLI warns that Xdebug cannot open its configured log in the restricted session.
- `wp --path=<wp-root> core version`: 7.2. Home and site URL: `http://localhost/wp5`. Locale fa_IR. Permalinks `/%year%/%monthnum%/%day%/%postname%/`.
- MySQL `SELECT VERSION()` using WAMP mysql client: 8.4.7; direct read succeeded. `wp db check` without mysql client on PATH failed and was not repeated; do not claim full database health.
- WooCommerce 10.5.2 active; Persian WooCommerce 10.0.7 and Persian WooCommerce SMS 7.3.3 active. Akismet 5.7.2 and Hello 1.7.2 inactive. Currency IRR; HPOS option yes; cart page ID 9; checkout page ID 10. Payment/shipping providers and configurations not verified. An option-name-only search returned no matches and is not evidence that none are configured. A combined WP-CLI eval returned a WordPress critical error; cause not established.
- Node 24.13.1, npm 11.8.0, Python 3.12.10, uv 0.11.7 (available outside restricted sandbox), Spec Kit 1.3.1. Composer, gh, PHPStan and phpcs absent from PATH at discovery. Separate tool verification is in toolchain.md.

Reproduce with `wp --path=<wp-root> core version`, `wp --path=<wp-root> plugin list`, `wp --path=<wp-root> theme list`, and `wp --path=<wp-root> option get <option>`. Do not print wp-config, database credentials, secrets, customer data or full gateway settings.
