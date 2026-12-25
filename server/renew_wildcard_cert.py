"""Gets and renews the certificate for *.hiringpost.site.

Let's Encrypt only gives wildcard certificates after a DNS check. The domain's DNS runs on this
server (PowerDNS with zone files, managed by aaPanel's DNS Manager), which aaPanel cannot use for
that check by itself. So this script uses aaPanel's own Let's Encrypt client and account, and puts
the check record in the zone file for a moment.

Run as root by cron with aaPanel's Python (btpython). Does nothing until 30 days before expiry.
"""
import os
import subprocess
import sys

ZONE = 'hiringpost.site'
ZONE_FILE = '/var/named/chroot/var/named/hiringpost.site.zone'
CERT_DIR = '/etc/ssl/hiringpost-subdomains'
FULLCHAIN = CERT_DIR + '/fullchain.pem'
KEY = CERT_DIR + '/privkey.pem'
NGINX = '/www/server/nginx/sbin/nginx'
RENEW_BEFORE = 30 * 86400

PANEL = '/www/server/panel'
os.chdir(PANEL)
sys.path[:0] = [PANEL, PANEL + '/class_v2', PANEL + '/class']

import acme_v2 as panel_acme  # noqa: E402


def publish(values):
    """Replaces the check records in the zone file and tells PowerDNS to read it again."""
    with open(ZONE_FILE) as f:
        lines = [line for line in f.read().splitlines() if not line.startswith('_acme-challenge\t')]
    lines += ['_acme-challenge\t60\tIN\tTXT\t"%s"' % value for value in values]
    with open(ZONE_FILE, 'w') as f:
        f.write('\n'.join(lines) + '\n')
    subprocess.run(['pdns_control', 'bind-reload-now', ZONE], check=True)
    subprocess.run(['pdns_control', 'purge', ZONE + '$'], check=True)


class WildcardOrder(panel_acme.acme_v2):
    def __init__(self):
        super().__init__()
        self.values = []

    def create_dns_record(self, auth_to, domain, dns_value):
        self.values.append(dns_value)
        publish(self.values)

    def remove_dns_record(self):
        if self.values:
            self.values = []
            publish([])

    def save_cert(self, cert, index):
        """The panel would copy the certificate to its own sites; it is only for the subdomains."""

    def forget(self, domains):
        """Drops the order, so the panel's own renewal job does not try to renew it."""
        orders = self._config.get('orders', {})
        for index in [i for i, order in orders.items() if order.get('domains') == domains]:
            del orders[index]
        self.save_config()


def still_valid():
    return os.path.exists(FULLCHAIN) and subprocess.run(
        ['openssl', 'x509', '-checkend', str(RENEW_BEFORE), '-noout', '-in', FULLCHAIN],
        stdout=subprocess.DEVNULL,
    ).returncode == 0


def write(path, text):
    temporary = path + '.new'
    with os.fdopen(os.open(temporary, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600), 'w') as f:
        f.write(text.strip() + '\n')
    os.replace(temporary, path)


def main():
    if still_valid():
        return 0

    domains = ['*.' + ZONE]
    order = WildcardOrder()
    try:
        cert = order.apply_cert(domains, 'dns', 'ZoneFile|local|local')
    finally:
        order.remove_dns_record()
        order.forget(domains)

    if not cert.get('status'):
        print('Could not get the certificate:', cert.get('msg'))
        return 1

    os.makedirs(CERT_DIR, mode=0o700, exist_ok=True)
    write(KEY, cert['private_key'])
    write(FULLCHAIN, cert['cert'].strip() + '\n' + cert['root'])
    print('New certificate saved in', CERT_DIR)

    subprocess.run([NGINX, '-t'], check=True)
    subprocess.run([NGINX, '-s', 'reload'], check=True)
    return 0


if __name__ == '__main__':
    sys.exit(main())
