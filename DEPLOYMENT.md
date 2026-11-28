# Panduan Deployment Produksi — Barantin Aquarium Catalog

## 1. Konfigurasi Environment (`.env`)
Salin `.env.example` menjadi `.env` lalu sesuaikan untuk server produksi (MySQL 8.0 / MariaDB):

```env
APP_NAME="Barantin Aquarium"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://akuarium.barantin.go.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barantin_aquarium
DB_USERNAME=barantin_user
DB_PASSWORD=strong_password_here

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

# Opsional: isi salah satu jika ingin AI Auto-Fill memakai LLM live
GEMINI_API_KEY=
OPENAI_API_KEY=
```

## 2. Migrasi, Storage Link, & Optimasi
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan storage:link
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Queue Worker (Konversi Foto `.webp`)
Jalankan worker secara persisten menggunakan Supervisor (Linux) atau Task Scheduler/NSSM (Windows):
```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

## 4. Cron Scheduler (Peringatan Karantina Harian Pukul 07:00 WIB)
Tambahkan entri cron berikut agar `quarantine:monitor` berjalan otomatis setiap hari pukul `07:00 Asia/Jakarta`:
```cron
* * * * * cd /path/to/BarantinKaltara && php artisan schedule:run >> /dev/null 2>&1
```
