#!/usr/bin/env bash
set -euo pipefail

SERVER_HOST="103.164.231.55"
SERVER_PORT="5615"
SERVER_USER="root"
XAMPP_DUMP="/Applications/XAMPP/xamppfiles/bin/mysqldump"
XAMPP_SOCK="/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock"
LOCAL_DB="jastipkuy"
TMP_SQL="/tmp/jastipkuy-sync.sql"

cleanup() {
  rm -f "$TMP_SQL"
}
trap cleanup EXIT

echo "=================================================="
echo "  SYNC DATABASE XAMPP LOKAL -> SERVER KANTOR"
echo "=================================================="

if [ ! -S "$XAMPP_SOCK" ]; then
  echo "ERROR: MySQL XAMPP belum jalan ($XAMPP_SOCK tidak ditemukan)."
  echo "Silakan Start MySQL di aplikasi XAMPP terlebih dahulu, lalu ulangi."
  exit 1
fi

echo "[1/3] Mengexport database lokal '$LOCAL_DB'..."
"$XAMPP_DUMP" -u root --socket="$XAMPP_SOCK" --single-transaction --no-tablespaces "$LOCAL_DB" > "$TMP_SQL"

if [ ! -s "$TMP_SQL" ]; then
  echo "ERROR: Hasil export database kosong."
  exit 1
fi

sed -i '' '/enable the sandbox mode/d' "$TMP_SQL"
echo "      Berhasil export ($(du -h "$TMP_SQL" | awk '{print $1}'))."

echo "[2/3] Mengirim file SQL ke server (masukkan password SSH jika diminta)..."
scp -P "$SERVER_PORT" "$TMP_SQL" "${SERVER_USER}@${SERVER_HOST}:/tmp/jastipkuy-sync.sql"

echo "[3/3] Mengimport ke database server (masukkan password SSH jika diminta)..."
ssh -t -p "$SERVER_PORT" "${SERVER_USER}@${SERVER_HOST}" '
  set -e
  cd /var/www/jastip-store
  DB_HOST=$(grep "^DB_HOST=" .env | head -n1 | cut -d "=" -f2- | tr -d "\r\"")
  DB_PORT=$(grep "^DB_PORT=" .env | head -n1 | cut -d "=" -f2- | tr -d "\r\"")
  DB_NAME=$(grep "^DB_DATABASE=" .env | head -n1 | cut -d "=" -f2- | tr -d "\r\"")
  DB_USER=$(grep "^DB_USERNAME=" .env | head -n1 | cut -d "=" -f2- | tr -d "\r\"")
  DB_PASS=$(grep "^DB_PASSWORD=" .env | head -n1 | cut -d "=" -f2- | tr -d "\r\"")
  MYSQL_PWD="$DB_PASS" mysql -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "$DB_USER" "$DB_NAME" < /tmp/jastipkuy-sync.sql
  rm -f /tmp/jastipkuy-sync.sql
  sed -i "s|^APP_URL=.*|APP_URL=https://jastipku.sambunginyuk.my.id|" .env
  php artisan migrate --force
  php artisan config:clear
  php artisan cache:clear
  echo "Database server selesai di-update!"
'

echo "=================================================="
echo "  SELESAI! Silakan cek login di browser."
echo "=================================================="

