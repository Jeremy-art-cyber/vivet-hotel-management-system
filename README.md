# Vivet Hotel Management System

Web-based hotel management system for **Vivet Hotel, Nakuru County**, built to the project proposal
*"Design and Development of a Web-Based Hotel Management System for Vivet Hotel"*.

- **Front end:** HTML, CSS, JavaScript (no build step), served through Laravel Blade views
- **Back end:** PHP 8.2+ with **Laravel 12**
- **Database:** **MySQL / MariaDB** (XAMPP)
- **Methodology support:** automated tests in `tests/` (Section 3.10)

---

## 1. Run it on your computer (XAMPP)

Requirements: XAMPP with **PHP 8.2 or newer**, [Composer](https://getcomposer.org), and a browser.

```bash
# 1. Put the folder anywhere (e.g. C:\xampp\htdocs\vivet-hms) and open a terminal in it
composer install

# 2. Environment file
copy .env.example .env        # Windows  (macOS/Linux: cp .env.example .env)
php artisan key:generate
```

3. Start **Apache** and **MySQL** in the XAMPP Control Panel, open <http://localhost/phpmyadmin>
   and create an empty database called **`vivet_hotel`** (collation `utf8mb4_unicode_ci`).

```bash
# 4. Create the tables + accounts + rooms + fictional demo bookings
php artisan migrate --seed

# 5. Start the app
php artisan serve
```

Open **<http://localhost:8000>** for the guest website, and **<http://localhost:8000/login>** for staff.

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@vivethotel.test` | `Admin@2026` |
| Hotel staff | `reception@vivethotel.test` | `Staff@2026` |

> Change these passwords (Admin → Users & Roles) before any real use.
> The demo guests and bookings are **fictional** (Section 3.12). For a clean start without them:
> set `APP_ENV=production` in `.env`, then run `php artisan migrate:fresh --seed`.

Run the automated tests: `php artisan test`

---

## 2. What maps to the proposal

| Proposal module (1.6.1) | Where it lives |
|---|---|
| User Authentication & Access Control | `/login`, `AuthController`, `EnsureRole` middleware (admin / staff), login rate-limiting, deactivation |
| Guest Management | Staff → **Guests** (register, search, history) |
| Room & Room-Type Management | Admin → **Room Types** (rates, occupancy, photo), **Rooms**; Staff → **Room Status** board |
| Reservations | Staff → **Reservations** (create/edit/confirm/cancel), **Availability** calendar; website requests arrive as *Pending* |
| Check-in & Check-out | Staff → **Check-in / Check-out** (status + time fields on the reservation, ID capture) |
| Payments & Billing | Record payments (Cash / M-Pesa / Card / Bank), printable **Bill** and **Receipt** |
| Reports & Dashboard | Staff **Dashboard**; Admin → **Reports** (occupancy, revenue, room-type performance, channels, CSV export) |
| Administration | Admin → **Users & Roles** |

**Proposed algorithm (3.8.5):** `app/Services/AvailabilityService.php` — rule-based validation of dates,
party size and room availability. Two stays overlap when `existing.check_in < new.check_out AND
existing.check_out > new.check_in`. Bookings are saved inside a database transaction that locks the room
row (`ReservationService`) so two people cannot book the same room at once.

**ERD (3.8.3):** `guests 1—* reservations *—1 rooms *—1 room_types`, `reservations 1—* payments`, plus `users`.

**Out of scope (1.9), as stated:** no payment gateway, no ID-system or booking-platform integration,
no production hosting.

---

## 3. Replacing the photos

Every photo on the guest site is a **named slot**. Save your photo in `public/images/site/` using the
slot name (`.jpg`, `.jpeg`, `.png` or `.webp`) and it replaces the stock placeholder automatically.
See **`PHOTOS.md`** for the full shot list.

Room-type photos can also be uploaded in Admin → Room Types → Edit.

Optional videos: put `kitchen.mp4`, `reception.mp4` and `pool.mp4` in `public/videos/`.

## 4. Hotel details

Address, phone, email and map are **not yet verified**, so the site shows "To be confirmed".
Fill in `HOTEL_ADDRESS`, `HOTEL_PHONE`, `HOTEL_EMAIL` and `HOTEL_MAP_EMBED_URL` in `.env` once
Vivet Hotel confirms them. Nightly rates in the seed data are **placeholders** — set the real ones in
Admin → Room Types.
