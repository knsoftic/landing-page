# HiringPost website builder

A Laravel 12 app for [hiringpost.site](https://hiringpost.site).

People register, confirm their email and get a panel: dashboard, services, domain checker and account. In the panel they order a subdomain. An admin approves or rejects the order under `/admin/requests`, and an approved subdomain belongs to the person who ordered it. There they build their website with the page builder and publish it.

Name rules and the list of reserved names are in `config/sites.php`.

## Run locally

Needs PHP 8.2 or newer and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

`php artisan db:seed` adds demo accounts for local use (`admin@example.com`, password `password`). Run the tests with `php artisan test`.

## Admins

Run `php artisan admin:create` and answer the questions. It creates an admin, or makes an existing account one.

An admin gets emails about new orders, and can reset a forgotten password, only after confirming their email on the Account page.

## Page builder

A website is one JSON document: `sites.draft` is what the builder changes, `sites.published` is what visitors see.

- `app/Builder/Schema.php` lists every field a person can change. The controls in the builder and the checks on the server both come from it, so a new option starts there.
- `app/Builder/Document.php` cleans everything the browser sends. Unknown fields, unsafe links and foreign pictures are dropped.
- `app/Builder/Renderer.php` and `resources/views/site/` make the HTML, both inside the builder and for visitors.
- `app/Builder/Presets.php` holds the ready sections, designs and colors.
- `public/js/builder.js` is the builder screen. It sends the document after every change and shows the HTML that comes back.

Pictures are drawn again as WebP in two sizes and stored in `public/media/{site}`, which is not in git. Built websites run no scripts except `public/js/site.js` and `public/js/shop.js`; a content security policy enforces that.

The owner can fill in a TikTok Pixel under Settings. Only then `public/js/pixel.js` loads TikTok's own script, and the policy of that website allows it. The builder, the preview and the page of an order never load it. It sends page views, `ViewContent`, `AddToCart`, `InitiateCheckout`, `Purchase`, `Contact` (WhatsApp, phone, email) and `ClickButton`.

## Deploy

Push to `main`. The server runs `deploy.sh` every minute, which pulls new commits, installs packages, runs migrations and rebuilds the caches. To redeploy the current commit, for example after changing `.env` on the server, run `./deploy.sh --force` as the web user.

## Subdomains on the server

A `*` DNS record points every subdomain at the server, and `server/` holds the rest: `install.sh` gets the wildcard certificate, renews it daily when needed, and adds the nginx file. Run it as root once, and again after changing a file in that folder.

## Email

Emails go out through the server's own Postfix from `no-reply@hiringpost.site`, with a DKIM signature made by the app (the `server` mailer in `config/mail.php`). `server/setup_mail.sh` makes the key, adds the DNS records and updates `.env`. An admin can switch to another SMTP account under `/admin/email`; its password is stored encrypted. On your own computer emails are written to `storage/logs/laravel.log`.
