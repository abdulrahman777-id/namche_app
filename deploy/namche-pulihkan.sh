#!/usr/bin/env bash
# Pulihkan basis data dari berkas backup.
#   --uji BERKAS       : pulihkan ke basis data sementara, periksa jumlah baris tabel kunci, lalu hapus (aman; jalankan tiap bulan).
#   --nyata BERKAS     : pulihkan ke DB_NAME (basis data harus KOSONG; hentikan aplikasi dan worker lebih dulu).
# Variabel: DB_NAME=namche_app  PASSFILE=/root/.namche-backup-pass  PG_SUDO_USER=postgres (kosong = tanpa sudo)
set -euo pipefail

MODE="${1:-}"; BERKAS="${2:-}"
DB_NAME="${DB_NAME:-namche_app}"
PASSFILE="${PASSFILE:-/root/.namche-backup-pass}"
PG_SUDO_USER="${PG_SUDO_USER-postgres}"
TABEL_KUNCI=(users guru siswa kelas sesi_pembelajaran presensi pengajuan_izin audit_log)

[ -f "$BERKAS" ] || { echo "Pemakaian: $0 --uji|--nyata BERKAS.sql.gz.gpg" >&2; exit 1; }
jalankan_pg() { if [ -n "$PG_SUDO_USER" ]; then sudo -u "$PG_SUDO_USER" "$@"; else "$@"; fi; }
# Catatan versi: backup harus dibuat dengan pg_dump yang versinya SAMA dengan server (di VPS otomatis sama). Baris SET yang
# dikenal hanya PostgreSQL yang lebih baru (transaction_timeout, PG17+) dibuang agar dump dari klien baru tetap dapat
# dipulihkan ke server PG16.
dekripsi() { gpg --batch --quiet --passphrase-file "$PASSFILE" -d "$BERKAS" | gunzip | grep -v -e '^SET transaction_timeout' -e '^\\restrict' -e '^\\unrestrict'; }

case "$MODE" in
  --uji)
    SEMENTARA="${DB_NAME}_pulih_uji"
    jalankan_pg dropdb --if-exists "$SEMENTARA"
    jalankan_pg createdb "$SEMENTARA"
    trap 'jalankan_pg dropdb --if-exists "$SEMENTARA" >/dev/null 2>&1 || true' EXIT
    dekripsi | jalankan_pg psql -v ON_ERROR_STOP=1 -q "$SEMENTARA" >/dev/null
    GALAT=0
    echo "Jumlah baris hasil pemulihan (basis data sementara $SEMENTARA):"
    for t in "${TABEL_KUNCI[@]}"; do
      n="$(jalankan_pg psql -At "$SEMENTARA" -c "select count(*) from $t")" || { echo "  $t: GAGAL dibaca"; GALAT=1; continue; }
      echo "  $t: $n"
    done
    [ "$GALAT" = 0 ] && echo "UJI PEMULIHAN LULUS" || { echo "UJI PEMULIHAN GAGAL" >&2; exit 1; }
    ;;
  --nyata)
    echo "Memulihkan ke $DB_NAME (harus kosong). Lanjut dalam 5 detik; Ctrl+C untuk batal."; sleep 5
    dekripsi | jalankan_pg psql -v ON_ERROR_STOP=1 -q "$DB_NAME"
    echo "Selesai. Jalankan: php artisan migrate --force && php artisan queue:restart"
    ;;
  *) echo "Pemakaian: $0 --uji|--nyata BERKAS" >&2; exit 1 ;;
esac
