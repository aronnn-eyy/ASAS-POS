# ASAS POS: F&B + Retail Point of Sale (native PHP + MySQL)

By ASAS Development (Aron Service and Support Development).

## Folder layout

```
pos/
├── .htaccess          Root guard: routes the browser to /public, refuses everything else
├── index.php          Fallback redirect to /public/ (only used if mod_rewrite is off)
├── public/            THE ONLY WEB-FACING FOLDER
│   ├── *.php          Pages (login, pos, products, orders, reports, users, settings, security...)
│   ├── media.php      Serves product photos (signed-in staff only)
│   ├── install.php    One-time installer (locks itself, then delete it)
│   └── assets/        css, js, img (scripts can't run from here)
├── app/               PRIVATE: config.php, bootstrap.php, guard.php (security layer), views/
├── database/          PRIVATE: schema.sql
└── storage/           PRIVATE: runtime data
    ├── uploads/       product photos (never linked directly)
    ├── logs/          security.log (audit trail) and php-errors.log
    └── quarantine/    suspicious files moved out of uploads
```

## Install on XAMPP
1. Copy this folder to `C:\xampp\htdocs\pos` (any folder name works).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/pos/install.php` and click **Create database**. The installer locks itself when it finishes.
4. Delete `public/install.php`, then sign in at `http://localhost/pos/`.

Database settings are in `app/config.php` (XAMPP defaults: root, no password, database `asas_pos`).
If `http://localhost/pos/` ever shows a redirect to `/pos/public/`, mod_rewrite is off; the app still works and the private folders stay blocked.

## Upgrading from the old flat layout
- Copy your existing `config.php` values into `app/config.php`.
- Move any photos from the old `uploads/` folder into `storage/uploads/`. Photos are now served through `media.php`.
- Open **Security** (admin) and run **Repair folder guards**, then check the live exposure test.

## Starter accounts (change them under Staff)
| Role    | Username | Password   |
|---------|----------|------------|
| Admin   | admin    | admin123   |
| Manager | manager  | manager123 |
| Cashier | cashier  | cashier123 |

## What's inside
- **Register** (`pos.php`): product grid, category chips, search and barcode scan (Enter), dine-in / takeaway / walk-in, table picker, discounts (% or amount), tax (inclusive or exclusive), cash / card / e-wallet, change calculator, hold and resume orders, printable 80 mm receipt. Shortcuts: F2 search, F9 charge.
- **Main / sub categories**: a main category is a chip on the register; its own items show on top under "Main Dish", and each sub category appears under them as a divider line plus tiles (e.g. Beverages > "Different flavor of coffee"); a sub category can be linked to one item (Caffe Latte, Milk Tea) so it shows only while that item is selected. Manage them under Products > Categories. Existing stores can import `database/sample-subcategories.sql` (safe to run twice) to get the sample panels.
- **Dashboard**: today's sales, orders, average order, items sold, margin, 7-day chart, best sellers, low stock.
- **Products**: add/edit with SKU, barcode, cost, stock tracking, emoji or photo; categories.
- **Transaction History** (on the Register): Date Ordered, Date Transacted and payment method per sale; filter by status, date and payment type; totals per payment type; CSV export of transactions or items sold (admin/manager).
- **Orders**: filter by date/status, reprint receipts, void (returns stock).
- **Reports**: date range, top products, categories, payment mix, daily sales, CSV export.
- **Staff** (admin) and **Settings** (store info, business type F&B / retail / both, currency, tax, tables, receipt footer).
- **Security** (admin): folder-guard status, live exposure test, photo-storage cleanup, audit log.

## Install as an app (PWA)
ASAS POS is an installable Progressive Web App. The ASAS logo is the app icon and the icon of every shortcut.
- **Install:** open the sign-in page in Chrome / Edge / Brave and press **Install ASAS POS** (top-left), or use the browser's install icon in the address bar. On iPhone/iPad: Share > Add to Home Screen. Right-click / long-press the app icon for shortcuts: Register, Orders, Dashboard, Reports.
- **Needs** `http://localhost/...` or **HTTPS**. A plain `http://192.168.x.x` address cannot install or run the service worker; use HTTPS for till tablets on the LAN.
- **Offline behaviour:** app files load instantly from the device cache. Pages, prices, stock and sales always come live from the POS server and are never stored on the device (so a signed-out till shows nothing private). If the server is unreachable you get a branded offline screen that reconnects by itself, and a banner appears on signed-in pages.
- **Updates:** a new version waits until staff press **Update** (never reloads mid-sale). When you change `public/sw.js` or any precached file, bump `VERSION` in `public/sw.js`.
- **Settings > App (PWA)** (admin): install status, offline-engine version, connection, keep-screen-awake, clear cache, check for updates.
- Files: `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, `public/assets/js/{pwa,pwa-settings,offline}.js`, `public/assets/img/icons/`.

## Security layer
**Folders and files**
- Only `public/` is web-facing. `app/`, `database/` and `storage/` are blocked twice: by the root `.htaccess` rewrite rules and by a deny-all `.htaccess` inside each folder. Each also holds a blank `index.html`, and PHP files in `app/` refuse to run if requested directly.
- Directory listing is off everywhere. Dotfiles, dumps, logs, backups and scripts inside `assets/` are never served.
- Product photos live in `storage/uploads/` and are only reachable through `media.php`: signed-in staff, strict file-name pattern, path-traversal checks, fixed content types, `nosniff`, a sandboxing CSP and ETag caching.
- Uploads are checked by real file type and size, limited to 16 megapixels, renamed to random names, then decoded and re-encoded with GD (strips metadata and anything hidden after the image data) and capped at 1600 px. Replacing a photo deletes the old file.
- The folder guards re-create themselves if a guard file is deleted (checked hourly per session, or on demand from the Security page).
- The installer locks itself via `storage/installed.lock` and shows no technical errors to remote visitors.

**Sessions and requests**
- Cookies are HttpOnly, SameSite=Lax (and Secure over HTTPS); staff are signed out after 8 idle hours (`session_idle` in `app/config.php`).
- Security headers on every response, including a nonce-based Content-Security-Policy, frame protection and no-store caching of signed-in pages.
- PHP and database errors go to `storage/logs/`, not the screen. Set `'debug' => true` in `app/config.php` while developing.
- `storage/logs/security.log` records sign-ins (ok/failed), sign-outs, forbidden pages, CSRF failures, upload rejections and file clean-ups.

**Already in place from before:** hashed passwords, CSRF tokens on every form and API call, prepared SQL statements, server-side price and total recalculation.

**For a public server:** point the virtual host's DocumentRoot at `public/`, serve over HTTPS, create a dedicated database user instead of root, change the starter passwords, and delete `public/install.php`.
