# 🏢 HomeLandBD — Real Estate Pro  (Version 7)

A full-stack Real Estate web application built with **HTML, CSS, JavaScript** (Frontend) and **PHP + MySQL** (Backend).

---

## ⚡ Quick Start

### Step 1 — Install XAMPP
Download from: https://www.apachefriends.org/

### Step 2 — Copy Project Files
```
Copy the realestate/ folder into:
C:/xampp/htdocs/realestate/
```

### Step 3 — Start Services
Open XAMPP Control Panel → Start **Apache** and **MySQL**

### Step 4 — Configure Database (if needed)
Open `config.php` — the defaults work with a standard XAMPP install:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'HomeLandBD');   // ← must match database.sql
define('DB_USER', 'root');         // default XAMPP user
define('DB_PASS', '');             // default XAMPP password (blank)
```
Only change DB_USER / DB_PASS if you have customised your MySQL setup.

### Step 5 — Run One-Click Setup
```
http://localhost/realestate/setup.php
```
This automatically:
- Creates the **HomeLandBD** database if it doesn't exist
- Creates all 7 tables (users, properties, hotels, investments, development_requests, wishlist, **admin_users**)
- Seeds demo properties and hotels
- Creates demo user account
- Creates admin account
- Creates the uploads/ directory

> ⚠️ DELETE setup.php after running it!

### Step 6 — Open the Website
```
http://localhost/realestate/
```

---

## 🔐 Login Credentials

### Regular User
| Email | Password |
|-------|----------|
| demo@realestate.com | demo1234 |

### Admin Panel
| URL | Email | Password |
|-----|-------|----------|
| /realestate/admin/login.php | admin@realestate.com | admin123 |

---

## 🛠 Manual Database Setup (alternative to setup.php)

If you prefer phpMyAdmin:
1. Open `http://localhost/phpmyadmin`
2. Click **Import**
3. Choose `database.sql` — this single file creates **all tables** including admin_users
4. Click **Go**

> You no longer need `admin_setup.sql` separately — everything is in `database.sql`.

---

## 📁 File Structure

```
realestate/
├── setup.php               ← Run ONCE then DELETE
├── config.php              ← DB connection & helpers
├── database.sql            ← Complete schema + seed (ALL tables)
├── admin_setup.sql         ← Legacy — no longer needed separately
│
├── index.php / index.html  ← Landing page
├── auth.php                ← Login & Register
├── home.php                ← Home dashboard
├── buy.php                 ← Browse properties
├── sell.php                ← List a property
├── development.php         ← Dev projects
├── invest.php              ← Hotel investments
├── wishlist.php            ← Saved properties
├── profile.php             ← User profile
│
├── includes/               ← Shared header/footer
├── api/                    ← AJAX endpoints
│
└── admin/
    ├── login.php           ← Admin login
    ├── index.php           ← Dashboard
    ├── admin_config.php    ← Admin helpers (BASE_ADMIN defined first)
    ├── users.php           ← CRUD Users
    ├── properties.php      ← CRUD Properties
    ├── hotels.php          ← CRUD Hotels
    ├── investments.php     ← View Investments
    ├── dev_requests.php    ← CRUD Dev Requests
    ├── wishlist.php        ← View Wishlist
    └── admins.php          ← CRUD Admin Accounts
```

---

## 🗄 Database Tables

| Table | Purpose |
|-------|---------|
| users | Registered accounts |
| properties | Property listings |
| hotels | Hotel investments |
| investments | Share purchases |
| development_requests | Dev project requests |
| wishlist | Saved properties |
| admin_users | Admin accounts (**created by setup.php / database.sql**) |

---

## 🐛 v7 Bug Fixes

| File | Bug | Fix |
|------|-----|-----|
| `config.php` | Crashed with JSON error if DB didn't exist | Now auto-creates DB and shows friendly HTML error |
| `admin/admin_config.php` | `BASE_ADMIN` constant used before defined | Moved `define('BASE_ADMIN',...)` to top of file |
| `database.sql` | `admin_users` table missing (was in separate file) | Merged into single `database.sql` |
| `setup.php` | Tried to connect to DB before creating it | Now connects without DB first, then creates it |
| `README.md` | Wrong `DB_NAME` value (`realestate_pro`) | Corrected to `HomeLandBD` |

---

## 🆕 Version 8 Changes

### Invest Page Redesign
- Clean card-style grid matching the new UI design (image + name + location + star rating)
- Image tags using `assets/images/h1.png`, `h2.png`, `h3.png`, `h4.png`
- Cards are clickable links to the hotel detail page (no modal on the listing page)
- No login required to browse hotels

### Hotel Detail Page (`hotel-detail.php`)
- Full detail view with large hero image, metrics grid, description, amenities
- **Book Now form** on the right sidebar — submits to `hotel_bookings` database table
- Fields: full name, email, phone, check-in/out dates, number of guests, special requests
- Invest form also on the sidebar for quick share purchase
- My Investment summary shown if the user has previously invested
- Previous booking status shown if the user has a pending booking

### Admin — Hotel Bookings (`admin/bookings.php`)
- Full CRUD for all hotel bookings
- Status pipeline: Pending → Confirmed → Cancelled → Completed
- Inline status dropdown — change status with one click, no page required
- Search by guest name, email, or hotel name
- Filter by status
- Pagination (15 per page)
- Dashboard stat card shows total bookings + pending count

### New Database Table: `hotel_bookings`
| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED PK | Auto increment |
| hotel_id | INT UNSIGNED FK | ON DELETE CASCADE |
| user_id | INT UNSIGNED FK | ON DELETE SET NULL (nullable for guests) |
| guest_name | VARCHAR(120) | Required |
| guest_email | VARCHAR(180) | Required |
| guest_phone | VARCHAR(30) | Optional |
| check_in | DATE | Required |
| check_out | DATE | Required |
| guests | TINYINT UNSIGNED | Default 1 |
| notes | TEXT | Optional special requests |
| status | ENUM | pending/confirmed/cancelled/completed |
| created_at | TIMESTAMP | Auto |
