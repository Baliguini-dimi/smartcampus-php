#!/usr/bin/env bash
# Tries SmartCampus without the demo mode, on this computer only: bash scripts/local.sh [port].
# Every start erases database/local.sqlite: the key that protects it lives as long as this process.
# Platform account: plateforme@example.test, password: essai-local-2026. It never exists anywhere else.
set -e
cd "$(dirname "$0")/.."
winget_php="$LOCALAPPDATA/Microsoft/WinGet/Packages/PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe"
[ -d "$winget_php" ] && PATH="$(cygpath -u "$winget_php"):$PATH"
port="${1:-4820}"
export APP_ENV=local APP_DEBUG=true APP_DEMO=false APP_URL="http://localhost:$port" LOG_CHANNEL=stderr BILLING_PROVIDER=simulation
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/local.sqlite" SESSION_DRIVER=file SESSION_COOKIE=smartcampus_local CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=log
command -v cygpath > /dev/null && export DB_DATABASE="$(cygpath -m "$DB_DATABASE")"
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
: > database/local.sqlite
php artisan migrate --force
php artisan tinker --execute="(new App\Models\User(['name' => 'Plateforme locale', 'email' => 'plateforme@example.test', 'password' => 'essai-local-2026']))->forceFill(['role' => App\Enums\Role::PlatformAdmin])->save();"
cd public
exec php -d opcache.enable_cli=1 -S "localhost:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
