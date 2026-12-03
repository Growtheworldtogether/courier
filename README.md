# Courier

Shipping and tracking platform for an Atlanta-based courier: public site, admin back office, shipment labels, simulated route movement, holds and tracking updates.

Built with Laravel 13 (PHP 8.3+).

## Status

Done:

- Tracking numbers: 2-letter prefix (set in admin) + 16 characters; about half carry two letters, one right after the prefix and one near the middle.
- Services: 5 domestic and 8 international options, editable in admin.
- 4x6 shipping label PDF with QR code (opens the tracking page) and Code 128 barcodes.
- Database for shipments, planned route stops, tracking events, holds, itemised charges, payment methods and branding.

Next: admin login and screens, the simulation engine, hold and resume, receipt PDF, and the public pages.

## Setup

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Set `APP_URL` to the live domain so QR codes on labels open the right site.
