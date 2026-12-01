#!/usr/bin/env bash
# Backup harian Aplikasi Sekolah: basis data (pg_dump, dikompres, dienkripsi GPG) + lampiran izin (tar, dienkripsi).
# Pasang di cron root: 15 2 * * * /usr/local/bin/namche-backup.sh >> /var/log/namche-backup.log 2>&1
# Variabel (bawaan di kanan):
#   DB_NAME=namche_app  APP_DIR=/var/www/namche_app  BACKUP_DIR=/var/backups/namche  RETENSI_HARI=14
#   PASSFILE=/root/.namche-backup-pass (frasa sandi GPG, chmod 600; SIMPAN SALINANNYA DI TEMPAT LAIN)
#   PG_SUDO_USER=postgres (kosongkan untuk memakai PG* env tanpa sudo, mis. di CI)
#   SALIN_KE="" (tujuan rclone, mis. remote:namche-backup; kosong = tidak disalin keluar server)
#   PING_URL="" (URL pemantau uptime yang dipanggil bila sukses)
set -euo pipefail

DB_NAME="${DB_NAME:-namche_app}"
APP_DIR="${APP_DIR:-/var/www/namche_app}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/namche}"
RETENSI_HARI="${RETENSI_HARI:-14}"
PASSFILE="${PASSFILE:-/root/.namche-backup-pass}"
PG_SUDO_USER="${PG_SUDO_USER-postgres}"
STAMP="$(date +%F_%H%M)"

[ -s "$PASSFILE" ] || { echo "Frasa sandi tidak ada: $PASSFILE" >&2; exit 1; }
mkdir -p "$BACKUP_DIR"
umask 077

jalankan_pg() { if [ -n "$PG_SUDO_USER" ]; then sudo -u "$PG_SUDO_USER" "$@"; else "$@"; fi; }
enkripsi() { gpg --batch --yes --symmetric --cipher-algo AES256 --passphrase-file "$PASSFILE" -o "$1"; }

DB_FILE="$BACKUP_DIR/namche_db_${STAMP}.sql.gz.gpg"
jalankan_pg pg_dump --no-owner --no-privileges "$DB_NAME" | gzip -9 | enkripsi "$DB_FILE"

LAMPIRAN_FILE="$BACKUP_DIR/namche_lampiran_${STAMP}.tar.gz.gpg"
if [ -d "$APP_DIR/storage/app/private" ]; then
  tar -C "$APP_DIR/storage/app" -czf - private | enkripsi "$LAMPIRAN_FILE"
fi

# Verifikasi cepat: berkas dapat didekripsi dan SQL-nya tidak kosong.
# (head menutup pipa lebih awal sehingga gunzip menerima SIGPIPE; itu wajar, jadi abaikan status pipa.)
ENTETE="$(gpg --batch --quiet --passphrase-file "$PASSFILE" -d "$DB_FILE" 2>/dev/null | gunzip 2>/dev/null | head -c 2000 || true)"
grep -q "PostgreSQL database dump" <<<"$ENTETE" || { echo "VERIFIKASI GAGAL: $DB_FILE" >&2; exit 1; }

find "$BACKUP_DIR" -name 'namche_*.gpg' -mtime +"$RETENSI_HARI" -delete

if [ -n "${SALIN_KE:-}" ]; then rclone copy "$BACKUP_DIR" "$SALIN_KE" --include 'namche_*.gpg'; fi
if [ -n "${PING_URL:-}" ]; then curl -fsS -m 10 "$PING_URL" >/dev/null || true; fi

echo "$(date -Is) backup ok: $(basename "$DB_FILE") ($(du -h "$DB_FILE" | cut -f1))"
