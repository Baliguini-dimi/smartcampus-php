#!/bin/sh
# Starts the demo. Everything written since the last start is lost, on purpose.
set -e

# Sessions do not outlive the container either: a new key at each start is enough, and none is stored in the image.
key="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
sed -i "s|SMARTCAMPUS_KEY|$key|" bootstrap/cache/config.php
sed -i "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf

# The dates of the demo are those of the day the image was built: build it again to move them.
chown www-data:www-data database/* storage/logs
exec apache2-foreground
