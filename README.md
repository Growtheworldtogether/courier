# Courier

Shipping and tracking platform for an Atlanta-based courier: public site, admin back office, shipment labels, simulated route movement, holds and tracking updates.

Built with Laravel 13 (PHP 8.3+).

## Status

Done:

- Admin login (`/admin`), with lockout after 5 wrong passwords.
- Shipments: create, edit, search, delete. Each new shipment gets a tracking number, a 4x6 label PDF, a receipt PDF and a planned route.
- Movement: shipments move stop by stop at planned times, or by hand with "Move to next stop". Automatic movement can be turned off per shipment.
- Tracking history: add, edit or remove updates; edit, add or remove planned stops; redraw the remaining route.
- Holds: stop a shipment with a reason and instructions for the customer; resume later (the rest of the route is pushed back by the time held).
- Invoices on held shipments (fixed charge types). Marking the last one paid resumes the shipment.
- Settings: branding (name, legal name, logo, colours, contact details, tracking prefix), services, ACH/wire payment details (stored encrypted).
- Tracking numbers: 2-letter prefix + 16 characters; about half carry two letters, one right after the prefix and one near the middle.

- Public site: Homepage, Shipping (delivery options and online booking), Tracking, Products & Services.
- Online bookings arrive in admin as website requests with a tracking number; they start moving once admin confirms them.
- Tracking pages show progress, history, hold notices and unpaid invoices with payment details; full names and addresses are never shown publicly.

Photos: the images in `public/img/site/` are placeholders. Replace them with files of the same names (hero, express, air, ocean, local, hub, sellers; `.webp`).

## Setup

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan courier:admin you@example.com
```

The last command asks for a password and creates the admin account. Log in at `/admin`.

Set `APP_URL` to the live domain so QR codes on labels open the right site.

Shipments move whenever their page or the tracking page is opened, so no cron job is needed. On a server with cron, `php artisan schedule:run` every minute also moves them in the background.

## Tests

```sh
php vendor/bin/phpunit
```
