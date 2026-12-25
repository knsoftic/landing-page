# HiringPost website builder

A Laravel 12 app for [hiringpost.site](https://hiringpost.site).

Planned: visitors request a subdomain, an admin approves it, and the owner then builds and publishes a site there with the page builder. Only the base Laravel project exists so far.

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

Run the tests with `php artisan test`.

## Deploy

Push to `main`. The server runs `deploy.sh` every minute, which pulls new commits, installs packages, runs migrations and rebuilds the caches. To redeploy the current commit, for example after changing `.env` on the server, run `./deploy.sh --force` as the web user.
