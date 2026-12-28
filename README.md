# Bogura Agroo

A light multivendor marketplace. Any person or company can open a shop and sell anything; the site owner earns a commission on every delivered order.

Built with Laravel 13, Inertia, Vue 3, Tailwind 4 and MySQL.

## Install

Needs PHP 8.3 or newer (with `gd` and `pdo_mysql`), Composer, Node 20.19 or newer, and MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# create the database named in .env, then:
php artisan migrate --seed
php artisan storage:link
```

Run it in two terminals:

```bash
php artisan serve
npm run dev
```

Upgrading an older copy of this project: back up the database, then run `php artisan migrate`, `php artisan db:seed --class=RolePermissionSeeder` and `php artisan db:seed --class=AreaSeeder`. Existing users keep their passwords.

## How to use it

Step-by-step guides in English and Bangla. The site shows the one that matches the chosen language:

| Guide | On the site |
| --- | --- |
| Customers: [English](docs/en/customer.md), [Bangla](docs/bn/customer.md) | `/help` |
| Sellers: [English](docs/en/seller.md), [Bangla](docs/bn/seller.md) | `/help/seller` |
| Admins: [English](docs/en/admin.md), [Bangla](docs/bn/admin.md) | `/admin/help` |

Edit the files in `docs/` and the pages change with them. Each `## ` heading becomes an entry in the contents list. In the Bangla files, button names stay in English and bold; the page shows their Bangla names.

## Languages

The switch in the header saves the choice in a `lang` cookie. English sentences are the keys, and `lang/bn.json` holds the Bangla for both PHP (`__('Text')`) and Vue (`t("Text")`). A test fails when a text has no Bangla. Whatever people type (products, shops, categories, banners) is shown as it was typed.

## Areas of Bangladesh

`AreaSeeder` fills the `areas` table from `database/data/areas.json`: 8 divisions, 64 districts, 503 upazilas, 4,550 unions, 13 city corporations and 332 pouroshovas, each with its number of wards. It only fills an empty table; after that the list is kept under Admin > Areas, and running it again changes nothing. The upazila and union names come from [nuhil/bangladesh-geocode](https://github.com/nuhil/bangladesh-geocode) (MIT), corrected and extended with the lists on Wikipedia.

## Demo logins

Everyone logs in at `/login`, with an email or a phone number. The seeded password is `123456`.

| Who | Email |
| --- | --- |
| Super admin | superadmin@gmail.com |
| Admin | admin@gmail.com |
| Sub admin | subadmin@gmail.com |
| Seller | vendor@gmail.com |
| Customer | user@gmail.com |

## Commission

The first rate that is set wins:

1. The shop's own rate: Admin > Shops and commission > Manage
2. The product's category, then its parent category: Admin > Categories
3. The usual rate: Admin > Settings (10% at the start)

The rate is saved on each order line when the order is placed, so changing it later never touches old orders. Delivery fees go to the shop in full. A shop's own coupon lowers the amount commission is taken from; a site coupon is paid for by the site.

Settings also decides who collects cash on delivery. If the platform does, each delivered order adds to the shop's wallet and the shop asks for withdrawals. If the shop does, it keeps the cash and its wallet goes down by the commission it owes.

## Before going live

- Set `APP_ENV=production`, `APP_DEBUG=false` and the real `APP_URL`. Demo shops are not seeded in production.
- Change the password of every seeded account, or delete the ones you do not need.
- Set `MAIL_*`. Until then password reset emails only go to `storage/logs`.
- In Admin > Settings, fill in the bKash, Nagad and Rocket numbers, delivery fees, and contact details. Read the ready texts of the about, returns, terms and privacy pages (`resources/pages`) and replace what does not fit your business.
- Run `npm run build` and `php artisan optimize`.

bKash, Nagad and Rocket payments are checked by hand: the customer sends the money and enters the transaction ID, and an admin confirms it under Payments.

## Where things are

| Path | What |
| --- | --- |
| `config/marketplace.php` | Default settings, payment methods, units, districts |
| `app/Services/Cart.php` | The only place prices, coupons and commission are worked out |
| `app/Services/Orders.php` | Placing orders, status changes, wallet entries |
| `app/Services/Alerts.php` | New product, price drop and back in stock messages |
| `routes/web.php`, `seller.php`, `admin.php` | Shop, seller panel, admin panel |
| `resources/js/Pages` | One folder per area |

## Tests

```bash
php artisan test
```
