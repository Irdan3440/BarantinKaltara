# Daftar Tugas — Sistem Informasi & Katalog Spesies Akuarium Karantina Barantin

Lokasi Proyek: `C:\Users\irdan\OneDrive\Irdan\APK\BarantinKaltara`

---

## 1. Struktur Basis Data & Model (Tahap 1)
- [x] Setup proyek Laravel dan konfigurasi environment lokal (`database/database.sqlite`, `APP_KEY`, `storage:link`)
- [x] Migrasi tabel `users` dengan kolom `nip` (unique, nullable) dan `role` (`superadmin`, `petugas`) — `database/migrations/2024_01_01_000001_create_users_table.php`
- [x] Migrasi tabel `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`
- [x] Migrasi tabel `tanks` (`tank_code`, `location`, `water_type`, `capacity_liters`, `is_active`)
- [x] Migrasi tabel `species` (relasi `tank_id`, `slug`, `taxonomy` JSON, `conservation_status`, `quarantine_status`, `ideal_water_params` JSON, `updated_by`, `SoftDeletes`)
- [x] Migrasi tabel `species_images` (`species_id`, `image_path`, `is_primary`, `caption`)
- [x] Migrasi tabel `monitoring_logs` (`species_id`, `user_id`, `temperature`, `ph_level`, `condition`, `notes`, `checked_at`)
- [x] Eloquent Models beserta relasi, scopes, casts, dan accessors (`User`, `Tank`, `Species`, `SpeciesImage`, `MonitoringLog`)
- [x] `DatabaseSeeder` (3 akun user, 8 tangki akuarium, 7 spesies contoh beserta gambar & log pemantauan)

---

## 2. Services, AI Agent, Observers, & Background Jobs (Tahap 2)
- [x] Instalasi package `simplesoftwareio/simple-qrcode` (`^4.2`) dan `intervention/image` (`^4.4`)
- [x] `QrCodeService`: Generate/update/delete QR Code SVG di `storage/app/public/qrcodes/{slug}.svg` mengarah ke `/spesies/{slug}`
- [x] `TaxonomyAgentService`: AI Auto-Fill Taksonomi & Biosekuriti (output JSON terstruktur: `taxonomy`, `conservation_status`, `ideal_water_params`, `description`, `biosecurity_notes`), mendukung Gemini/OpenAI API serta *knowledge base* internal sebagai fallback
- [x] `SpeciesService`: CRUD spesies dalam `DB::transaction()`, manajemen multi-foto, penentuan foto utama, invalidasi cache, dan `getQuarantineAlerts()`
- [x] `SpeciesObserver`: Auto-generate `slug` unik (aman terhadap `SoftDeletes`), isi `updated_by`, generate/regenerasi QR Code, dan bersihkan `Cache::forget("species.{$species->slug}")` (didaftarkan di `AppServiceProvider`)
- [x] `ProcessSpeciesImageJob`: Queue job konversi & resize foto unggahan ke format `.webp` (maks. `1200x900`, kualitas `82`) via `Intervention\Image` v4 (`GdDriver`)
- [x] `QuarantineMonitoringCommand` (`quarantine:monitor`): Pemeriksaan spesies `observasi`/`karantina_ketat` >= 14 hari atau belum dicek dalam 24 jam, terjadwal harian pukul `07:00 WIB` di `routes/console.php`

---

## 3. FormRequests, Controllers, Auth/RBAC, & Routes (Tahap 3)
- [x] FormRequests dengan validasi ketat (`StoreSpeciesRequest`, `UpdateSpeciesRequest`, `StoreMonitoringLogRequest`, `StoreTankRequest`, `UpdateTankRequest`, `StoreUserRequest`, `UpdateUserRequest`)
- [x] `EnsureRole` middleware (`role:superadmin,petugas` dan `role:superadmin`) terdaftar di `bootstrap/app.php`
- [x] `LoginController`: Autentikasi menggunakan Email atau NIP dengan *rate limiting* (maks. 5 percobaan/menit)
- [x] `AquariumCatalogController`: Beranda katalog publik (Eager Loading + filter & search AJAX) dan halaman detail `/spesies/{slug}` dengan `Cache::remember()` 30 menit
- [x] `DashboardController`: Statistik operasional, panel peringatan karantina otomatis, dan log terbaru
- [x] `SpeciesController`: CRUD spesies, endpoint AJAX `POST /admin/spesies/ai-autofill`, unduh QR SVG `GET /admin/spesies/{species}/qr-download`, dan cetak massal stiker QR `GET /admin/spesies/qr-print`
- [x] `TankController`: CRUD master tangki dengan proteksi hapus jika masih menampung spesies
- [x] `MonitoringLogController`: Riwayat log, input cepat lapangan, dan invalidasi cache halaman publik spesies
- [x] `UserController`: CRUD akun petugas & admin (khusus `superadmin`, proteksi tidak bisa menghapus akun sendiri)

---

## 4. Antarmuka UI/UX & Halaman Cetak (Tahap 4 & Lanjutan)
- [x] Layout publik mobile-first (`resources/views/layouts/public.blade.php`) & layout admin (`resources/views/layouts/admin.blade.php`) dengan palet `#0B3954`, `#087E8B`, `#F4A261`, `#F8FAFC` dan font `Plus Jakarta Sans` + `Inter`
- [x] Halaman Login (`resources/views/auth/login.blade.php`)
- [x] Portal Pengunjung: Katalog interaktif dengan pencarian real-time (`resources/views/public/catalog/index.blade.php`, `partials/species-grid.blade.php`) dan Detail Spesies target QR dengan galeri 4:3, lightbox, dan 3 tab informasi (`resources/views/public/species/show.blade.php`)
- [x] Panel Admin: Dashboard, Daftar & Form 2 kolom Spesies + AI Auto-Fill, Manajemen Tangki, Log Pemantauan cepat HP/tablet, Manajemen Petugas
- [x] Halaman cetak stiker QR Code A4 siap tempel (`resources/views/admin/species/qr-print.blade.php`)

---

## 5. Pengujian Otomatis (Automated Tests)
- [x] `AuthAndRbacTest` (Login Email & NIP, rate limiting, proteksi guest, logout)
- [x] `PublicCatalogTest` (Pencarian AJAX, filter perairan, caching detail spesies, 404 slug)
- [x] `SpeciesManagementTest` (Auto-slug, QR SVG generation/regeneration, invalidasi cache, SoftDeletes, cetak QR sheet)
- [x] `TankAndMonitoringTest` (Proteksi hapus tangki berpenghuni, CRUD tangki, invalidasi cache log, command `quarantine:monitor`)
- [x] `UserManagementTest` (RBAC `403` untuk `petugas`, CRUD user `superadmin`, proteksi hapus diri sendiri)
- [x] `AquariumCatalogSmokeTest` & `ExampleTest` (Total `22 passed, 108 assertions`)

---

## 6. Tugas yang Belum Dikerjakan (Deployment, Konfigurasi Produksi, & Pengayaan)
- [ ] **Konfigurasi Database MySQL 8.0 / MariaDB**: Mengubah `.env` dari `sqlite` ke `mysql`, membuat database produksi, dan menjalankan `php artisan migrate --seed` pada server target
- [ ] **Konfigurasi AI API Key Eksternal**: Mengisi `GEMINI_API_KEY` atau `OPENAI_API_KEY` di `.env` jika ingin menggunakan LLM live (saat ini berjalan menggunakan *knowledge base* internal sebagai fallback)
- [ ] **Aset Foto Spesies Nyata**: Mengunggah foto asli biota air melalui panel admin (saat ini data seeder menggunakan path placeholder)
- [ ] **Setup Queue Worker & Cron Scheduler Produksi**: Menjalankan `php artisan queue:work` (Supervisor/systemd) dan cron `* * * * * php artisan schedule:run` untuk eksekusi otomatis `quarantine:monitor` pukul 07:00 WIB
- [ ] **Build Aset Frontend Lokal (Opsional)**: Mengganti Tailwind & Alpine.js CDN ke build Vite lokal (`npm install && npm run build`) agar aplikasi dapat berjalan tanpa akses internet (intranet kantor)
- [ ] **Uji Coba Browser & Scan QR Fisik**: Menjalankan `php artisan serve`, melakukan inspeksi visual di desktop & ponsel, serta menguji hasil cetak stiker QR Code dengan pemindai kamera ponsel
- [x] **Logo Resmi Instansi**: Menambahkan file logo resmi Badan Karantina Indonesia (`public/images/logo-barantin.png`) pada favicon, header portal publik, sidebar panel admin, dan header stiker QR Code
