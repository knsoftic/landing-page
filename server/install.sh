#!/usr/bin/env bash
# Sets up the subdomains on the aaPanel server: certificate, daily renewal and nginx.
# Run once as root, and again after changing a file in this folder.
set -euo pipefail
cd "$(dirname "$(readlink -f "$0")")"

# Root runs a copy, because the web user can change the files in the site folder.
install -d -m 700 /root/hiringpost
install -m 600 renew_wildcard_cert.py /root/hiringpost/renew_wildcard_cert.py
btpython /root/hiringpost/renew_wildcard_cert.py

echo '17 4 * * * root /usr/bin/btpython /root/hiringpost/renew_wildcard_cert.py >> /var/log/hiringpost-ssl.log 2>&1' > /etc/cron.d/hiringpost-ssl
chmod 644 /etc/cron.d/hiringpost-ssl

VHOST=/www/server/panel/vhost/nginx/hiringpost-subdomains.conf
install -m 644 hiringpost-subdomains.conf "$VHOST"
if ! /www/server/nginx/sbin/nginx -t; then
    rm -f "$VHOST"
    echo 'nginx refused the new file, so it was removed again.'
    exit 1
fi
/www/server/nginx/sbin/nginx -s reload
echo 'Subdomains are ready.'
