# Classy Pizza 786

Online ordering website and admin panel for Classy Pizza 786 (Calgary, AB).
Customers order for **pickup or delivery**, as a **guest or with an account**; staff manage everything from `/admin`.

**Stack:** Laravel 13 · Livewire 4 (Alpine bundled) · MySQL/MariaDB · Tailwind CSS 4 via Vite. No separate frontend framework, no CDNs.

---

## Quick start

```bash
composer install
npm install
cp .env.example .env          # then set DB_* and ADMIN_* values
php artisan key:generate
php artisan storage:link      # needed for images uploaded in the admin
php artisan migrate --seed    # creates tables, admin user, settings and the full menu
npm run build                 # or `npm run dev` while developing
php artisan serve             # http://127.0.0.1:8000
```

Local database (XAMPP): MariaDB on `127.0.0.1:3306`, database `classypizza786`, user `root`, no password.

Admin panel: `http://127.0.0.1:8000/admin`. The first admin account comes from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`.
Change the password after your first sign-in (Admin → My Profile).

Run the tests with `php artisan test` (they use an in-memory SQLite database).

---

## Project structure

| Path | What lives there |
| --- | --- |
| `app/Livewire/Store` | Storefront pages: Home, Menu, Checkout, OrderStatus, TrackOrder, Contact, plus the global CartDrawer, CartButton, ItemModal and NewsletterForm |
| `app/Livewire/Auth`, `app/Livewire/Account` | Customer sign-in, registration, password reset and the "My Account" page |
| `app/Livewire/Admin` | Admin panel: Dashboard, Orders, Customers, Menu items, Options & toppings, Categories, Offers, Coupons, Testimonials, Subscribers, Settings, Team, Profile |
| `app/Services` | `Cart` (session cart, always re-priced from the DB), `OrderPlacer`, `Settings` (cached key/value store settings), `StoreHours` (open/closed state and order time slots) |
| `app/Models`, `app/Enums/OrderStatus.php` | Eloquent models and the order status workflow |
| `resources/views/layouts` | `app` (storefront), `admin`, `admin-guest` |
| `resources/views/components` | Shared Blade components (`x-icon`, `x-logo`, `x-menu-card`, `x-page-hero`, `admin/*`) |
| `resources/css` | `theme.css` (shared design tokens), `app.css` (storefront), `admin.css` |
| `database/data/menu.json` | The restaurant menu (captured from classypizza786.com); imported by `MenuSeeder` |
| `public/images/menu` | Bundled menu photos; admin uploads go to `storage/app/public` |

## How ordering works

- Menu items have **sizes/variants** (each with a price) and optional **option groups** (toppings, wing flavours, combo pizza or pop choices) with min/max selection rules.
- The cart is stored in the session as IDs only; prices are always recalculated from the database.
- Checkout supports pickup or delivery, ASAP or a scheduled time (based on the opening hours in Settings), coupons, 5% GST and an optional delivery fee, minimum order and free-delivery threshold.
- Payment is taken at pickup or on delivery (cash or card). There is no online payment gateway.
- Each order gets a private tracking link (`/orders/CP-1001?token=…`). Customers can also look up an order at `/track` with their order number and phone.
- A confirmation email goes to the customer and the store. With `MAIL_MAILER=log`, emails are written to `storage/logs/laravel.log`; configure SMTP in `.env` to send them for real.

## Roles

- **admin**: everything, including Store Settings and Team.
- **staff**: orders, customers, menu and marketing. No settings, team management or order deletion.
- **customer**: storefront account only.

## Deployment (Hostinger, automatic)

Every push to `main` runs `.github/workflows/deploy.yml`:

1. **Tests** — Composer + npm install, Vite build, `php artisan test`.
2. **Deploy** (only if tests pass) — builds production `vendor/` and assets, uploads a
   release over SSH, then `deploy/remote-deploy.sh` links the shared `.env` and
   `storage/`, runs `migrate --force`, caches config/routes/views and atomically
   switches `current` to the new release. The last 5 releases are kept.

Pull requests run the tests only.

Server layout (`~/domains/classypizza786.ca/`):

| Path | Purpose |
| --- | --- |
| `public_html` → `app/current/public` | Web root (symlink) |
| `app/current` → `app/releases/<id>` | Live release |
| `app/shared/.env` | Production config — edit here, never committed |
| `app/shared/storage/` | Uploads, logs, sessions (persist across deploys) |

The server CLI PHP is 8.2, so always use `/opt/alt/php83/usr/bin/php artisan …`.

**Rollback:** `ln -sfn ~/domains/classypizza786.ca/app/releases/<previous-id> ~/domains/classypizza786.ca/app/current`

GitHub secrets used: `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY` (deploy-only key), `SSH_KNOWN_HOSTS`.
You can also trigger a deploy manually from **Actions → Test & Deploy → Run workflow**.
