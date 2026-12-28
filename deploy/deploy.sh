#!/usr/bin/env bash
# Deploy the latest commit on GitHub main to the production site.
# Usage: bash deploy.sh [--auto]
# --auto is used by cron and skips a commit that already failed.
set -euo pipefail
umask 077

repo_url=https://github.com/kass2024/XanderHomecare.git
branch=main
site=https://xanderhomecare.com
app=$HOME/xander-care-app
docroot=$HOME/xanderhomecare.com
shared=$app/shared
db=$shared/private/xander-care.sqlite
mirror=$app/repo.git
state=$app/deploy
php=/usr/local/bin/php
keep=3
mode=${1:-}

mkdir -p "$state" "$app/backups" "$app/releases"
exec 9>"$state/lock"
if ! flock -n 9; then
    echo "Another deployment is running."
    exit 0
fi

export GIT_TERMINAL_PROMPT=0
target=$(git ls-remote "$repo_url" "refs/heads/$branch" | cut -f1)
[[ "$target" =~ ^[0-9a-f]{40}$ ]] || { echo "Could not read $branch from GitHub." >&2; exit 1; }

current=$(cat "$app/current/REVISION" 2>/dev/null || true)
if [ "$target" = "$current" ]; then
    [ "$mode" = --auto ] || echo "Server is up to date at $target."
    exit 0
fi
if [ "$mode" = --auto ] && [ "$target" = "$(cat "$state/failed" 2>/dev/null || true)" ]; then
    exit 0
fi

echo "$(date -u +%FT%TZ) Deploying $target"
tag=git-${target:0:12}
release=$app/releases/$tag
prev=$(readlink -f "$app/current")
check=$state/check.php

cleanup() {
    status=$?
    rm -f "$check"
    if [ "$(readlink "$app/current")" != "releases/$tag" ]; then
        rm -rf -- "$release"
        echo "$target" > "$state/failed"
        echo "Deployment of $target failed. The previous release is still live." >&2
        [ "$status" -ne 0 ] || status=1
    fi
    exit "$status"
}
rm -rf -- "$release"
trap cleanup EXIT

[ -d "$mirror" ] || git init --quiet --bare "$mirror"
git --git-dir="$mirror" fetch --quiet --depth=1 "$repo_url" "+refs/heads/$branch:refs/heads/$branch"
test "$(git --git-dir="$mirror" rev-parse "refs/heads/$branch")" = "$target"

mkdir "$release"
git --git-dir="$mirror" archive "$target" | tar -x -C "$release"
rm -rf "$release/storage"
mkdir -p "$release/bootstrap/cache"
ln -s "$shared/storage" "$release/storage"
ln -s "$shared/.env" "$release/.env"
echo "$target" > "$release/REVISION"

cd "$release"
test -s public/build/manifest.json

if cmp -s <(tr -d '\r' < "$prev/composer.lock") composer.lock; then
    cp -al "$prev/vendor" vendor
else
    if [ ! -s "$state/composer.phar" ]; then
        curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$state/composer.phar"
        expected=$(curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256sum | cut -d' ' -f1)
        echo "$expected  $state/composer.phar" | sha256sum -c - || { rm -f "$state/composer.phar"; exit 1; }
    fi
    COMPOSER_HOME=$state/composer COMPOSER_CACHE_DIR=$state/composer-cache \
        "$php" "$state/composer.phar" install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
    rm -rf "$state/composer-cache"
fi

find app config routes database/migrations bootstrap -path bootstrap/cache -prune -o -name '*.php' -print0 \
    | xargs -0 -P4 -n1 "$php" -l > /dev/null

sqlite3 "$db" ".backup '$app/backups/database-before-$tag.sqlite'"
sqlite3 "$app/backups/database-before-$tag.sqlite" 'PRAGMA integrity_check;' | grep -qx ok

"$php" artisan package:discover --no-ansi
"$php" artisan migrate --force --no-ansi
"$php" artisan config:cache --no-ansi
"$php" artisan view:cache --no-ansi

cat > "$check" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/', '/about', '/services', '/for-families', '/careers', '/contact', '/community-survey', '/admin/login'] as $path) {
    $response = $kernel->handle(Illuminate\Http\Request::create('https://xanderhomecare.com'.$path));
    if ($response->getStatusCode() !== 200) {
        fwrite(STDERR, "$path returned {$response->getStatusCode()}\n");
        exit(1);
    }
}
echo "Staged pages rendered.\n";
PHP
"$php" "$check"
sqlite3 "$db" 'PRAGMA integrity_check;' | grep -qx ok

(
    umask 022
    for asset in build images licenses video; do
        mkdir -p "$docroot/$asset"
        cp -R "$release/public/$asset/." "$docroot/$asset/"
        find "$docroot/$asset" -type d -exec chmod 755 {} +
        find "$docroot/$asset" -type f -exec chmod 644 {} +
    done
    install -m 644 "$release/public/favicon.png" "$docroot/favicon.png"
    if ! cmp -s <(tr -d '\r' < "$prev/public/.htaccess") "$release/public/.htaccess" && grep -q '^# BEGIN XANDER CARE$' "$docroot/.htaccess"; then
        cp "$docroot/.htaccess" "$app/backups/htaccess-before-$tag"
        {
            sed '/^# BEGIN XANDER CARE$/,/^# END XANDER CARE$/d' "$docroot/.htaccess"
            printf '# BEGIN XANDER CARE\nDirectoryIndex index.php\n'
            printf '<IfModule mod_authz_core.c>\n    <FilesMatch "^\\.">\n        Require all denied\n    </FilesMatch>\n</IfModule>\n'
            cat "$release/public/.htaccess"
            printf '\n# END XANDER CARE\n'
        } > "$docroot/.htaccess.new"
        chmod 644 "$docroot/.htaccess.new"
        mv -f "$docroot/.htaccess.new" "$docroot/.htaccess"
    fi
)

echo "$prev" > "$app/backups/current-before-$tag.txt"
ln -sfn "releases/$tag" "$app/.switch-$tag"
mv -Tf "$app/.switch-$tag" "$app/current"

if ! curl -fsS -o /dev/null --max-time 30 --retry 2 "$site/up"; then
    ln -sfn "releases/$(basename "$prev")" "$app/.switch-$tag"
    mv -Tf "$app/.switch-$tag" "$app/current"
    echo "Health check failed; restored the previous release." >&2
    exit 1
fi

rm -f "$state/failed"
install -m 700 "$release/deploy/deploy.sh" "$state/deploy.sh.new"
mv -f "$state/deploy.sh.new" "$state/deploy.sh"

# Keep the newest releases so the hosting file limit is not exhausted.
cd "$app/releases"
ls -1t | tail -n +$((keep + 1)) | while read -r old; do
    [ "$old" = "$tag" ] || rm -rf -- "$app/releases/$old"
done
ls -1t "$app/backups"/database-before-git-*.sqlite 2>/dev/null | tail -n +11 | xargs -r rm -f --
ls -1t "$app/backups"/current-before-git-*.txt 2>/dev/null | tail -n +11 | xargs -r rm -f --

echo "$(date -u +%FT%TZ) Live release is now $target"
