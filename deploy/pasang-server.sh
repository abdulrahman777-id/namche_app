#!/usr/bin/env bash
# Pemasangan otomatis Aplikasi Sekolah di Ubuntu 24.04 LTS BARU (VPS 2 core / 2 GB).
# Mengerjakan bagian 1–5 docs/SERAH-TERIMA.md: paket, swap, firewall, PostgreSQL, PHP-FPM, Nginx, HTTPS, aplikasi,
# worker antrean, cron, skrip backup, dan (opsional) akun Super Admin pertama. Aman dijalankan ulang (idempoten).
#
# Contoh:
#   sudo DOMAIN=sekolah.sman6.sch.id EMAIL=admin@sman6.sch.id REF=v1.0.0-rc.1 bash pasang-server.sh --ya
#   sudo DOMAIN=staging.sman6.sch.id EMAIL=admin@sman6.sch.id ADMIN_NAMA="Admin" ADMIN_USERNAME=admin ADMIN_EMAIL=admin@sman6.sch.id bash pasang-server.sh --ya
#   sudo DOMAIN=203.0.113.10 SKIP_TLS=1 ... bash pasang-server.sh --ya     # staging tanpa DNS/HTTPS (jangan untuk produksi)
#
# Variabel:
#   DOMAIN (wajib)   EMAIL (wajib kecuali SKIP_TLS=1, untuk Let's Encrypt)
#   REPO_URL=https://github.com/abdulrahman777-id/namche_app   REF=main (isi TAG rilis untuk produksi)
#   APP_DIR=/var/www/namche_app   SWAP_GB=2   SKIP_TLS=0   SKIP_FIREWALL=0   SSH_PORT=22
#   ADMIN_NAMA / ADMIN_USERNAME / ADMIN_EMAIL (opsional; membuat Super Admin, password awal tampil sekali)
# Rahasia hasil pemasangan disimpan di /root/.namche-rahasia (chmod 600): SALIN KE BRANKAS lalu hapus bila perlu.
# Perintah:  --ya (lanjutkan)   --cek (hanya periksa prasyarat, tidak mengubah apa pun)
set -euo pipefail

DOMAIN="${DOMAIN:-}"; EMAIL="${EMAIL:-}"
REPO_URL="${REPO_URL:-https://github.com/abdulrahman777-id/namche_app}"; REF="${REF:-main}"
APP_DIR="${APP_DIR:-/var/www/namche_app}"; SWAP_GB="${SWAP_GB:-2}"
SKIP_TLS="${SKIP_TLS:-0}"; SKIP_FIREWALL="${SKIP_FIREWALL:-0}"; SSH_PORT="${SSH_PORT:-22}"
DB_NAME="${DB_NAME:-namche_app}"; DB_USER="${DB_USER:-namche}"
RAHASIA="/root/.namche-rahasia"
MODE="${1:-}"

info() { printf '\n\033[1;36m== %s\033[0m\n' "$*"; }
gagal() { printf '\033[1;31mGAGAL: %s\033[0m\n' "$*" >&2; exit 1; }
acak() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-24}"; }

# ---------- prasyarat ----------
info "Memeriksa prasyarat"
[ "$(id -u)" = 0 ] || gagal "Jalankan sebagai root (sudo)."
. /etc/os-release
[ "${ID:-}" = ubuntu ] && [ "${VERSION_ID:-}" = "24.04" ] || gagal "Skrip ini untuk Ubuntu 24.04 LTS (terdeteksi: ${PRETTY_NAME:-tidak dikenal})."
[ -n "$DOMAIN" ] || gagal "Isi DOMAIN, mis. DOMAIN=sekolah.sman6.sch.id"
if [ "$SKIP_TLS" != 1 ]; then
  [ -n "$EMAIL" ] || gagal "Isi EMAIL untuk sertifikat Let's Encrypt (atau SKIP_TLS=1 untuk staging tanpa HTTPS)."
  [[ "$DOMAIN" =~ ^[A-Za-z0-9.-]+$ ]] && [[ ! "$DOMAIN" =~ ^[0-9.]+$ ]] || gagal "DOMAIN untuk HTTPS harus nama domain (bukan IP)."
fi
[[ "$DOMAIN" =~ ^[A-Za-z0-9.-]+$ ]] || gagal "DOMAIN hanya boleh huruf, angka, titik, strip."
[[ "$APP_DIR" = /* ]] || gagal "APP_DIR harus path absolut."
MEM_MB=$(awk '/MemTotal/ {printf "%d", $2/1024}' /proc/meminfo); [ "$MEM_MB" -ge 1500 ] || gagal "RAM ${MEM_MB} MB kurang dari 1500 MB."
DISK_GB=$(df -BG --output=avail / | tail -1 | tr -dc '0-9'); [ "$DISK_GB" -ge 10 ] || gagal "Ruang disk bebas ${DISK_GB} GB kurang dari 10 GB."
getent hosts github.com >/dev/null || gagal "Tidak dapat menjangkau github.com (periksa jaringan/DNS)."
if [ "$SKIP_TLS" != 1 ]; then
  IP_DOMAIN="$(getent ahostsv4 "$DOMAIN" | awk 'NR==1{print $1}')"; IP_SERVER="$(curl -fsS -m 8 https://api.ipify.org || true)"
  [ -n "$IP_DOMAIN" ] || gagal "DNS $DOMAIN belum mengarah ke mana pun. Buat rekam A ke IP server lebih dulu."
  [ -z "$IP_SERVER" ] || [ "$IP_DOMAIN" = "$IP_SERVER" ] || gagal "DNS $DOMAIN ($IP_DOMAIN) tidak sama dengan IP server ($IP_SERVER)."
fi
echo "OK: Ubuntu 24.04, RAM ${MEM_MB} MB, disk ${DISK_GB} GB, domain ${DOMAIN}, rilis ${REF}"
[ "$MODE" = "--cek" ] && { echo "Prasyarat terpenuhi (mode --cek, tidak ada perubahan)."; exit 0; }
[ "$MODE" = "--ya" ] || gagal "Tambahkan --ya untuk melanjutkan (atau --cek untuk memeriksa saja)."

export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1
touch "$RAHASIA"; chmod 600 "$RAHASIA"
simpan_rahasia() { grep -q "^$1=" "$RAHASIA" || echo "$1=$2" >> "$RAHASIA"; }
ambil_rahasia() { grep "^$1=" "$RAHASIA" | head -1 | cut -d= -f2-; }

# ---------- paket ----------
info "Paket dasar"
apt-get update -qq
apt-get install -y -qq nginx postgresql php8.3-fpm php8.3-cli php8.3-pgsql php8.3-intl php8.3-mbstring php8.3-xml php8.3-zip php8.3-gd php8.3-curl php8.3-opcache \
  supervisor git unzip curl gnupg openssl ca-certificates cron ufw unattended-upgrades composer logrotate
if ! command -v node >/dev/null || [ "$(node -p 'process.versions.node.split(".")[0]')" -lt 20 ]; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash - >/dev/null
  apt-get install -y -qq nodejs
fi
[ "$SKIP_TLS" = 1 ] || apt-get install -y -qq certbot python3-certbot-nginx
timedatectl set-timezone Asia/Jakarta || true
systemctl enable --now cron unattended-upgrades >/dev/null 2>&1 || true

# ---------- swap ----------
info "Swap ${SWAP_GB} GB"
if ! swapon --show | grep -q .; then
  fallocate -l "${SWAP_GB}G" /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
echo 'vm.swappiness=10' > /etc/sysctl.d/99-namche-swap.conf; sysctl -q -p /etc/sysctl.d/99-namche-swap.conf || true

# ---------- firewall ----------
if [ "$SKIP_FIREWALL" != 1 ]; then
  info "Firewall (SSH ${SSH_PORT}, 80, 443)"
  ufw allow "${SSH_PORT}/tcp" >/dev/null; ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null
  ufw --force enable >/dev/null
fi

# ---------- PostgreSQL ----------
info "PostgreSQL"
systemctl enable --now postgresql >/dev/null
PGVER="$(ls /etc/postgresql | sort -n | tail -1)"
cat > "/etc/postgresql/${PGVER}/main/conf.d/namche.conf" <<PGEOF
shared_buffers = 256MB
effective_cache_size = 768MB
work_mem = 8MB
maintenance_work_mem = 64MB
max_connections = 40
listen_addresses = 'localhost'
PGEOF
systemctl restart postgresql
simpan_rahasia DB_PASSWORD "$(acak 28)"
DB_PASS="$(ambil_rahasia DB_PASSWORD)"
sudo -u postgres psql -v ON_ERROR_STOP=1 -q <<SQL
DO \$\$ BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${DB_USER}') THEN CREATE ROLE ${DB_USER} LOGIN PASSWORD '${DB_PASS}';
  ELSE ALTER ROLE ${DB_USER} PASSWORD '${DB_PASS}'; END IF;
END \$\$;
SQL
sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='${DB_NAME}'" | grep -q 1 || sudo -u postgres createdb -O "${DB_USER}" "${DB_NAME}"

# ---------- PHP-FPM ----------
info "PHP-FPM (pm=ondemand, max_children=8)"
cat > /etc/php/8.3/fpm/conf.d/90-namche.ini <<'PHPEOF'
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 24M
opcache.enable = 1
opcache.validate_timestamps = 1
opcache.revalidate_freq = 60
expose_php = Off
PHPEOF
cp /etc/php/8.3/fpm/conf.d/90-namche.ini /etc/php/8.3/cli/conf.d/90-namche.ini
POOL=/etc/php/8.3/fpm/pool.d/www.conf
sed -i -E 's/^pm = .*/pm = ondemand/; s/^;?pm\.max_children = .*/pm.max_children = 8/; s/^;?pm\.process_idle_timeout = .*/pm.process_idle_timeout = 20s/; s/^;?pm\.max_requests = .*/pm.max_requests = 500/' "$POOL"
systemctl enable php8.3-fpm >/dev/null; systemctl restart php8.3-fpm

# ---------- aplikasi ----------
info "Aplikasi (${REPO_URL} @ ${REF})"
mkdir -p "$(dirname "$APP_DIR")"
if [ -d "$APP_DIR/.git" ]; then
  git -C "$APP_DIR" fetch --tags --prune origin
else
  git clone "$REPO_URL" "$APP_DIR"
fi
git -C "$APP_DIR" checkout -q "$REF"
[ "$(git -C "$APP_DIR" rev-parse --abbrev-ref HEAD)" != HEAD ] && git -C "$APP_DIR" pull -q --ff-only origin "$REF" || true
cd "$APP_DIR"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress -q
npm ci --no-audit --no-fund --silent && npm run build --silent

if [ ! -f .env ]; then
  cp .env.production.example .env
  if [ "$SKIP_TLS" = 1 ]; then
    sed -i -E "s#^APP_URL=.*#APP_URL=http://${DOMAIN}#; s#^APP_ENV=.*#APP_ENV=staging#; s#^SESSION_SECURE_COOKIE=.*#SESSION_SECURE_COOKIE=false#" .env
  else
    sed -i -E "s#^APP_URL=.*#APP_URL=https://${DOMAIN}#" .env
  fi
  sed -i -E "s#^DB_PASSWORD=.*#DB_PASSWORD=${DB_PASS}#" .env
  php artisan key:generate --force --no-interaction >/dev/null
  simpan_rahasia APP_KEY "$(grep '^APP_KEY=' .env | cut -d= -f2-)"
fi
chown root:www-data .env; chmod 640 .env
mkdir -p storage/app/private storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
artisan() { sudo -u www-data php artisan "$@"; }
artisan migrate --force --no-interaction
artisan db:seed --class=PeranDanIzinSeeder --force --no-interaction
artisan storage:link --no-interaction 2>/dev/null || true
artisan config:cache && artisan route:cache && artisan view:cache

# ---------- Nginx + HTTPS ----------
info "Nginx"
sed "s/sekolah\.example\.sch\.id/${DOMAIN}/g" deploy/nginx.conf.example > /etc/nginx/sites-available/namche_app
ln -sf /etc/nginx/sites-available/namche_app /etc/nginx/sites-enabled/namche_app
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable nginx >/dev/null; systemctl restart nginx
if [ "$SKIP_TLS" != 1 ]; then
  info "Sertifikat Let's Encrypt"
  certbot --nginx -d "$DOMAIN" -m "$EMAIL" --agree-tos --no-eff-email --redirect -n
  systemctl enable --now certbot.timer >/dev/null 2>&1 || true
fi

# ---------- worker, cron, backup ----------
info "Worker antrean, cron, backup"
cp deploy/supervisor-namche.conf /etc/supervisor/conf.d/namche-worker.conf
sed -i "s#/var/www/namche_app#${APP_DIR}#g" /etc/supervisor/conf.d/namche-worker.conf
systemctl enable --now supervisor >/dev/null; supervisorctl reread >/dev/null; supervisorctl update >/dev/null; supervisorctl restart namche-worker >/dev/null || true

sed "s#/var/www/namche_app#${APP_DIR}#g" deploy/crontab.example > /etc/cron.d/namche; chmod 644 /etc/cron.d/namche

install -m 755 deploy/namche-backup.sh deploy/namche-pulihkan.sh /usr/local/bin/
simpan_rahasia FRASA_BACKUP "$(acak 32)"
[ -s /root/.namche-backup-pass ] || { ambil_rahasia FRASA_BACKUP > /root/.namche-backup-pass; chmod 600 /root/.namche-backup-pass; }
# Rotasi log aplikasi harian sudah dikelola Laravel (LOG_STACK=daily); log supervisor dirotasi di bawah.
cat > /etc/logrotate.d/namche <<LREOF
/var/log/namche-*.log {
    weekly
    rotate 8
    compress
    missingok
    notifempty
}
LREOF

# ---------- akun pertama (opsional) ----------
if [ -n "${ADMIN_USERNAME:-}" ] && [ -n "${ADMIN_EMAIL:-}" ]; then
  info "Akun Super Admin pertama"
  [[ "$ADMIN_USERNAME" =~ ^[A-Za-z0-9._-]{3,50}$ ]] || gagal "ADMIN_USERNAME tidak valid (huruf, angka, titik, strip, garis bawah; 3–50)."
  ADA="$(echo "select 1 from users where username = :'u'" | sudo -u postgres psql -tA -v u="$ADMIN_USERNAME" "$DB_NAME")"
  if [ "$ADA" = 1 ]; then
    echo "Akun ${ADMIN_USERNAME} sudah ada; dilewati."
  else
    artisan akun:buat-superadmin "${ADMIN_NAMA:-Super Admin}" "$ADMIN_USERNAME" "$ADMIN_EMAIL"
  fi
fi

# ---------- verifikasi ----------
info "Verifikasi"
sleep 3
ESKEMA=$([ "$SKIP_TLS" = 1 ] && echo http || echo https)
KODE="$(curl -ks -o /dev/null -w '%{http_code}' "${ESKEMA}://${DOMAIN}/up" || true)"
echo "GET ${ESKEMA}://${DOMAIN}/up -> HTTP ${KODE}"
KODE_MASUK="$(curl -ks -o /dev/null -w '%{http_code}' "${ESKEMA}://${DOMAIN}/masuk" || true)"
echo "GET ${ESKEMA}://${DOMAIN}/masuk -> HTTP ${KODE_MASUK}"
supervisorctl status namche-worker || true
artisan kesehatan:periksa || true

cat <<SELESAI

================ SELESAI ================
Alamat       : ${ESKEMA}://${DOMAIN}   (panel admin: /admin, login dengan EMAIL)
Rilis        : $(git -C "$APP_DIR" describe --tags --always)
Rahasia      : ${RAHASIA}  -> SALIN ke brankas (kata sandi basis data, APP_KEY, frasa backup), lalu hapus berkas bila perlu.
               Frasa backup juga dipakai /root/.namche-backup-pass.

Langkah berikut (docs/SERAH-TERIMA.md):
  1. Bagian 6: akun Super Admin${ADMIN_USERNAME:+ (sudah dibuat: ${ADMIN_USERNAME})}, data awal, impor Dapodik.
  2. Bagian 7: token Fonnte di panel (jangan di .env).
  3. Bagian 8: backup pertama:  sudo namche-backup.sh   lalu  sudo namche-pulihkan.sh --uji <berkas>;  atur SALIN_KE (rclone).
  4. Bagian 9–10: pemantau uptime pada /up, pemeriksaan keamanan akhir.
  5. SSH: matikan login root/password setelah kunci publik terpasang (skrip tidak mengubah sshd).
Pemasangan ulang aman: jalankan lagi perintah yang sama (rilis baru: ganti REF).
SELESAI
