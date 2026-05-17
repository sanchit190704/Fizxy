# fixzy Platform (PHP)

A multi-role local services marketplace inspired by TaskRabbit-style workflows.

- **Roles**: Customer (User), Worker, Admin
- **Features (high level)**: browse categories/services, service details, bookings/checkout, worker assignment, proofs, admin management, payouts, wallet/earnings, notifications, offers/coupons.

---

## Demo / Live URL

If you have a deployed instance, add it here, e.g.:
- https://your-domain.com

---

## Tech Stack

- **Backend**: PHP
- **Database**: MySQL / MariaDB
- **Frontend**: Bootstrap, Font Awesome

---

## Project Structure (important folders)

- `config.php` – configuration, DB connection, helpers
- `schema.sql` – database schema + sample data
- `admin/` – admin panel
- `user/` – customer portal
- `worker/` – worker portal
- `pages/` – public pages (services, service details, etc.)
- `booking/` – booking flows (checkout, proof, success)
- `cron/` – scheduled jobs (e.g. weekly payouts)
- `includes/` – shared UI (navbar/footer/hero settings)
- `assets/` – CSS/JS

---

## Prerequisites

- PHP installed (with MySQLi enabled)
- MySQL / MariaDB server
- Web server (Apache recommended for XAMPP)

---

## Setup (Local / XAMPP)

### 1) Copy project into web root
Copy the entire `worker/` folder into your web server root.

Typical XAMPP path:
- `C:\xampp\htdocs\worker`

### 2) Import database
1. Open phpMyAdmin
2. Create/use database named: `taskrabbit_platform`
3. Run:
   - `schema.sql`

> Note: `config.php` expects `DB_NAME = taskrabbit_platform`.

### 3) Configure database credentials
Edit `config.php`:
- `DB_HOST`
- `DB_USER`
- `DB_PASS`
- `DB_NAME`

### 4) Set Google Maps key (optional)
`config.php` contains:
- `GOOGLE_MAPS_API_KEY`

Replace `YOUR_GOOGLE_MAPS_API_KEY_HERE` if the app uses Maps.

### 5) Start the app
Open in browser:
- http://localhost/worker/

---

## Default Admin Credentials (from schema.sql)

After importing `schema.sql`, a default admin is inserted:
- **Username**: `admin`
- **Email**: `admin@taskrabbit.com`
- **Password**: `password`

---

## Running Scheduled Tasks (Cron)

The repository includes cron jobs under:
- `cron/`

One example file:
- `cron/weekly-payout.php`

Configure your server scheduler to run it on the desired interval (commonly weekly, often Monday).

---

## Uploads / Media

Uploaded files are stored under `uploads/` (and role-specific subfolders).

If you deploy to production, ensure:
- appropriate filesystem permissions for upload directories
- backups for uploaded media

---

## Security Notes

- This project uses password hashes (see `schema.sql` default admin hash).
- If deploying publicly, ensure:
  - HTTPS is enabled
  - secure session cookies (set `secure => true` in production)
  - review/replace any placeholder keys (e.g., Google Maps API)

---

## Customization

UI/text and settings can be controlled via database entries in `site_settings`.

If you want to adjust branding or hero text, update the corresponding settings keys (see `schema.sql` for defaults).

---

## Troubleshooting

- **Blank page / DB errors**: verify `config.php` database credentials and confirm `taskrabbit_platform` exists.
- **Admin login fails**: ensure `schema.sql` was imported successfully and check default admin credentials.

---

## License

Add your license here (e.g., MIT, Apache-2.0). If you don’t want to choose yet, use `All rights reserved`.

