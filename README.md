# HomeLandBD v2

A real-estate platform for Bangladesh, built in plain **PHP 8 + MySQL** with no framework.
Buy and sell property, post development requests, and buy shares in hotels.

**Live demo:** [homelandbd.infinityfreeapp.com](https://homelandbd.infinityfreeapp.com) (free hosting: the first load can be slow, and bookings use a labelled demo checkout) · **Demo login:** `demo@homelandbd.com` / `Demo@2026`

---

## Features

| Area | What it does |
|---|---|
| Buy | Search by city, type, price and bedrooms, sort, paginate, save to a wishlist |
| Property page | Photo, specs, price per sqft, view counter, enquiry form to the owner, similar listings |
| Sell | Create, edit, mark as sold, delete your own listings, with a drag-and-drop photo upload |
| Develop | Public project board, a request form and a "My requests" list |
| Invest | Hotel share offerings, a return calculator and reservations with a reference code |
| Profile | Your investments, enquiries received (with status), profile and password settings, account deletion |
| Admin | Dashboard, CRUD for users, properties, hotels, dev requests and admins, enquiries, payment confirmation, audit log |

## Security (v2)

- PDO prepared statements everywhere, so no SQL injection
- CSRF tokens on every form, every JSON API call and the admin actions; deletes are POST only
- Session hardening: HttpOnly, SameSite and Secure cookies, a new session ID on login, an idle timeout
- Brute-force protection: 5 failed logins lock that email + IP for 15 minutes (users and admins)
- Password policy (8+ characters with a letter and a number); hashes are upgraded automatically
- Image uploads are checked by their real content, re-encoded with GD, saved with random names, and the
  `uploads/` folder blocks script execution
- Output escaping (XSS), an open-redirect allow-list, security headers, and no error details shown in production
- Hotel share purchases run in a transaction with `SELECT … FOR UPDATE`, so shares can't be oversold
- Secrets live in `.env` and are blocked from the web by `.htaccess`; `setup.php` locks itself after one run
- Super-admin-only admin management and an audit log of admin actions

## Payments, email codes and notifications (brought over from v16, rebuilt)

| Feature | What it does | Where |
|---|---|---|
| Book a visit | Pick a date, pay the booking fee (default ৳500) through **SSLCommerz** | `book.php`, button on every property |
| Payment checks | A payment counts only after the server asks the SSLCommerz **validation API** and the transaction id, amount and currency match. Forged "success" posts, reused `val_id`s and wrong amounts are rejected; the IPN is handled too and is idempotent | `includes/payments.php`, `payment_return.php`, `payment_ipn.php` |
| Invoices | Printable invoice (Print / Save as PDF), owner or admin only | `invoice.php`, `admin/invoice.php` |
| Payment history | All bookings, payment and visit status | `payments.php` |
| Owners | Paid visit requests with the visitor's number; confirm, decline or mark visited | `payments.php` |
| Records | Listings with paid visits are archived, not deleted; accounts with payment records can't be deleted | `includes/records.php` |
| Reservations | Unpaid hotel-share reservations expire after 48 hours; 3 open at a time per person | `includes/records.php` |
| Admin | Bookings list, confirm / mark visited / cancel (the user is notified) | `admin/appointments.php` |
| Email codes (OTP) | 6-digit code to verify new accounts and to reset a forgotten password. Codes are stored only as an HMAC, expire in 10 min, 5 tries, resend throttled | `verify.php`, `forgot.php`, `includes/otp.php` |
| Email sending | Built-in SMTP client (Gmail, Brevo…) – no library. Without SMTP on a local machine, codes show on screen and go to `storage/mail.log` | `includes/mailer.php` |
| NID | Optional, stored encrypted (AES-256-GCM) with a keyed hash for uniqueness; shown masked on invoices | `auth.php`, `profile.php` |
| Notifications | Bell with unread count: payments, visit updates, new enquiries, investment and development-request changes | `notifications.php` |
| Profile photo | Re-encoded upload (strips hidden data) | `profile.php` |
| Help | FAQ with instant search | `help.php` |

**No SSLCommerz keys?** The site uses a clearly-labelled demo checkout (no money moves) so the flow still works for visitors. Set `PAYMENT_DEMO=0` to switch booking off instead.

### Turning them on
1. Admin → Security Center → **Apply database update** (adds updates 004 and 005).
2. If you use the limited `homeland_app` database user, run the **least-privilege SQL** from the Security Center again – the update adds 3 tables the user needs rights on.
3. `.env`:
   * Payments: `SSLCZ_STORE_ID`, `SSLCZ_STORE_PASS` (free sandbox store at developer.sslcommerz.com), `SSLCZ_SANDBOX=1`.
   * Email: `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS` (Gmail needs an App Password). Use **Send test email** in the Security Center to check.
   * Live site: `APP_URL=https://your-domain` so SSLCommerz gets the right return address.
4. XAMPP only: if booking says "cURL error 60", set `CURL_CA_BUNDLE=C:\xampp\apache\bin\curl-ca-bundle.crt`.

## Security pack (v3)

| Layer | Protection |
|---|---|
| Admin sign-in | Two-factor (TOTP: Google/Microsoft Authenticator), 8 one-time recovery codes, codes can't be replayed |
| Brute force | 5 tries per email+IP / 15 min, 20 per email / hour from any IP, every failure logged |
| Admin session | Locked to the browser (stolen cookies are rejected and the session is killed), 30-min idle timeout, 8-hour maximum |
| Sensitive areas | Admin accounts, Security Center and audit log need the password (+ 2FA) re-entered every 10 minutes |
| Optional | `ADMIN_ALLOWED_IPS` hides the admin panel (404) from every other IP; `ADMIN_REQUIRE_2FA=1` forces 2FA |
| Browser | Strict Content-Security-Policy with per-request nonces, HSTS on HTTPS, no framing, no referrer leaks |
| Passwords | Argon2id, upgraded automatically on next login |
| Secrets | 2FA secrets encrypted with AES-256-GCM (`APP_KEY`) |
| Database | Least-privilege app user (no DROP/ALTER, logs insert-only), separate migration user |
| Triggers | Last super admin can't be deleted or demoted; admin, user, money and listing changes are recorded in `db_change_log` with the real MySQL user – even edits made in phpMyAdmin |
| Audit log | Append-only (database refuses UPDATE/DELETE) and hash-chained (SHA-256), so tampering is detected |
| Security Center | Admin → Security Center scores the installation, applies database updates and generates the least-privilege SQL |

### After updating an existing install
1. Sign in to the admin panel → **Security Center** → **Apply database update**.
2. Open **My two-factor** and scan the QR code.
3. Follow the red items in the Security Center (create the limited MySQL user, set a root password in XAMPP, `APP_ENV=production` on the live site).

### Extra `.env` options
```
APP_KEY=long-random-string          # encrypts 2FA secrets
ADMIN_REQUIRE_2FA=1                 # every admin must use 2FA
ADMIN_ALLOWED_IPS=203.0.113.7       # comma list, CIDR allowed (e.g. 10.0.0.0/8)
DB_MIGRATE_USER=homeland_migrate    # only used for database updates
DB_MIGRATE_PASS=...
```

## Database (v2)

10 InnoDB tables with foreign keys, `CHECK` constraints, indexes for every filter and a FULLTEXT search index.
New in v2: `inquiries`, `login_attempts` and `audit_log`; payment status and reference on `investments`; status, phone and last login on `users`.
To upgrade a v1 database, run `migrations/001_upgrade_v1_to_v2.sql`.

---

## Run locally (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\realestate\`
2. Start **Apache** and **MySQL** in XAMPP
3. In phpMyAdmin, create an empty database called `homelandbd_v2` (collation `utf8mb4_unicode_ci`)
4. Copy `.env.example` to `.env` and set `DB_USER=root`, `DB_PASS=` (empty on default XAMPP) and `APP_ENV=local`
5. Open `http://localhost/realestate/setup.php`. It creates the tables, demo data, the demo user and the admin.
   If `ADMIN_PASSWORD` is empty in `.env`, a random admin password is shown **once**. Save it.
6. Open `http://localhost/realestate/` and sign in to the admin panel at `/realestate/admin/`

## Deploy free (InfinityFree)

1. Create a free account at infinityfree.com, then a hosting account with a free subdomain
2. Control panel → **MySQL Databases** → create one. Note the host (`sqlXXX.infinityfree.com`), database name, user and password
3. Upload every file **inside** this folder to `htdocs/` (File Manager or FileZilla). Don't upload `.env` from your PC
4. Create `htdocs/.env` with the hosting DB details and `APP_ENV=production`, plus `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD`
5. Visit `https://your-subdomain/setup.php` once. It locks itself afterwards
6. Turn on free SSL in the control panel, then put the link on your CV

## Project structure

```
config.php            bootstrap: .env, PDO, secure session, helpers
includes/             header, footer, components, icons, security, api helpers, seed data
api/                  wishlist, inquiry, invest, properties (JSON)
admin/                admin panel
migrations/           v1 → v2 upgrade SQL
uploads/              user images (scripts blocked)
styles.css, app.js    design system and front-end behaviour (no libraries)
```

Photos in the demo data are from Unsplash. Listings, prices and testimonials are sample content.
