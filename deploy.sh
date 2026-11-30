#!/usr/bin/env bash
set -euo pipefail
umask 022

site=/home/va-tracker/va-tracker.daviderosina.com
app="$site/app"
state="$site/.deploy"
repository="$state/repository.git"
php=/usr/bin/php8.5
composer=/usr/local/bin/composer
export PATH=/usr/local/bin:/usr/bin:/bin
export GIT_TERMINAL_PROMPT=0

exec 9>"$state/deploy.lock"
flock -n 9 || exit 0

git --git-dir="$repository" fetch --quiet --no-tags https://github.com/daveersn/Va-Tracker.git \
    '+refs/heads/main:refs/remotes/origin/main'
revision=$(git --git-dir="$repository" rev-parse refs/remotes/origin/main)
if [ -f "$state/deployed" ] && [ "$(cat "$state/deployed")" = "$revision" ]; then
    exit 0
fi

attempt="$state/attempt"
if [ -f "$attempt" ] && [ "$(cat "$attempt")" = "$revision" ] \
    && [ "$(( $(date +%s) - $(stat -c %Y "$attempt") ))" -lt 300 ]; then
    exit 0
fi

printf '%s\n' "$revision" > "$attempt"
echo "Deploying main at $revision with $("$php" -r 'echo PHP_VERSION;')"
build=$(mktemp -d "$state/build.XXXXXXXX")
cleanup() {
    local status=$?
    rm -rf -- "$build"
    if [ "$status" -ne 0 ]; then
        touch "$attempt"
        echo "Deploy failed for $revision" >&2
    fi
}
trap cleanup EXIT
trap 'exit 143' TERM
trap 'exit 130' INT

chmod 0755 "$build"
git --git-dir="$repository" archive "$revision" | tar -x -C "$build"
cd "$build"

cp .env.example .env
"$php" "$composer" install --no-interaction --no-ansi --prefer-dist --no-progress
"$php" artisan key:generate --no-interaction
"$php" vendor/bin/pest --compact
echo 'Tests completed successfully.'
"$php" "$composer" install --no-dev --no-interaction --no-ansi --prefer-dist --no-progress --optimize-autoloader
"$php" "$composer" check-platform-reqs --no-dev --no-interaction --no-ansi
npm ci --include=dev --no-audit --no-fund
npm run build
rm -f -- .env
ln -s "$site/shared/.env" .env
rm -rf -- storage/app storage/logs
ln -s "$site/shared/app" storage/app
ln -s "$site/shared/logs" storage/logs
ln -s "$site/shared/app/public" public/storage

if [ -f "$app/artisan" ] && [ ! -f "$app/storage/framework/down" ]; then
    (cd "$app" && "$php" artisan down --render=errors::503 --retry=30 --no-interaction)
fi
mkdir -p "$app"
rsync -rlpc --delay-updates --delete-delay \
    --exclude=/node_modules --exclude=/storage/framework/down --exclude=/storage/framework/maintenance.php "$build/" "$app/"
cd "$app"
"$php" artisan migrate --force --no-interaction
"$php" artisan optimize --no-interaction
"$php" artisan up --no-interaction

printf '%s\n' "$revision" > "$state/deployed"
rm -f -- "$attempt"
echo "Deployed $revision"
