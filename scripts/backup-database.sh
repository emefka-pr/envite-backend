#!/usr/bin/env bash
# Backup database MySQL ke file terkompresi.
# Baca konfigurasi dari .env (DB_DATABASE, DB_HOST, DB_USERNAME, DB_PASSWORD).
# Output: ./backups/backup-YYYYMMDD-HHMMSS.sql.gz
set -euo pipefail

cd "$(dirname "$0")/.."

ENV_FILE=".env"
BACKUP_DIR="backups"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
OUT_FILE="${BACKUP_DIR}/backup-${TIMESTAMP}.sql.gz"

read_env() {
    grep -E "^$1=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- | tr -d '"' | tr -d "'"
}

DB_DATABASE="$(read_env DB_DATABASE)"
DB_HOST="$(read_env DB_HOST)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"
DB_PORT="$(read_env DB_PORT)"

: "${DB_DATABASE:?DB_DATABASE tidak ditemukan di .env}"
: "${DB_USERNAME:?DB_USERNAME tidak ditemukan di .env}"

mkdir -p "$BACKUP_DIR"

echo "Membuat backup ${DB_DATABASE} dari ${DB_HOST:-localhost}..."

export MYSQL_PWD="${DB_PASSWORD:-}"

mysqldump \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --host="${DB_HOST:-127.0.0.1}" \
    --port="${DB_PORT:-3306}" \
    --user="$DB_USERNAME" \
    "$DB_DATABASE" | gzip > "$OUT_FILE"

unset MYSQL_PWD

echo "Backup selesai: $OUT_FILE"
ls -lh "$OUT_FILE"

# Hapus backup lebih dari 30 hari di folder ini (konservatif: hanya pola backup-*.sql.gz)
find "$BACKUP_DIR" -name 'backup-*.sql.gz' -mtime +30 -print -delete
