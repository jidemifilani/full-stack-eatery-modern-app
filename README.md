# Akure Delight Eatery — Full-Stack Restaurant Platform

A full-stack restaurant ordering and management platform for an eatery in Akure, Nigeria. Customers browse the menu, order for delivery/pickup/dine-in, pay online, track deliveries live, and earn loyalty points. Staff run the kitchen, manage inventory, and configure the whole site from an admin dashboard.

The active application is a **Node.js / Express / EJS** app. A legacy **PHP** implementation of the same site is also kept in the repo (see [Legacy PHP version](#legacy-php-version) below).

---

## Features

### Customer-facing site
- Menu browsing by category, with add-ons per item
- Cart, checkout, and **Paystack** online payments (card/transfer)
- Delivery, pickup, and dine-in ordering
- Order tracking by order number (`/track-order`)
- **Live delivery tracking** — a driver's phone streams GPS coordinates to a map the customer can watch in real time
- Account system: register/login, order history (`/my-orders`), favourites (`/my-favourites`)
- **Loyalty / rewards program** — earn points on orders, redeem points for discounts at checkout (`/my-rewards`)
- Table reservations
- Customer reviews
- Contact form
- Installable **PWA** (web app manifest + service worker)

### Admin dashboard (`/admin`)
- Menu & category management (CRUD, images, add-ons)
- Order management with detailed order view/status updates
- Inventory tracking, with stock reset
- Table reservations management
- Customer reviews moderation
- Sales **reports** with CSV export
- **QR code generator** — per-table QR codes scoped to menu categories, for dine-in/contactless ordering
- Kitchen staff (chef) account management
- Site settings: branding/logo, Paystack keys, delivery fee & minimum order, delivery areas

### Kitchen / chef portal (`/chef`)
- Dedicated login for kitchen staff
- Live dashboard of pending-payment and active orders
- Order status workflow: `confirmed → preparing → ready`
- Printable order invoices

---

## Tech stack

| Layer | Technology |
|---|---|
| Runtime | Node.js ≥ 18 |
| Web framework | Express 4 |
| Templating | EJS |
| Database | MySQL (via `mysql2`) |
| Sessions | `express-session` + `connect-flash` |
| Security headers | `helmet` (CSP, frameguard, referrer policy, permissions policy) |
| Auth hashing | `bcryptjs` |
| File uploads | `multer` |
| Email | `nodemailer` |
| QR codes | `qrcode` |
| Payments | Paystack (checkout widget + server-side verification) |
| Maps | OpenStreetMap tiles (driver tracking) |

---

## Project structure

```
app.js                     Express app entry point, middleware & route mounting
src/
  config/db.js              MySQL connection pool
  helpers/functions.js      Shared view/business helpers (settings cache, pricing, images, etc.)
  helpers/email.js          Transactional email sending
  middleware/auth.js        requireLogin / requireAdmin / requireChef guards
  middleware/csrf.js        CSRF token issuing & verification
  middleware/rateLimit.js   Brute-force protection for login endpoints
  routes/
    public.js                Home, menu, about, contact, reservations, order tracking
    auth.js                  Customer register/login/logout
    cart.js                  Cart, checkout, order success, order history
    favourites.js            Saved favourite menu items
    loyalty.js                Rewards points & redemption
    driver-location.js       Driver GPS tracking page + API
    api.js                    AJAX endpoints (cart actions, order status, add-ons, favourites)
    admin/                    Admin dashboard route modules (one file per section)
    chef/                     Kitchen portal auth + dashboard
views/                      EJS templates (mirrors the routes/ structure)
assets/                     Static CSS/JS/images, PWA manifest & service worker
uploads/                    User-uploaded menu & logo images (PHP-execution disabled via .htaccess)
scripts/                    One-off maintenance scripts (image migration/repair, DB feature migration)
database.sql               Base MySQL schema
```

### Route map

| Router | Base path | Notable routes |
|---|---|---|
| `public.js` | `/` | `/`, `/menu`, `/about`, `/contact`, `/reservations`, `/track-order` |
| `auth.js` | `/` | `/login`, `/register`, `/logout` |
| `cart.js` | `/` | `/cart`, `/checkout`, `/order-success`, `/my-orders` |
| `favourites.js` | `/` | `/my-favourites` |
| `loyalty.js` | `/` | `/my-rewards`, `/redeem-points` |
| `driver-location.js` | `/` | `/driver-track`, `/api/driver-location` |
| `api.js` | `/api` | `/cart-action`, `/status`, `/reorder`, `/addons/:itemId`, `/favourite` |
| `admin/*` | `/admin/...` | menu, categories, orders, reservations, reviews, settings, reports, qr-codes, inventory, addons, staff |
| `chef/*` | `/chef` | dashboard, `/order/:id`, `/order/:id/invoice` |

---

## Database

Core schema (`database.sql`): `users`, `admin_users`, `categories`, `menu_items`, `inventory`, `orders`, `order_items`, `reservations`, `reviews`, `gallery`, `promo_codes`, `settings`.

Extended features are added by [`scripts/migrate-features.js`](scripts/migrate-features.js), which creates: `menu_addons`, `order_item_addons`, `loyalty_transactions`, `driver_locations`, `user_favourites`, `push_subscriptions` — plus the `chef_users`, `dine_tables`, and `table_menu_categories` tables used by the kitchen portal and QR ordering feature.

---

## Getting started

### Prerequisites
- Node.js ≥ 18
- A MySQL server

### Setup

```bash
git clone https://github.com/jidemifilani/full-stack-eatery-modern-app.git
cd full-stack-eatery-modern-app
npm install
```

1. Create a MySQL database and import the schema:
   ```bash
   mysql -u root -p your_db_name < database.sql
   ```
2. Run the feature migration script to add the extended tables (loyalty, add-ons, driver tracking, favourites, chef/QR ordering):
   ```bash
   node scripts/migrate-features.js
   ```
3. Copy `.env.example` to `.env` and fill in your values:
   ```bash
   cp .env.example .env
   ```

   | Variable | Description |
   |---|---|
   | `NODE_ENV` | `development` or `production` |
   | `PORT` | Port the app listens on |
   | `BASE_URL` | Public base URL of the site |
   | `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` | MySQL connection details |
   | `SESSION_SECRET` | Random secret used to sign session cookies |
   | `CURRENCY` | Currency symbol shown throughout the site (defaults to `₦`) |

   Paystack API keys are configured from the admin dashboard (**Settings → Payment**), not via `.env`.

4. Start the app:
   ```bash
   npm start        # production
   npm run dev       # auto-restart on file changes
   ```
5. Visit `http://localhost:3000`. Admin dashboard is at `/admin`, kitchen portal at `/chef` (create the first chef account from **Admin → Staff**).

---

## Security

- Sessions: `httpOnly`, `sameSite=lax`, `secure` in production
- `helmet`-enforced Content Security Policy, frameguard, referrer policy, and locked-down permissions policy
- CSRF tokens verified on all state-changing requests ([src/middleware/csrf.js](src/middleware/csrf.js))
- Login rate limiting to slow brute-force attempts ([src/middleware/rateLimit.js](src/middleware/rateLimit.js))
- Passwords hashed with bcrypt
- Role-gated route middleware for customer/admin/chef areas
- Uploaded files served from a directory with PHP execution disabled (`uploads/*/.htaccess`)
- Driver GPS and order-status endpoints validate order-number format and coordinate ranges server-side

---

## Legacy PHP version

The repository root also contains an earlier PHP implementation of the same site (`index.php`, `menu.php`, `checkout.php`, `admin/`, `api/`, `includes/`, `config/db.php`), runnable via PHP's built-in server:

```bash
php -S localhost:8080 router.php
```

It talks to the same MySQL schema (`config/db.php`) and received a full security hardening pass (CSRF protection, session hardening, rate limiting, upload validation, XSS/IDOR fixes). It is kept for reference; the Node.js app above is the actively developed version.

---

## License

Proprietary — all rights reserved unless a license is added.
