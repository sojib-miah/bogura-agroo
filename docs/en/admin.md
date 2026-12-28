# Admin guide

Everything needed to run the site is here. Logging in with an admin account opens the **Admin panel** by itself.

## On the first day

1. Go to **Users** and change the password of every account that came with the site. Delete the ones you do not need.
2. In **Settings**, enter the site name, logo, phone, email, WhatsApp and address.
3. Set the **Usual commission** on the same page.
4. Enter your bKash, Nagad and Rocket numbers under **Ways to pay**. An empty field switches that way off.
5. Set the delivery fees: inside the shop's district and to other districts.
6. Read the ready texts for About us, Returns and refunds, Terms of service and Privacy policy. To change one, press **Start from the ready text** under **Pages** in Settings and write your own.
7. Add your own pictures under **Banners**.

## Setting the commission

The first rate that is set wins:

1. **The shop's own rate:** Shops and commission > Manage > Commission for this shop
2. **The category's rate:** Categories > Edit category > Commission for this category
3. **The usual rate:** Settings > Usual commission

Example: the usual rate is 10%, Electronics is 5% and one shop has its own 3%. That shop pays 3% on phones, other shops pay 5% on phones, and everything else is 10%.

A new rate applies to new orders only.

## Approving shops

Open **Shops and commission > Waiting** and press **Manage**. Check the details, then **Approve** or **Reject**. You can add a note for the shop.

- **Suspend** hides the shop and its products from customers right away.
- **Verified badge** puts a green mark next to the name.
- **Show first on the home page** moves the shop to the front of the slider.

Turn on **New shops open right away** in Settings to skip approval. **New products go live right away** does the same for products.

## Checking payments

The site cannot check bKash, Nagad and Rocket payments by itself. Open **Payments > To check** and compare each transaction ID and amount with your own statement. Press **Approve** if it matches, or **Refuse** if not. Refusing cancels those orders.

## Cash on delivery

Choose under **Who collects cash on delivery?** in Settings:

- **The platform:** you collect the money, and the shop's share goes to its wallet after delivery.
- **The shop:** the shop keeps the money, and the commission shows as money it owes you.

When a shop pays its commission in cash, open **Shops and commission > Manage**, enter a plus amount and press **Adjust**.

## Paying the shops

Open **Withdrawals > To pay**. Send the money to the number shown, press **I paid it** and enter the transaction ID. **Refuse** puts the money back into the shop's wallet.

## Orders, returns and refunds

- **Orders** lists the orders of every shop. You can move an order along or cancel it for a shop.
- **Refunds due** lists orders where a customer has to get money back. Press **Refund sent** when you have sent it.

## The home page

- **Banners:** the slider at the top. Use pictures of about 1600 × 600 pixels and keep words out of the bottom part, where the shop cards sit. Without a picture, three products are shown.
- **Notice above the header:** one line in Settings, such as holiday news. It is hidden when empty.
- **Products:** press the star to put a product under **Picked for you**.
- **Flash sale:** fills itself when sellers set a sale price and a sale end.
- **Vouchers:** create a coupon and turn on **Show to customers as a voucher**. The site pays for coupons made here; shops still get their full share.

## Categories, brands and reviews

- **Categories:** choose a main category under **Inside** to make a subcategory. Each can have an icon or a picture.
- **Brands:** add brands with their logos.
- **Reviews:** **Hide** abusive reviews. Hidden reviews do not count towards the rating.
- **Messages:** what people send from the contact page.

## Staff and permissions

Create an account under **Users > New user** and give it a **Role**:

- **Super admin:** can do everything.
- **Admin:** has every permission given to the role.
- **Sub admin:** can only look at first, and cannot touch money or settings.

Make new roles or change permissions under **Roles and permissions**. To lock someone out, turn off **Can log in** under Users.

## What you earned

Choose dates in the **Commission report** and press **Show**. It lists what each shop sold, the commission, and what your own coupons cost. **Download CSV** opens in Excel.

## Going live and upkeep

For whoever looks after the server:

1. Set `APP_ENV=production`, `APP_DEBUG=false` and the real `APP_URL` in `.env`. Use https.
2. Fill in the `MAIL_*` lines, or password emails will not be sent.
3. After uploading new code, run: `composer install --no-dev`, `npm ci`, `npm run build`, `php artisan migrate --force`, `php artisan db:seed --class=AreaSeeder --force`, `php artisan storage:link`, `php artisan optimize`
4. Back up the database and the `storage/app/public` folder every day. Product photos are in that folder.

If a page does not open, look at the end of `storage/logs/laravel.log`.

## Languages and areas

- The Bangla text of menus, buttons and messages is in `lang/bn.json`. Change a word there, then run `npm run build`.
- Products, shops, categories, banners and notices appear as they were typed, in both languages.
- **Areas** holds every division, district, upazila, union, city corporation and pouroshova. Press a name to go inside it, or search for any area in English or Bangla.
- Add, rename or move an area there, and set how many wards it has. Sellers see the change in the shop address form at once. The addresses of shops that are already there change too; past orders do not.
- An area with other areas or shops inside cannot be deleted.
