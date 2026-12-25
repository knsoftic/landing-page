#!/usr/bin/env bash
# Lets the app send email from no-reply@hiringpost.site through this server's Postfix.
# Makes the DKIM key once, adds the SPF, DKIM and DMARC records, and switches the app to it.
# Run as root. Safe to run again. Changes nothing in Postfix or in other domains.
set -euo pipefail

DOMAIN=hiringpost.site
IP=187.77.138.214
SELECTOR=hp1
APP=/www/wwwroot/hiringpost.site
KEY=$APP/storage/app/private/dkim.pem
ZONE_FILE=/var/named/chroot/var/named/$DOMAIN.zone

if [ ! -s "$KEY" ]; then
    (umask 077 && openssl genrsa -out "$KEY" 2048 2>/dev/null)
fi
chown www:www "$KEY"
chmod 600 "$KEY"

# One DNS string holds at most 255 characters, so the key is split.
PUBLIC=$(openssl rsa -in "$KEY" -pubout -outform DER 2>/dev/null | base64 -w0)
DKIM=$(printf 'v=DKIM1; k=rsa; p=%s' "$PUBLIC" | fold -w 250 | sed 's/.*/"&"/' | paste -sd' ')

cp -a "$ZONE_FILE" "/root/$DOMAIN.zone.before-mail"
{
    grep -vE "^(_dmarc|$SELECTOR\._domainkey)[[:space:]]|^$DOMAIN\.[[:space:]].*TXT.*v=spf1" "$ZONE_FILE"
    printf '%s.\t600\tIN\tTXT\t"v=spf1 ip4:%s ~all"\n' "$DOMAIN" "$IP"
    printf '%s._domainkey\t600\tIN\tTXT\t%s\n' "$SELECTOR" "$DKIM"
    printf '_dmarc\t600\tIN\tTXT\t"v=DMARC1; p=none"\n'
} > "$ZONE_FILE.new"
cat "$ZONE_FILE.new" > "$ZONE_FILE"
rm -f "$ZONE_FILE.new"
pdns_control bind-reload-now "$DOMAIN"
pdns_control purge "$DOMAIN\$" > /dev/null

set_env() {
    sed -i "/^$1=/d" "$APP/.env"
    printf '%s="%s"\n' "$1" "$2" >> "$APP/.env"
}
set_env MAIL_MAILER server
set_env MAIL_FROM_ADDRESS "no-reply@$DOMAIN"
runuser -u www -- env HOME=/home/www /www/server/php/84/bin/php "$APP/artisan" config:cache
echo 'Mail is ready.'
