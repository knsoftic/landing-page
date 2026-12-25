#!/usr/bin/env bash
# Deploys the latest commit of the main branch on the server.
# Run as the web user from any folder. Does nothing when already up to date;
# pass --force to redeploy the current commit.
set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"

PHP="${PHP_BIN:-/www/server/php/84/bin/php}"
COMPOSER="${COMPOSER_BIN:-/usr/local/bin/composer}"
BRANCH="${DEPLOY_BRANCH:-main}"

# Only one deploy at a time.
exec 9>.git/deploy.lock
flock -n 9 || exit 0

git fetch --quiet origin "$BRANCH"
if [ "$(git rev-parse HEAD)" = "$(git rev-parse "origin/$BRANCH")" ] \
    && [ -f .git/deploy.done ] \
    && [ "$(cat .git/deploy.done)" = "$(git rev-parse HEAD)" ] \
    && [ "${1:-}" != "--force" ]; then
    exit 0
fi

git reset --quiet --hard "origin/$BRANCH"
"$PHP" "$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
"$PHP" artisan migrate --force
"$PHP" artisan optimize

git rev-parse HEAD > .git/deploy.done
echo "$(date '+%F %T') deployed $(git rev-parse --short HEAD)"
