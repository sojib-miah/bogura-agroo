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

Upgrading an older copy of this project: back up the database, then run `php artisan migrate` and `php artisan db:seed --class=RolePermissionSeeder`. Existing users keep their passwords.

## How to use it

Step-by-step guides in Bangla. The site shows them too:

| Guide | On the site |
| --- | --- |
| [Customers](docs/customer.md) | `/help` |
| [Sellers](docs/seller.md) | `/help/seller` |
| [Admins](docs/admin.md) | `/admin/help` |

Edit the files in `docs/` and the pages change with them. Each `## ` heading becomes an entry in the contents list.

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
- In Admin > Settings, fill in the bKash, Nagad and Rocket numbers, delivery fees, contact details and the terms, privacy and returns pages.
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
