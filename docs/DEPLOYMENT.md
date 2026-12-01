# DEPLOYMENT — Wedding Invitation Backend (Laravel 13)

Runbook deployment production untuk backend Laravel + Inertia. Frontend Astro dijelaskan terpisah di `wed-inv-frontend`.

## Target arsitektur

```text
Browser ──HTTPS──► Nginx (reverse proxy / static)
                    ├─ /        → PHP-FPM (Laravel 13, PHP 8.3)
                    ├─ /build/* → static Vite assets
                    └─ /storage/* → media (atau CDN/R2)
```

Prasyarat server:

- PHP 8.3 dengan extension: `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- MySQL 8 (atau MariaDB 10.6+)
- Node 20+ (hanya saat build)
- Nginx + PHP-FPM
- Permissions tulis untuk `storage/` dan `bootstrap/cache/`

## 1. Release pertama

```bash
git clone <repo> /var/www/wed-inv
cd /var/www/wed-inv

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` dan isi minimal:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.example.com
FRONTEND_URL=https://undangan.example.com
CORS_ALLOWED_ORIGINS=https://undangan.example.com
DB_CONNECTION=mysql
DB_DATABASE=wedding_invitation_v1
DB_USERNAME=wedinv
DB_PASSWORD=...

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_EHLO_DOMAIN=mail.example.com
MAIL_FROM_ADDRESS=hello@example.com

SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

MEDIA_DISK=r2   # atau public untuk disk lokal
R2_ACCESS_KEY_ID=...
R2_SECRET_ACCESS_KEY=...
R2_BUCKET=...
R2_ENDPOINT=https://<account_id>.r2.cloudflarestorage.com
R2_URL=https://media.example.com
```

Lalu:

```bash
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Verifikasi:

```bash
curl -i https://app.example.com/up
```

Endpoint `/up` harus 200. Jika 500, cek `storage/logs/laravel.log`.

## 2. Release berikutnya

```bash
cd /var/www/wed-inv
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

> `queue:restart` memberi sinyal worker untuk berhenti setelah job aktif selesai, lalu Supervisor memulai ulang.

## 3. Queue worker

Gunakan Supervisor. Contoh `/etc/supervisor/conf.d/wed-inv.conf`:

```ini
[program:wed-inv-queue]
process_name=%(program_basename)s_%(process_num)02d
command=/usr/bin/php /var/www/wed-inv/artisan queue:work --tries=3 --timeout=90 --sleep=3
directory=/var/www/wed-inv
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
redirect_stdout=true
stdout_logfile=/var/log/wed-inv/queue.log
stopasgroup=true
```

```bash
supervisorctl reread && supervisorctl update
supervisorctl status wed-inv-queue:*
```

Jumlah worker disesuaikan dengan beban: `numprocs=2` untuk 2 worker.

## 4. Scheduler

Tambahkan cron berikut (satu baris, jalan tiap menit):

```cron
* * * * * cd /var/www/wed-inv && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan `data:purge-expired` setiap hari 03:00 (privacy retention).

## 5. Nginx: jangan log token tamu

Guest link memakai `?to={slug_code}` dan preview memakai `?preview={token}`. Jangan mencatat query string di access log.

Gunakan format log dengan `$uri`, bukan `$request_uri`:

```nginx
log_format privacy '$remote_addr - $remote_user [$time_local] '
                   '"$request_method $uri $server_protocol" '
                   '$status $body_bytes_sent '
                   '"$http_user_agent"';

access_log /var/log/nginx/wed-inv-access.log privacy;
error_log  /var/log/nginx/wed-inv-error.log;
```

Contoh server block (Laravel root):

```nginx
server {
    listen 443 ssl http2;
    server_name app.example.com;

    root /var/www/wed-inv/public;
    index index.php;

    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

> `try_files` di atas mempertahankan `$query_string` agar routing Laravel tetap bekerja, tetapi **format log tetap memakai `$uri`**, sehingga token tidak ditulis ke access log.

## 6. Backup

Jalankan backup database secara terjadwal. Skrip bawaan ada di `scripts/backup-database.sh` (menghasilkan `backup-YYYYMMDD-HHMMSS.sql.gz` di `backups/`):

```bash
bash scripts/backup-database.sh
```

Yang wajib dibackup:

1. **Database** — `mysqldump --single-transaction wedding_invitation_v1 | gzip`
2. **Media** — `storage/app/public/` atau bucket R2 (snapshot versi R2 lebih baik)

Retensi yang direkomendasikan: 30 hari harian, 12 bulan bulanan. Simpan di lokasi berbeda dari server aplikasi.

## 7. Restore

Urutan restore:

1. Pulihkan database terlebih dahulu.
2. Pulihkan media (path di database menunjuk ke file di disk media).
3. Jalankan `php artisan storage:link` bila memakai disk lokal.
4. `php artisan config:cache` dan `php artisan route:cache`.
5. Uji restore di environment terpisah sebelum production — backup yang tidak pernah diuji bukan backup.

## 8. Rollback ringan

- Jika deploy bermasalah: `git checkout <previous-tag>` lalu ulangi langkah release (composer, migrate bila perlu, build, cache).
- Jika migration bermasalah: backup database sebelum migrate sehingga rollback = restore backup + checkout kode.
- Jangan jalankan `migrate:fresh --seed` di production.

## 9. Monitoring minimal

- Uptime: `GET https://app.example.com/up`
- Error: Laravel log (`storage/logs/laravel.log`) dan failed queue jobs (`php artisan queue:failed`)
- Scheduler: pastikan cron berjalan (`php artisan schedule:list`)
- Media: pantau kuota R2 / folder `storage/app/public`

## 10. Security checklist production

- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` terisi (jangan pernah di-commit)
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `MAIL_MAILER` memakai provider nyata (bukan `log`)
- [ ] SPF/DKIM/DMARC untuk domain pengirim email
- [ ] Access log Nginx memakai `$uri`, bukan `$request_uri`
- [ ] Audit log admin aktif (`/admin/audit-logs`)
- [ ] Backup database + media terjadwal dan teruji restore
- [ ] Queue worker dan scheduler berjalan
