# FlipPlay — Platform Kurasi Hiburan (Laravel + JWT + File Upload & Storage)

FlipPlay adalah proyek lanjutan platform kurasi anime, drama, manga, dan light novel yang kini dibangun menggunakan framework **Laravel 12** (PHP 8.2), **Tailwind CSS v4**, dan **Vite**. Proyek ini melengkapi tampilan katalog hiburan FlipPlay sebelumnya dengan penerapan **Autentikasi JWT (JSON Web Token)**, **File Upload**, serta manajemen **File Storage** berbasis *public disk* dan *private local disk*.

---

## Fitur Utama

- **Beranda & Marquee Poster Dinamis**: Antarmuka responsif desktop & mobile dengan *scroll reveal*, indikator progres gulir, dan *marquee* poster dari koleksi komunitas serta Live API.
- **Ruang Kurasi (Dual Source)**:
  - **Koleksi Komunitas (Laravel Storage)**: Menampilkan daftar cerita yang diunggah pengguna lengkap dengan poster dari *public storage*, filter suasana (*Aura*), pencarian judul, serta tombol unduh lampiran privat.
  - **Katalog Live API**: Mengambil katalog anime secara langsung dari **TVMaze API** dengan **Jikan API** sebagai cadangan (*fallback*).
- **Autentikasi JWT (`php-open-source-saver/jwt-auth`)**:
  - Registrasi akun baru, login dengan penerbitan *Bearer Token* (HS256), pengecekan profil aktif (`/api/auth/me`), pembaruan token (*refresh*), dan *logout* (invalidasi token).
  - Panel **Sesi Autentikasi JWT** di Studio Kurasi untuk memantau algoritma, masa berlaku token, salin *Bearer Token*, *refresh*, dan *logout*.
- **File Upload & Manajemen Profil**:
  - Unggah, pratinjau langsung, ganti, dan hapus **Foto Profil (Avatar)** pada *public disk*.
  - Unggah **Poster Sampul Cerita** (JPG/PNG/WEBP, maks. 2 MB) dan **Lampiran Panduan/Sinopsis** opsional (PDF/TXT/MD, maks. 4 MB) melalui form `multipart/form-data`.
  - CRUD penuh (Tambah, Edit + ganti file, Hapus) khusus pemilik cerita.
- **File Storage & Filesystem Monitor**:
  - Pemisahan penyimpanan ke **Public Disk** (`storage/app/public`) untuk gambar yang dapat diakses publik dan **Private Local Disk** (`storage/app/private`) untuk dokumen lampiran yang hanya dapat diunduh melalui endpoint terproteksi JWT.
  - **Laravel Filesystem Monitor** pada Studio Kurasi yang menampilkan jumlah file di tiap disk, total ukuran (KB), serta daftar file milik akun yang sedang login.
  - Pembersihan otomatis file lama dari storage saat file diganti atau entitas dihapus (*no orphan files*).
- **Form Kontak dengan Lampiran**: Pesan kontak beserta lampiran opsional (JPG/PNG/WEBP/PDF/TXT, maks. 3 MB) tersimpan ke database SQLite dan *private storage*.

---

## Dokumentasi Tampilan (Screenshot)

### 1. Beranda & Hero Marquee

![Tampilan beranda FlipPlay](docs/screenshots/beranda.png)

### 2. Ruang Kurasi — Koleksi Komunitas (Laravel Storage)

![Tampilan ruang kurasi dan koleksi komunitas](docs/screenshots/katalog.png)

### 3. Modal Autentikasi JWT (Masuk & Daftar)

![Tampilan modal autentikasi JWT](docs/screenshots/auth-jwt.png)

### 4. Studio Kurasi — Multipart File Upload, Profil Avatar & Sesi JWT

![Tampilan Studio Kurasi, Upload Poster, Profil Avatar, dan Inspector JWT](docs/screenshots/studio-upload.png)

### 5. Laravel Filesystem Monitor — Ringkasan File Storage (Public & Private Disk)

![Tampilan monitor File Storage Public dan Private Disk](docs/screenshots/file-storage.png)

### 6. Bagian Fitur

![Tampilan bagian fitur](docs/screenshots/fitur.png)

### 7. Kontak dengan Lampiran Opsional

![Tampilan bagian kontak dengan lampiran](docs/screenshots/kontak.png)

---

## Penerapan Topik Praktikum

### 1. Autentikasi JWT (JSON Web Token)

Implementasi autentikasi *stateless* menggunakan paket **`php-open-source-saver/jwt-auth`** dengan konfigurasi sebagai berikut:

- **Guard & Driver (`config/auth.php`)**: Menambahkan guard `api` dengan driver `jwt` dan provider `users`.
- **Model `User` (`app/Models/User.php`)**: Mengimplementasikan kontrak `PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject` melalui metode `getJWTIdentifier()` dan `getJWTCustomClaims()`.
- **Controller (`app/Http/Controllers/Api/AuthController.php`)**: Menangani seluruh siklus hidup token JWT (registrasi, login, inspeksi sesi aktif, refresh token, dan invalidasi token saat logout).
- **Proteksi Route & JSON Exception (`routes/api.php`, `bootstrap/app.php`)**: Route sensitif dilindungi middleware `auth:api`. Permintaan tanpa token atau dengan token tidak valid otomatis mengembalikan respons JSON `401 Unauthorized`.

| Method | Endpoint | Middleware | Fungsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Public | Registrasi akun baru & menerbitkan JWT |
| `POST` | `/api/auth/login` | Public | Verifikasi kredensial & menerbitkan JWT |
| `GET` | `/api/auth/me` | `auth:api` | Mengambil data user aktif & metadata klaim JWT |
| `POST` | `/api/auth/refresh` | `auth:api` | Memperbarui token JWT yang masih aktif |
| `POST` | `/api/auth/logout` | `auth:api` | Menonaktifkan (*blacklist*) token JWT aktif |

### 2. File Upload

Seluruh unggahan menggunakan `multipart/form-data` dengan validasi ketat pada sisi server sebelum file disimpan:

- **Validasi Tipe & Ukuran**:
  - **Avatar & Poster Sampul**: `file|image|mimes:jpg,jpeg,png,webp|max:2048` (maks. 2 MB).
  - **Lampiran Panduan Cerita**: `file|mimes:pdf,txt,md|max:4096` (maks. 4 MB).
  - **Lampiran Kontak**: `file|mimes:jpg,jpeg,png,webp,pdf,txt|max:3072` (maks. 3 MB).
- **Keamanan Penamaan File**: Setiap file yang diunggah diberi nama unik berbasis `Str::uuid()` (contoh: `poster-<uuid>.png`, `guide-<uuid>.txt`) untuk mencegah tabrakan nama dan serangan *path traversal*, sementara nama asli file disimpan sebagai metadata di database.
- **Lokasi Implementasi**:
  - `app/Http/Controllers/Api/ProfileController.php` (Upload, ganti, dan hapus foto profil)
  - `app/Http/Controllers/Api/StoryController.php` (Upload poster & lampiran cerita)
  - `app/Http/Controllers/Api/ContactController.php` (Upload lampiran opsional pesan kontak)

### 3. File Storage

Penyimpanan file dikelola secara terpusat melalui **Laravel Filesystem (`Illuminate\Support\Facades\Storage`)** dengan pemisahan dua *disk* pada `config/filesystems.php`:

- **Public Disk (`storage/app/public`)**:
  - Menyimpan `avatars/` dan `posters/` yang ditampilkan langsung pada halaman web melalui URL `/storage/...`.
  - Mendukung `php artisan storage:link` sekaligus dilengkapi rute fallback aman `/storage/{path}` pada `routes/web.php` menggunakan `Storage::disk('public')->response($path)` agar tetap berjalan mulus di lingkungan Windows tanpa hak akses *symlink*.
- **Private Local Disk (`storage/app/private`)**:
  - Menyimpan `attachments/` (lampiran panduan cerita) dan `contact-attachments/` (lampiran form kontak) yang tidak dapat diakses langsung melalui URL publik.
  - Unduhan lampiran cerita hanya diizinkan lewat endpoint terautentikasi JWT `GET /api/stories/{story}/attachment` menggunakan `Storage::disk('local')->download(...)`.
- **Manajemen Siklus Hidup & Telemetry Storage**:
  - Ketika pengguna mengganti avatar/poster atau menghapus cerita, file lama dihapus secara otomatis menggunakan `Storage::disk(...)->delete(...)`.
  - Endpoint `GET /api/storage/summary` (`StorageSummaryController.php`) memeriksa keberadaan fisik dan ukuran file pada kedua disk via `Storage::disk(...)->exists()` dan `->size()`.

### Ringkasan Endpoint API Lainnya

| Method | Endpoint | Middleware | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/stories` | Public | Daftar cerita komunitas (mendukung `?search=` & `?aura=`) |
| `GET` | `/api/stories/{story}` | Public | Detail satu cerita |
| `POST` | `/api/stories` | `auth:api` | Tambah cerita + upload poster (`public`) & lampiran (`local`) |
| `POST` / `PUT` | `/api/stories/{story}` | `auth:api` | Perbarui cerita & ganti file (khusus pemilik) |
| `DELETE` | `/api/stories/{story}` | `auth:api` | Hapus cerita & bersihkan file di storage (khusus pemilik) |
| `GET` | `/api/stories/{story}/attachment` | `auth:api` | Unduh lampiran panduan dari *private local disk* |
| `POST` | `/api/profile` | `auth:api` | Perbarui nama, bio, dan upload/ganti foto profil |
| `DELETE` | `/api/profile/avatar` | `auth:api` | Hapus foto profil dari *public disk* |
| `GET` | `/api/storage/summary` | `auth:api` | Ringkasan statistik file pada *public* & *private disk* |
| `POST` | `/api/contact` | Public | Kirim pesan kontak beserta lampiran opsional |

---

## Teknologi

- **Backend**: PHP 8.2+, [Laravel 12](https://laravel.com/), SQLite (default, siap pakai tanpa konfigurasi server DB tambahan)
- **Autentikasi**: [php-open-source-saver/jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth) (HS256)
- **Frontend**: Laravel Blade, JavaScript (ES Modules), [Tailwind CSS v4](https://tailwindcss.com/), [Vite](https://vite.dev/)
- **Katalog Publik Eksternal**: [TVMaze API](https://www.tvmaze.com/api) & [Jikan API](https://jikan.moe/)

---

## Cara Menjalankan Secara Lokal

### Persyaratan

- PHP >= 8.2 (ekstensi `pdo_sqlite`, `gd`, `fileinfo`, `openssl`, `mbstring`)
- Composer
- Node.js & npm

### Langkah Instalasi

```bash
# 1. Install dependensi PHP & JavaScript
composer install
npm install

# 2. Salin konfigurasi lingkungan & generate key + JWT secret
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# 3. Siapkan database SQLite, jalankan migrasi + data demo (termasuk sampel file storage)
touch database/database.sqlite
php artisan migrate --seed

# 4. Hubungkan public storage (opsional jika menggunakan symlink; fallback route juga sudah aktif)
php artisan storage:link

# 5. Build aset frontend
npm run build

# 6. Jalankan server lokal Laravel
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

### Akun Demo Kurator

Database seeder otomatis membuat 1 akun kurator beserta 3 cerita awal (termasuk poster di *public disk* dan panduan di *private disk*):

- **Email**: `kurator@flipplay.id`
- **Password**: `password123`

---

## Pengujian Otomatis (Automated Tests)

Proyek ini dilengkapi 10 *feature & unit tests* (`tests/Feature/JwtAuthTest.php` dan `tests/Feature/FileUploadAndStorageTest.php`) yang memverifikasi registrasi, login, refresh, logout, penolakan 401, upload/replace/delete avatar, penyimpanan poster di *public disk*, penyimpanan & download lampiran di *private disk*, validasi tipe file tidak valid, dan form kontak berlampiran.

```bash
php artisan test
```

---

## Struktur Proyek

```text
.
├── app/
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php           # Register, Login, Me, Refresh, Logout (JWT)
│   │   ├── ProfileController.php        # Update profil & Upload/Hapus Avatar
│   │   ├── StoryController.php          # CRUD Cerita, Upload Poster & Private Attachment
│   │   ├── StorageSummaryController.php # Monitor statistik Public & Private Disk
│   │   └── ContactController.php        # Form kontak + lampiran opsional
│   └── Models/
│       ├── User.php                     # Implements JWTSubject
│       ├── Story.php                    # Model koleksi kurasi + metadata file
│       └── ContactMessage.php           # Model pesan kontak
├── config/
│   ├── auth.php                         # Konfigurasi guard 'api' dengan driver 'jwt'
│   ├── filesystems.php                  # Konfigurasi disk 'public' & 'local' (private)
│   └── jwt.php                          # Konfigurasi TTL & algoritma JWT
├── database/
│   ├── migrations/                      # Skema users (+avatar), stories, contact_messages
│   └── seeders/DatabaseSeeder.php       # Akun demo + 3 cerita & file storage awal
├── docs/screenshots/                    # Dokumentasi screenshot aplikasi
├── resources/
│   ├── css/app.css                      # Styling Tailwind CSS v4 & tema FlipPlay
│   ├── js/app.js                        # Interaksi JWT, Upload FormData, Katalog & Storage Monitor
│   └── views/welcome.blade.php          # Tampilan utama FlipPlay
├── routes/
│   ├── api.php                          # Definisi endpoint API publik & terproteksi JWT
│   └── web.php                          # Halaman utama & fallback aman public storage
└── tests/Feature/
    ├── JwtAuthTest.php                  # Pengujian autentikasi JWT
    └── FileUploadAndStorageTest.php     # Pengujian File Upload & File Storage
```
