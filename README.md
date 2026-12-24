# FreeNetly

Laravel app to sell licenses for the **FreeNetly Web Control Panel**. It uses MySQL and **Polar (polar.sh)** for payments.

## What it does

- Public website: homepage (`/`), pricing page (`/pricing`) with plans (Free and Pro; Pro is $20/month or $216/year), and docs (`/docs`) with guides for install, license activation, the license API, billing/Polar and FAQ.
- Checkout: customer enters name and email, an order is created, and the customer pays on Polar checkout.
- Polar webhook marks the order paid and issues a license key (`FNET-XXXX-XXXX-XXXX-XXXX`).
- Licenses are **IP based**: a license activates on a server IP, up to the plan's IP limit (`max_ips`).
- "My License" page: the customer looks up a license by key and email, and can **change the server IP** from the website (for example after moving to a new server).
- Admin panel (`/admin`): dashboard, orders, licenses (issue, change IP, extend, revoke, reactivate, remove IP), plans (create, edit, delete, Polar product IDs), users (`is_admin` role), and settings (Polar Sandbox/Live gateway and Polar keys).
- License API for the Web Control Panel: activate an IP, check a license, deactivate an IP.

## Setup

```sh
composer install
cp .env.example .env
php artisan key:generate
# set DB_* in .env to your MySQL database
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Seeded admin account: `admin@freenetly.test` / `password` (change with `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding).

## Web installer and updater (`/install.php`)

The app includes a browser installer at `public/install.php`. Open `https://your-domain/install.php`.

**First time (site is not installed yet):**

- The page checks the server (PHP 8.3+, extensions, writable folders, `vendor/`) and shows a form: site URL, MySQL host/port/database/user/password, admin name/email/password, currency and license prefix.
- It writes `.env` (`APP_ENV=production`, `APP_DEBUG=false`), creates the tables, adds the default plans and creates your admin account.
- The "Installation complete" page shows the admin URL, license API URL and Polar webhook URL.

**Later (site is already installed):**

- Opening `/install.php` again shows an admin login. Only users with `is_admin = true` can continue.
- After login, click **Update code now**. The updater downloads the latest code from `TheAceMotiur/FreeNetly-Billing` (branch `main`), copies it over the app, runs database migrations with the new code and clears caches.
- `.env`, `storage/`, `vendor/` and the database are kept. Install state is stored in `storage/app/install.json`.

Notes:

- `vendor/` must exist on the server (`composer install`). The updater does not run Composer. If an update adds new packages, run `composer install` once on the server.
- Built CSS and JS files are included in the repository (`public/build`), so the updater brings them too. If you change styles or scripts, run `npm install && npm run build` and commit `public/build`.
- PHP needs `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `fileinfo`, `tokenizer`, `curl`, and `zip` or `phar` (to unpack updates).
- The project folder, `storage/`, `storage/app/` and `bootstrap/cache/` must be writable by the web server.
- The repository is private. The updater needs a read-only token to download the code. Create a fine-grained token for `TheAceMotiur/FreeNetly-Billing` with **Contents: Read-only**, then save it in **Admin → Settings → Code updates** (`/admin/settings`). You can also put `UPDATE_TOKEN=...` in `.env`. A value saved in Settings overrides `.env`.
- `https://freenetly.com/install.sh` serves the FreeNetly panel installer. It is a minified copy of the panel `install.sh`: `curl -fsSL https://freenetly.com/install.sh | sudo bash`. The script downloads the panel from `/panel.tar.gz` on this site. That route uses the update token (Admin → Settings → Code updates, or `UPDATE_TOKEN` in `.env`) to fetch the private panel repository. The token must have **Contents: Read-only** access to both `TheAceMotiur/FreeNetly-Billing` and `TheAceMotiur/FreeNetly`.
- Admin login on the update screen is limited to 5 failed tries per 10 minutes per IP address.

## FTP deploy (GitHub Actions)

`.github/workflows/deploy.yml` deploys the app to the FTP server on every push to `main`. It uses three GitHub Actions secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`.

Server layout (relative to the FTP login folder):

- App root is the FTP login folder: `app/`, `config/`, `routes/`, `resources/`, `database/`, `bootstrap/`, `public/`, `.env`, `vendor/`, `storage/`.
- Website root is `public_html/`. The workflow copies the contents of `public/` there (`index.php`, `install.php`, `.htaccess`, `build/`, `robots.txt`, `favicon.ico`). The domain must point to `public_html`.
- `.env`, `vendor/`, `storage/`, `bootstrap/cache/` and `tests/` are not uploaded. Create `.env` with the installer.
- The workflow runs `composer install --no-dev` and uploads one file, `vendor.zip`. On first load, `install.php` unpacks it into `vendor/` and deletes the zip. This avoids uploading thousands of small files over FTP.
- After the first deploy, open `https://your-domain/install.php` to finish the setup.

## Admin panel and the `is_admin` system

Every user has an `is_admin` flag. Only users with `is_admin = true` can open `/admin`. Guests go to `/admin/login`; normal users get 403.

Admin pages:

- **Dashboard**: orders, licenses and revenue counts, recent orders and licenses, current gateway and Polar status.
- **Orders**: list, filter by status, view, mark paid (issues license), cancel.
- **Licenses**: search, issue a license directly (no payment), view, change an activated IP, extend by 1 month or 1 year, revoke, reactivate, remove an IP.
- **Plans**: create, edit (prices, max IPs, Pro features such as API access and the reseller system, features, Polar product IDs, active flag), delete (only when it has no orders or licenses).
- **Users**: create users, edit name, email, password, toggle admin rights, delete. You cannot remove your own admin rights, delete your own account, or remove/delete the last admin.
- **Settings**: change payment gateway (Polar Sandbox or Polar Live), currency, license prefix, Polar sandbox/live access tokens and webhook secrets. Saved settings override `.env` (stored in the `settings` table). Secret fields stay saved when left blank; use the remove box to clear one.

Seeded admin account: `admin@freenetly.test` / `password`.

## Polar setup

1. Create a Polar account and organization (start in **Sandbox** to test).
2. Create one Polar product for each plan and billing cycle you sell (for example: Pro Monthly and Pro Yearly). Set the price to match the plan price. The Free plan needs no Polar product.
3. Create an **Organization Access Token** in Polar for each environment (Settings → Developers → Organization Access Tokens) and put them in `.env` as `POLAR_SANDBOX_ACCESS_TOKEN` and `POLAR_LIVE_ACCESS_TOKEN` (or save them in Admin → Settings).
4. In `Admin → Plans → Edit`, paste the Polar **product ID** for each cycle (monthly, yearly, lifetime) and save.
5. Create a webhook endpoint in each Polar environment you use (Settings → Webhooks):
   - URL: `https://your-domain/webhooks/polar`
   - Format: Raw
   - Events: `order.paid`, `subscription.revoked`
   - Copy the secrets into `.env` as `POLAR_SANDBOX_WEBHOOK_SECRET` and `POLAR_LIVE_WEBHOOK_SECRET` (or save them in Admin → Settings).
6. Set `BILLING_PAYMENT_GATEWAY=polar_sandbox` (tests) or `polar_live` (real payments).

How it works with Polar:

- Checkout creates a Polar checkout session with `metadata.order_number` and redirects the customer to Polar.
- When Polar sends `order.paid`, the order is marked paid and the license is issued. Renewal `order.paid` events add one billing period to the license.
- `subscription.revoked` revokes the license.
- Webhook signatures are verified (Standard Webhooks, plus Polar's older HMAC scheme). Webhook IDs are stored in `webhook_events` so retries are ignored.

Polar is the only payment method. Use `polar_sandbox` with sandbox keys to test, and `polar_live` with live keys to take real payments. Admins can still mark a pending order paid by hand in Admin → Orders.

## Public pages

- `/` — homepage: hero, features, how it works, plan preview, links to pricing and docs.
- `/pricing` — plans with monthly, yearly and lifetime prices and checkout buttons.
- `/docs` — docs overview. Pages: `/docs/install`, `/docs/activation`, `/docs/api`, `/docs/billing`, `/docs/faq`.
- `/licenses` — "My License" lookup and server IP change.

Docs pages are Blade views in `resources/views/docs/` and are listed in `DocsController::PAGES`. To add a page, add the slug and title there and create the matching view.

## License API

Base path: `/api/v1`. The endpoints need no API key.

### Activate a server IP (call from the control panel)

```http
POST /api/v1/licenses/activate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10", "domain": "panel.example.com", "instance_id": "optional-id" }
```

`ip` is the public IP of the server that runs the control panel. `domain` and `instance_id` are optional.

Response: `{ "activated": true, "license_key": "...", "status": "active", "plan": "Pro", "expires_at": "...", "max_ips": 5, "allows_api": true, "allows_reseller": true, "activated_ips": ["203.0.113.10"], "activations": [...], "features": [...] }`

Errors return `422` with `{ "activated": false, "reason": "..." }`. Reasons: `not_found`, `revoked`, `expired`, `inactive`, `ip_limit_reached`, `invalid_ip`.

### Check a license

```http
POST /api/v1/licenses/validate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }
```

Returns `{ "valid": true, ... }` or `{ "valid": false, "reason": "..." }`. If the license has activated IPs and the given `ip` is not one of them, the result is `valid: false` with `reason: "ip_not_activated"`.

### Deactivate a server IP

```http
POST /api/v1/licenses/deactivate
Content-Type: application/json

{ "license_key": "FNET-XXXX-XXXX-XXXX-XXXX", "ip": "203.0.113.10" }
```

## Changing the server IP from the website

The customer opens `/licenses`, enters the license key and email, then uses **Change IP** on an activated IP. The old IP stops working at the next license check and the new IP works right away. No action from the admin is needed.
