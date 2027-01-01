#!/usr/bin/env bash
# 1-Command Installer for E-Atria Multi-Tenant HMIS Background AI Agent (`eatria-hms-agent.service`)
# Supports Ubuntu/Debian and CentOS/RHEL. Keeps all existing ABDM cron jobs 100% untouched.
#
# Usage:
#   sudo bash scripts/hms_agent/install.sh /var/www/html/hms_etria

set -euo pipefail

PRIMARY_HMIS="${1:-/var/www/html/hms_etria}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
AGENT_HOME="/opt/eatria-hms-agent"
CONFIG_DIR="/etc/eatria-hms-agent"

echo "=== 1. Installing system OCR dependencies (Tesseract + Python3 venv) ==="
if command -v apt-get >/dev/null 2>&1; then
    export DEBIAN_FRONTEND=noninteractive
    apt-get update --allow-releaseinfo-change -qq || true
    apt-get install -y -qq tesseract-ocr python3-venv python3-pip
elif command -v dnf >/dev/null 2>&1; then
    dnf install -y -q tesseract python3 python3-pip
elif command -v yum >/dev/null 2>&1; then
    yum install -y -q tesseract python3 python3-pip
fi

echo "=== 2. Setting up Python venv in $AGENT_HOME ==="
mkdir -p "$AGENT_HOME" "$CONFIG_DIR"
if [ ! -d "$AGENT_HOME/venv" ]; then
    python3 -m venv "$AGENT_HOME/venv"
fi
"$AGENT_HOME/venv/bin/pip" install --quiet --upgrade pip
"$AGENT_HOME/venv/bin/pip" install --quiet -r "$SCRIPT_DIR/requirements.txt"

echo "=== 3. Linking agent code (auto-updates whenever HMIS updates!) ==="
ln -sfn "$SCRIPT_DIR" "$AGENT_HOME/src"

echo "=== 4. Installing PuTTY CLI (/usr/local/bin/eatria-agent) ==="
cat > /usr/local/bin/eatria-agent <<'EOF'
#!/usr/bin/env bash
exec /opt/eatria-hms-agent/venv/bin/python /opt/eatria-hms-agent/src/eatria_agent_cli.py "$@"
EOF
chmod +x /usr/local/bin/eatria-agent

echo "=== 5. Installing systemd service (eatria-hms-agent.service) ==="
cat > /etc/systemd/system/eatria-hms-agent.service <<'EOF'
[Unit]
Description=E-Atria Multi-Tenant HMIS Background AI & Local OCR Agent
After=network.target mysql.service mariadb.service

[Service]
Type=simple
User=www-data
Group=www-data
Nice=10
WorkingDirectory=/opt/eatria-hms-agent/src
ExecStart=/opt/eatria-hms-agent/venv/bin/python /opt/eatria-hms-agent/src/agent_daemon.py
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
EOF

chown -R www-data:www-data "$AGENT_HOME" "$CONFIG_DIR"
systemctl daemon-reload
systemctl enable eatria-hms-agent.service

if [ -d "$PRIMARY_HMIS" ]; then
    echo "=== 6. Registering primary HMIS instance: $PRIMARY_HMIS ==="
    /usr/local/bin/eatria-agent add "$PRIMARY_HMIS"
fi

systemctl restart eatria-hms-agent.service
sleep 2
systemctl is-active eatria-hms-agent.service
/usr/local/bin/eatria-agent status
echo "=== EATRIA HMS AGENT INSTALLED SUCCESSFULLY ==="
