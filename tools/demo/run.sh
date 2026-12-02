#!/usr/bin/env bash
# Demo panel for the screenshots. Usage: tools/demo/run.sh [start|stop]
# Builds a throwaway Laravel + Filament app in tools/demo/.app (git-ignored) that uses
# THIS checkout of the plugin, seeds made-up data and serves it on 127.0.0.1:8765.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
NAME=blackbox-demo
PORT="${DEMO_PORT:-8765}"
IMG=filament-blackbox-dev:latest

if [ "${1:-start}" = stop ]; then
  docker rm -f "$NAME" >/dev/null 2>&1 || true
  echo stopped
  exit 0
fi

docker build -q -t "$IMG" -f "$REPO/Dockerfile" "$REPO" >/dev/null
docker rm -f "$NAME" >/dev/null 2>&1 || true

docker run -d --name "$NAME" -u root -p "127.0.0.1:$PORT:8765" \
  -v "$REPO":/plugin -v "$HERE":/demo -w /demo -e COMPOSER_ALLOW_SUPERUSER=1 "$IMG" bash -lc '
set -e
if [ ! -f .app/artisan ]; then
  composer create-project laravel/laravel .app --prefer-dist -n --no-progress
  cd .app
  composer config repositories.blackbox "{\"type\":\"path\",\"url\":\"/plugin\",\"options\":{\"symlink\":true}}"
  composer config minimum-stability dev
  composer config prefer-stable true
  composer require "filament/filament:^5.11" "owen-it/laravel-auditing:^14.0" "redfieldchristabel/filament-blackbox:*@dev" -n -W --no-progress
  cd ..
fi
cd .app
cp -r /demo/stubs/. .
grep -q AdminPanelProvider bootstrap/providers.php || sed -i "s/return \[/return [\n    App\\\\Providers\\\\Filament\\\\AdminPanelProvider::class,/" bootstrap/providers.php
[ -f config/audit.php ] || php artisan vendor:publish --provider="OwenIt\Auditing\AuditingServiceProvider" --tag=config -n
ls database/migrations | grep -q create_audits || php artisan vendor:publish --provider="OwenIt\Auditing\AuditingServiceProvider" --tag=migrations -n
sed -i "s/'\''console'\'' => env(.AUDITING_CONSOLE., false)/'\''console'\'' => true/; s/'\''console'\'' => false/'\''console'\'' => true/" config/audit.php
sed -i "s/^APP_NAME=.*/APP_NAME=\"Acme Admin\"/; s/^APP_URL=.*/APP_URL=http:\/\/127.0.0.1:8765/; s/^APP_DEBUG=.*/APP_DEBUG=false/" .env
touch database/database.sqlite
php artisan optimize:clear -q
php artisan migrate:fresh --seed --force -n
php artisan filament:assets -q
php artisan storage:link -q || true
echo DEMO_READY
exec php artisan serve --host 0.0.0.0 --port 8765 --no-reload
' >/dev/null

echo "waiting for http://127.0.0.1:$PORT/admin/login ..."
for _ in $(seq 1 600); do
  if curl -fs -o /dev/null "http://127.0.0.1:$PORT/admin/login"; then echo "demo up: http://127.0.0.1:$PORT/admin (aisha@example.test / password)"; exit 0; fi
  if ! docker ps -q -f name="^$NAME\$" | grep -q .; then docker logs "$NAME" | tail -30; echo 'demo failed'; exit 1; fi
  sleep 2
done
docker logs "$NAME" | tail -30; echo 'demo timed out'; exit 1
