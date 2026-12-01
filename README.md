# ঘড়িহাট (GhoriHat)

Raw PHP storefront for the Bengali multi-vendor watch marketplace. It runs on XAMPP without Composer, Node.js, or a database server.

## Run with XAMPP

1. Put this folder under `C:\xampp\htdocs\project3\Daraz`.
2. Start Apache in the XAMPP Control Panel.
3. Open `http://localhost/project3/Daraz/`.

The first API request creates `data/store.json` and seeds the product catalog, sample vendor accounts, and marketplace settings. Keep Apache's `mod_rewrite` and `.htaccess` support enabled so the data folder remains private. The web server account must be able to write to the project folder.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Marketplace owner | `owner@ghorihat.com` | `owner2026` |
| Vendor | `somoyghor@ghorihat.com` | `vendor123` |
| Vendor | `mirpur@ghorihat.com` | `vendor123` |

Vendor users can manage their own inventory and orders. The owner can manage all inventory, delivery settings, and vendor verification. New vendors can register in the vendor panel.

## Storage

Application data is stored in `data/store.json`; passwords are hashed with PHP's `password_hash()`. Back up this file to preserve orders, accounts, and catalog changes. To restore the original demo data, stop Apache and remove only `data/store.json`; it will be recreated on the next request.
