# Laravel backend: step-by-step

This folder contains a Laravel 13 backend for product management. The existing website remains plain HTML; its **Our Collection** page loads active products from Laravel's JSON API.

## 1. Requirements

- PHP 8.3 or newer, with `pdo_mysql`, `fileinfo`, and `zip` enabled.
- Composer.
- Visual Studio Code's Live Server extension (or another static web server).

On Windows, XAMPP's PHP may not be on `PATH`. If `php` is not recognized, add your XAMPP `php` folder (for example `C:\xampp\php`) to `PATH`, then open a new terminal. Install Composer for Windows and select that same PHP executable in its installer.

If Composer reports that the ZIP extension is missing, enable `extension=zip` in your PHP `php.ini` and open a fresh terminal.

## 2. Configure Laravel

Open a terminal in this `backend` folder:

```powershell
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

If `.env` already exists, keep it; do not overwrite it. It is local configuration and must not be committed.

Laravel is configured to use the MySQL database `gur_company` on `127.0.0.1:3306`. Make sure MySQL is running and that this database exists. In `backend/.env`, set your MySQL credentials and a private admin email and password (at least 12 characters):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gur_company
DB_USERNAME=root
DB_PASSWORD=
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=replace-this-with-a-private-password
STOREFRONT_URL=http://127.0.0.1:5500
```

The empty MySQL password matches the default XAMPP root setup; if your MySQL root account has a password, enter it as `DB_PASSWORD`. Use your own admin password rather than the example. Change `STOREFRONT_URL` if Live Server uses another address or port; it is used for previewing the project's existing image files in the dashboard.

If `gur_company` does not exist yet, create it once in phpMyAdmin or run this SQL:

```sql
CREATE DATABASE IF NOT EXISTS gur_company CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

To change the local admin password later, update `ADMIN_PASSWORD` in `.env` and run `php artisan db:seed --class=AdminSeeder`.

## 3. Create the database and sample products

```powershell
php artisan migrate --seed
php artisan storage:link
```

The seed command creates three starter products and the admin account configured above. Product, session, and cache data are stored in MySQL database `gur_company`.

## 4. Start both servers

In the `backend` folder, start Laravel:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

In a second terminal, open the project root (the folder containing `our collection.html`) and start VS Code Live Server. Open `our collection.html` through Live Server, not by double-clicking the HTML file.

- Storefront: your Live Server address, usually `http://127.0.0.1:5500/our%20collection.html`.
- Cart and checkout: `http://127.0.0.1:5500/cart.html` and `http://127.0.0.1:5500/checkout.html`.
- Order confirmation: `http://127.0.0.1:5500/order-confirmation.html`.
- Admin dashboard: `http://127.0.0.1:8000/admin`.
- Product API: `http://127.0.0.1:8000/api/products`.

Sign in to the dashboard with `ADMIN_EMAIL` and `ADMIN_PASSWORD` from `backend/.env`. Add, edit, hide, or delete products there; active product changes appear on the collection page after refresh.

Products added from the collection page are saved in a MySQL cart associated with a browser-specific token. The cart page loads the saved products from the API and supports quantity changes and removal. Customer sign-up, login, current-account lookup, and logout use the `/api/auth` endpoints. Passwords are hashed by Laravel, and the browser holds a short-lived access token in session storage; only its hash is stored by the backend. Run `php artisan migrate --seed` to create the account-token table. Checkout saves Cash on Delivery orders to MySQL; Stripe payments use Stripe's hosted checkout page and are confirmed by a signed webhook. The server recalculates prices from MySQL rather than trusting cart prices from the browser. Shipping charges, taxes, and order fulfillment are not configured.

## 5. Enable Stripe payments

Cash on Delivery works with the current local setup. To enable online Stripe payments, add your own Stripe **test-mode** secret and webhook secrets to `backend/.env`; never put these keys in frontend files or share them in chat:

```dotenv
STRIPE_SECRET=sk_test_your_secret_key
STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret
```

In another terminal, run Stripe CLI and use its generated `whsec_...` value:

```powershell
stripe listen --forward-to http://127.0.0.1:8000/api/stripe/webhook
```

After updating `.env`, run `php artisan config:clear` and restart Laravel. Checkout uses INR; the Stripe account must support INR payments. If the Stripe keys are absent, online checkout reports that Stripe needs configuration while Cash on Delivery remains available.

## 6. Verify the backend

```powershell
php artisan test
```

The public API only lists active products. Admin pages require the seeded login; image uploads are saved to Laravel's public storage and are limited to 2 MB.

## 7. Deploy on EthioDeploy

The storefront is plain HTML at the repository root, while Laravel is inside `backend`. Keep the existing storefront service as-is and add Laravel as a second **Web service** in the same EthioDeploy project. EthioDeploy requires the Pro or Business plan for additional services.

1. In the project's **Services** tab, add a Web service named `api` and set its **Root Directory** to `backend`. Its public URL will be `https://gur-company-api.ethiodeploy.app`.
2. Add a managed MySQL addon to the project. Set `DB_CONNECTION=mysql`; Laravel's MySQL config accepts EthioDeploy's `DATABASE_URL` automatically.
3. Add these environment variables to the Laravel service:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://<laravel-service-host>
   DB_CONNECTION=mysql
   STOREFRONT_URL=https://gur-company.ethiodeploy.app
   ADMIN_EMAIL=<private-admin-email>
   ADMIN_PASSWORD=<private-password-at-least-12-characters>
   ```

   Replace the storefront URL with the exact public origin of the existing site. Keep passwords and Stripe keys in EthioDeploy's encrypted environment settings, not in source files.
4. Set the Laravel service's Start Command to:

   ```sh
   php artisan migrate --force && ethiodeploy-start
   ```

   EthioDeploy generates and retains `APP_KEY` if it is not already set. Add `STRIPE_SECRET` and `STRIPE_WEBHOOK_SECRET` only when enabling Stripe.
5. The root `js/api-config.js` is configured for the `api` service URL above. If you name the service differently, update `window.GUR_API_ORIGIN` there and push the storefront change.
6. Verify that `https://gur-company-api.ethiodeploy.app/api/products` returns JSON. Product records must exist in the managed MySQL database; the existing local database is not copied automatically.

The API clients append `/api` themselves. Do not include `/api` in `GUR_API_ORIGIN`.
