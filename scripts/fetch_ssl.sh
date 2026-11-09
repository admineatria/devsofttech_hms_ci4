#!/usr/bin/env bash
# ==============================================================================
# E-Atria HMS - Automated SSL Certificate Fetch & Reload Script
# ==============================================================================
# Downloads the latest wildcard SSL certificate (fullchain.pem & privkey.pem)
# for *.e-atria.net from https://ssl.e-atria.net, validates the certificate
# and private key pair, installs them into the target SSL directory, and
# gracefully reloads the web server (apache2 or httpd).
#
# Usage:
#   sudo bash scripts/fetch_ssl.sh
#
# Cron (Daily at 04:00 AM):
#   0 4 * * * /usr/local/bin/fetch_ssl.sh >> /var/log/eatria_ssl_sync.log 2>&1
# ==============================================================================

set -euo pipefail

REMOTE="${SSL_REMOTE_URL:-https://ssl.e-atria.net}"
CERT_DIR="${SSL_CERT_DIR:-/etc/letsencrypt/live/e-atria.net}"

# Check root privileges
if [ "$(id -u)" -ne 0 ]; then
    echo "[ERROR] This script must be run as root or with sudo." >&2
    exit 1
fi

# Skip overwriting if this host IS the origin Let's Encrypt server with symlinks to archive/
if [ -L "${CERT_DIR}/fullchain.pem" ] && [ -d "/etc/letsencrypt/archive/e-atria.net" ]; then
    echo "[INFO] Local Let's Encrypt archive detected at ${CERT_DIR}. Skipping remote fetch on origin server."
    if [ -x "/usr/local/bin/update_ssl_web.sh" ]; then
        /usr/local/bin/update_ssl_web.sh
    fi
    exit 0
fi

mkdir -p "$CERT_DIR"

TMP_CERT="$(mktemp)"
TMP_KEY="$(mktemp)"
trap 'rm -f "$TMP_CERT" "$TMP_KEY"' EXIT

echo "[INFO] Fetching SSL certificates from ${REMOTE}..."
if command -v curl &>/dev/null; then
    curl -fsSL "${REMOTE}/fullchain.xyz" -o "$TMP_CERT"
    curl -fsSL "${REMOTE}/privkey.xyz" -o "$TMP_KEY"
elif command -v wget &>/dev/null; then
    wget -q "${REMOTE}/fullchain.xyz" -O "$TMP_CERT"
    wget -q "${REMOTE}/privkey.xyz" -O "$TMP_KEY"
else
    echo "[ERROR] Neither curl nor wget is installed." >&2
    exit 1
fi

# Validate downloaded X.509 certificate and private key before replacing live files
if ! openssl x509 -in "$TMP_CERT" -noout &>/dev/null; then
    echo "[ERROR] Downloaded fullchain.xyz is not a valid X.509 certificate. Aborting." >&2
    exit 1
fi

if ! openssl pkey -in "$TMP_KEY" -noout &>/dev/null; then
    echo "[ERROR] Downloaded privkey.xyz is not a valid private key. Aborting." >&2
    exit 1
fi

# Install certificates to primary Ubuntu/Let's Encrypt path
cp "$TMP_CERT" "${CERT_DIR}/fullchain.pem"
cp "$TMP_KEY" "${CERT_DIR}/privkey.pem"
chown root:root "${CERT_DIR}/fullchain.pem" "${CERT_DIR}/privkey.pem"
chmod 644 "${CERT_DIR}/fullchain.pem"
chmod 600 "${CERT_DIR}/privkey.pem"

# Also sync legacy RHEL/CentOS path if present
if [ -d "/etc/pki/tls/certs/e-atria" ] || [ -d "/etc/pki/tls/e-atria" ]; then
    mkdir -p /etc/pki/tls/certs/e-atria /etc/pki/tls/e-atria
    cp "$TMP_CERT" /etc/pki/tls/certs/e-atria/fullchain.pem
    cp "$TMP_KEY" /etc/pki/tls/e-atria/privkey.pem
    chown root:root /etc/pki/tls/certs/e-atria/fullchain.pem /etc/pki/tls/e-atria/privkey.pem
    chmod 644 /etc/pki/tls/certs/e-atria/fullchain.pem
    chmod 600 /etc/pki/tls/e-atria/privkey.pem
fi

# Reload Apache (Ubuntu/Debian apache2 or RHEL/CentOS httpd)
if systemctl is-active --quiet apache2 2>/dev/null; then
    apache2ctl configtest && systemctl reload apache2
    echo "[SUCCESS] SSL certs updated in ${CERT_DIR} and apache2 reloaded at $(date)"
elif systemctl is-active --quiet httpd 2>/dev/null; then
    systemctl reload httpd
    echo "[SUCCESS] SSL certs updated in ${CERT_DIR} and httpd reloaded at $(date)"
else
    echo "[SUCCESS] SSL certs updated in ${CERT_DIR} at $(date) (Web server not currently active)"
fi

