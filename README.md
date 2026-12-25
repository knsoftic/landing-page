# HiringPost website builder

A Laravel 12 app for [hiringpost.site](https://hiringpost.site).

Visitors request a subdomain on the home page and get an account with it. An admin approves or rejects the request under `/admin/requests`, and an approved subdomain belongs to the person who asked. The page builder for those subdomains comes next.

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

## Deploy

Push to `main`. The server runs `deploy.sh` every minute, which pulls new commits, installs packages, runs migrations and rebuilds the caches. To redeploy the current commit, for example after changing `.env` on the server, run `./deploy.sh --force` as the web user.

## Subdomains on the server

A `*` DNS record points every subdomain at the server, and `server/` holds the rest: `install.sh` gets the wildcard certificate, renews it daily when needed, and adds the nginx file. Run it as root once, and again after changing a file in that folder.
