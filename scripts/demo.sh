#!/usr/bin/env bash
# Runs the demo on this computer: bash scripts/demo.sh [port]. Add FRESH=1 to rebuild its data.
# Uses no environment file: the key below lives as long as this process.
set -e
cd "$(dirname "$0")/.."
winget_php="$LOCALAPPDATA/Microsoft/WinGet/Packages/PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe"
[ -d "$winget_php" ] && PATH="$(cygpath -u "$winget_php"):$PATH"
port="${1:-4800}"
export APP_ENV=production APP_DEBUG=true APP_DEMO=true APP_URL="http://localhost:$port" LOG_CHANNEL=stderr
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/demo.sqlite" SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=log
command -v cygpath > /dev/null && export DB_DATABASE="$(cygpath -m "$DB_DATABASE")"
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
if [ -n "$FRESH" ] || [ ! -s database/demo.sqlite ]; then
    : > database/demo.sqlite
    php -d memory_limit=1G artisan migrate --seed --force
fi
php artisan demo:refresh
cd public
exec php -d opcache.enable_cli=1 -S "localhost:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
