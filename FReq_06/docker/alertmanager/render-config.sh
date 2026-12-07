#!/bin/sh
set -eu

: "${ALERT_WEBHOOK_URL:=http://nginx:8000/api/v6/alerts/webhook}"
: "${ALERT_WEBHOOK_TOKEN:=change-me-alert-token}"
: "${ALERT_SMTP_USER:=}"
: "${ALERT_SMTP_PASSWORD:=}"
: "${ALERT_EMAIL_TO:=}"
: "${ALERT_SMTP_HOST:=mailpit:1025}"
: "${ALERT_SMTP_REQUIRE_TLS:=false}"
: "${ALERT_EMAIL_FROM:=alerts@ecommerce.local}"
: "${TELEGRAM_BOT_TOKEN:=}"
: "${TELEGRAM_CHAT_ID:=}"

quote() {
  printf '"%s"' "$(printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g')"
}

credentials_set() {
  [ -n "$ALERT_SMTP_USER" ] && [ -n "$ALERT_SMTP_PASSWORD" ]
}

local_catcher() {
  case "$ALERT_SMTP_HOST" in
    mailpit:*) return 0 ;;
    *) return 1 ;;
  esac
}

email_enabled() {
  [ -n "$ALERT_EMAIL_TO" ] || return 1
  credentials_set || local_catcher
}

email_from() {
  if credentials_set; then printf '%s' "$ALERT_SMTP_USER"; else printf '%s' "$ALERT_EMAIL_FROM"; fi
}

telegram_enabled() {
  [ -n "$TELEGRAM_BOT_TOKEN" ] && [ -n "$TELEGRAM_CHAT_ID" ] && printf '%s' "$TELEGRAM_CHAT_ID" | grep -Eq '^-?[0-9]+$'
}

cat <<EOF
global:
  resolve_timeout: 5m

route:
  receiver: laravel
  group_by: ["alertname", "instance"]
  group_wait: 10s
  group_interval: 1m
  repeat_interval: 1h
  routes:
EOF

if telegram_enabled; then
  cat <<EOF
    - receiver: telegram
      continue: true
EOF
fi

if email_enabled; then
  cat <<EOF
    - receiver: email
      matchers:
        - severity =~ "critical|warning"
      continue: true
EOF
fi

cat <<EOF
    - receiver: laravel

receivers:
  - name: laravel
    webhook_configs:
      - url: $(quote "$ALERT_WEBHOOK_URL")
        send_resolved: true
        max_alerts: 20
        http_config:
          authorization:
            type: Bearer
            credentials: $(quote "$ALERT_WEBHOOK_TOKEN")
EOF

if telegram_enabled; then
  cat <<EOF

  - name: telegram
    telegram_configs:
      - bot_token: $(quote "$TELEGRAM_BOT_TOKEN")
        chat_id: $TELEGRAM_CHAT_ID
        parse_mode: HTML
        send_resolved: true
EOF
fi

if email_enabled; then
  cat <<EOF

  - name: email
    email_configs:
      - to: $(quote "$ALERT_EMAIL_TO")
        from: $(quote "$(email_from)")
        smarthost: $(quote "$ALERT_SMTP_HOST")
EOF
  if credentials_set; then
    cat <<EOF
        auth_username: $(quote "$ALERT_SMTP_USER")
        auth_password: $(quote "$ALERT_SMTP_PASSWORD")
EOF
  fi
  cat <<EOF
        require_tls: $ALERT_SMTP_REQUIRE_TLS
        send_resolved: true
EOF
fi
