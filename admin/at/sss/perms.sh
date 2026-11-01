#!/bin/bash
set -euo pipefail

# This script changes bind-mount ownership and must run as root.
if [[ $EUID -ne 0 ]]; then
    echo "Ошибка: запустите скрипт через sudo" >&2
    exit 1
fi

BASE_DIR="."

# Numeric IDs used by the corresponding container processes.
ALINA_USER_PHP=33
ALINA_GROUP_PHP=33
ALINA_USER_NGINX=101
ALINA_GROUP_NGINX=101
ALINA_USER_MYSQL=999
ALINA_GROUP_MYSQL=999

ALINA_DIR=755
ALINA_FILE=644

ALINA_PERMISSIONS() {
    local U=$1
    local G=$2
    local P="$BASE_DIR/$3"
    local PERM_DIR="${4:-$ALINA_DIR}"
    local PERM_FIL="${5:-$ALINA_FILE}"
    local SETGID="${6:-yes}"

    if [[ ! -e "$P" ]]; then
        echo "WARNING: '$P' not found, skipped." >&2
        return 0
    fi

    chown -R "$U:$G" "$P"

    if [[ "$SETGID" == "yes" ]]; then
        find "$P" "(" -type d -exec chmod "$PERM_DIR" "{}" ";" -exec chmod g+s "{}" ";" ")" -o "(" -type f -exec chmod "$PERM_FIL" "{}" ";" ")"
    else
        find "$P" "(" -type d -exec chmod "$PERM_DIR" "{}" ";" ")" -o "(" -type f -exec chmod "$PERM_FIL" "{}" ";" ")"
    fi
}

# === MySQL ===
# Apply shared database permissions first, then protect the MySQL data directory.
ALINA_PERMISSIONS "$ALINA_USER_MYSQL" "$ALINA_GROUP_MYSQL" "database"
ALINA_PERMISSIONS "$ALINA_USER_MYSQL" "$ALINA_GROUP_MYSQL" "database/mysql" 700 660 no
ALINA_PERMISSIONS "$ALINA_USER_MYSQL" "$ALINA_GROUP_MYSQL" "server/var/log/mysql" 775 664 yes

# === PHP ===
ALINA_PERMISSIONS "$ALINA_USER_PHP" "$ALINA_GROUP_PHP" "server/var/log/php" 775 664 yes
ALINA_PERMISSIONS "$ALINA_USER_PHP" "$ALINA_GROUP_PHP" "server/var/www"
ALINA_PERMISSIONS "$ALINA_USER_PHP" "$ALINA_GROUP_PHP" "server/srv/alina"
ALINA_PERMISSIONS "$ALINA_USER_PHP" "$ALINA_GROUP_PHP" "server/srv/alina_consumers"

# === NGINX ===
ALINA_PERMISSIONS "$ALINA_USER_NGINX" "$ALINA_GROUP_NGINX" "server/var/log/nginx" 775 664 yes
ALINA_PERMISSIONS "$ALINA_USER_NGINX" "$ALINA_GROUP_NGINX" "server/var/log/letsencrypt" 750 640 yes
ALINA_PERMISSIONS "$ALINA_USER_NGINX" "$ALINA_GROUP_NGINX" "server/etc/nginx"
ALINA_PERMISSIONS "$ALINA_USER_NGINX" "$ALINA_GROUP_NGINX" "server/etc/letsencrypt" 750 640 yes
ALINA_PERMISSIONS "$ALINA_USER_NGINX" "$ALINA_GROUP_NGINX" "server/srv/sewa/cert005gemini"

# === Signaling service ===
# Do not recursively normalize this source repository: it contains .git,
# node_modules, and executable files whose modes must remain intact.
ALINA_SIGNAL_DIR="$BASE_DIR/../ALINA_V/020.d"

if [[ -d "$ALINA_SIGNAL_DIR" ]]; then
    chmod 750 "$ALINA_SIGNAL_DIR"

    chmod 640 \
        "$ALINA_SIGNAL_DIR/server.js" \
        "$ALINA_SIGNAL_DIR/package.json" \
        "$ALINA_SIGNAL_DIR/package-lock.json" \
        "$ALINA_SIGNAL_DIR/cert.pem"

    chmod 600 "$ALINA_SIGNAL_DIR/key.pem"
else
    echo "WARNING: '$ALINA_SIGNAL_DIR' not found, skipped." >&2
fi
