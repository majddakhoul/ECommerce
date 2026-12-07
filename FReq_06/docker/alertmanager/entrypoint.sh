#!/bin/sh
set -eu

CONFIG=/tmp/alertmanager.yml

sh /etc/alertmanager/render-config.sh > "$CONFIG"

channels="laravel log and admin feed"
grep -q 'name: telegram' "$CONFIG" && channels="$channels, telegram"
grep -q 'name: email' "$CONFIG" && channels="$channels, email"
echo "alertmanager channels: $channels"

exec /bin/alertmanager \
  --config.file="$CONFIG" \
  --storage.path=/alertmanager \
  --web.external-url=http://localhost:9093
