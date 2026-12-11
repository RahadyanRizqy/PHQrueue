# PHQrueue — Project Blueprint & Architecture Reference

> **Purpose**: Dokumen ini adalah cetak biru teknis lengkap (*machine- & agent-readable blueprint*) untuk memahami seluruh arsitektur, alur bisnis, skema database, keamanan, generasi gambar (QR & Queue Card), interaksi frontend, deployment, dan pengujian **PHQrueue (Pelita Hati QR Queue)** agar AI/agent atau developer dapat mempelajari maupun **merekonstruksi (*recreate*)** proyek ini secara utuh di kemudian hari.

---

## 1. Gambaran Umum Proyek

- **Nama Aplikasi**: `PHQrueue` (Pelita Hati QR Queue)
- **Domain**: Sistem antrean digital pengambilan rapor wali murid untuk **Pelita Hati School** berbasis validasi **QR Code per kelas**.
- **Bahasa UI**: Bahasa Indonesia (dengan label formal Bahasa Inggris pada tiket PNG Queue Card & poster QR: `Pelita Hati School`, `Queue Card`, `CLASS – {nama_kelas}`, `Parent:`, `Student:`).
- **Zona Waktu Tampilan**: `Asia/Jakarta` (WIB).
- **Aktor Sistem**:
  1. **Wali Murid (`parent` guard)**: Mendaftar akun sebelum hari pembagian rapor, login pada hari pembagian rapor, memindai QR Code kelas yang sesuai, lalu menerima & mengunduh tiket **Queue Card PNG**.
  2. **Admin Sekolah (`admin` guard — Full Authority)**: Mengontrol status layanan portal (`ON`/`OFF`) dan status pendaftaran (`Buka`/`Tutup`), mengelola akun wali murid (CRUD, impor CSV atomik, reset password langsung tanpa email verifikasi, bulk delete), mengelola 14 kelas & QR Code berlogo (`1080x1080` PNG + poster cetak), serta mengelola/memodifikasi nomor antrean secara manual.

---

## 2. Stack Teknologi & Dependensi

### Backend
- **PHP**: `^8.3` (Docker runtime: `php:8.4-fpm-bookworm`)
- **Framework**: `laravel/framework: ^13.17`
- **QR Code**: `chillerlan/php-qrcode: ^6.0` (menggunakan `QRGdImagePNG` + `EccLevel::H`)
- **Ekstensi PHP Wajib**: `gd` (dengan FreeType, PNG, JPEG, WebP), `pdo_mysql`, `mbstring`, `bcmath`, `exif`, `pcntl`, `zip`, `intl`, `opcache`
- **Dev & Testing**: `phpunit/phpunit: ^12.5.12`, `laravel/pint: ^1.27`, `fakerphp/faker: ^1.23`, `mockery/mockery: ^1.6`

### Frontend (100% Ter-bundle Lokal, Tanpa CDN Eksternal)
- **Templating**: Laravel Blade
- **CSS**: Tailwind CSS v4 (`tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.0.0`)
- **Bundler & Runtime**: Vite v8 (`vite: ^8.0.0`, `laravel-vite-plugin: ^3.1`), Bun (`bun.lock`)
- **Font Lokal**: `Instrument Sans` (weight `400, 500, 600`) di-bundle melalui `laravel-vite-plugin/fonts` (`bunny('Instrument Sans', ...)`)
- **QR Scanner Client-Side**: `html5-qrcode: ^2.3.8`

### Database & Infrastruktur
- **Database**: MySQL 8 / 8.4 (produksi & test `phqrueue` / `phqrueue_test`; SQLite tersedia sebagai fallback default `.env.example`)
- **Containerization**: Multi-stage [Dockerfile](./Dockerfile) + [compose.yml](./compose.yml) (Nginx + PHP-FPM + MySQL 8.4) + opsional [compose.cloudflare.yml](./compose.cloudflare.yml) (Cloudflare Tunnel)

---

## 3. Struktur Direktori & Peta File

```text
.
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ParentAuthController.php        # Register, login, logout wali murid
│   │   │   ├── ParentQueueController.php       # Dashboard, scan QR, stream & download Queue Card PNG
│   │   │   └── Admin/
│   │   │       ├── AdminAuthController.php     # Login & logout guard admin
│   │   │       ├── AdminDashboardController.php# Statistik, rekap kelas, toggle service & registration
│   │   │       ├── AdminParentController.php   # CRUD wali murid, CSV import, reset password, bulk delete
│   │   │       ├── AdminClassController.php    # CRUD kelas, regenerate class_code, download/print QR
│   │   │       └── AdminQueueController.php    # List/filter antrean, tambah manual, edit nomor, delete, PNG
│   │   └── Middleware/
│   │       ├── EnsureParentServiceEnabled.php      # Kill-switch layanan + validasi session epoch
│   │       └── EnsureParentRegistrationIsEnabled.php # Gate buka/tutup form pendaftaran
│   ├── Models/
│   │   ├── Admin.php                           # Authenticatable (tabel admins)
│   │   ├── AppSetting.php                      # Key-value settings (tabel app_settings)
│   │   ├── ParentUser.php                      # Authenticatable (tabel parents)
│   │   ├── Queue.php                           # Nomor antrean & path PNG (tabel queues)
│   │   ├── SchoolClass.php                     # Data kelas & generator class_code (tabel classes)
│   │   └── User.php                            # Default Laravel skeleton (tidak dipakai alur bisnis)
│   ├── Providers/
│   │   └── AppServiceProvider.php              # View composer $registrationEnabled -> layouts.app & welcome
│   └── Services/
│       ├── ServiceStatusService.php            # Status ON/OFF, epoch, force-logout & session table cleanup
│       ├── QueueService.php                    # Scan & issue (lockForUpdate), manual add, update, delete
│       ├── QueueCardGenerator.php              # Renderer GD+FreeType Queue Card PNG (960x640)
│       └── QrCodeService.php                   # Generator QR berlogo Pelita Hati (520 preview / 1080 poster)
├── bootstrap/
│   └── app.php                                 # Routing, trustProxies('*'), middleware alias & dynamic redirects
├── config/
│   └── auth.php                                # Multi-guard: parent (default), admin, web
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php   # users, password_reset_tokens, sessions
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_12_03_000001_create_admins_table.php
│   │   ├── 2026_12_03_000002_create_classes_table.php
│   │   ├── 2026_12_03_000003_create_parents_table.php
│   │   ├── 2026_12_03_000004_create_queues_table.php
│   │   └── 2026_12_04_000001_create_app_settings_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php                  # Hanya memanggil SchoolClassSeeder (admin sengaja kosong)
│       └── SchoolClassSeeder.php               # 14 kelas resmi (1A–6B) dengan class_code awal
├── public/images/
│   ├── pelitahati_logo_v2.png                  # Logo utama yang ditanam di tengah QR Code
│   ├── pelitahati_logo_v3.png                  # Fallback logo QR Code
│   └── pelitahati_logo_v4.png                  # Logo header & favicon web
├── resources/
│   ├── css/app.css                             # Tailwind v4 + font theme Instrument Sans
│   ├── js/app.js                               # Password toggle, 3-tier QR scanner, 3D slide switch admin
│   └── views/
│       ├── layouts/{app,admin}.blade.php
│       ├── welcome.blade.php                   # Landing portal wali murid (Langkah 1 & 2)
│       ├── service-off.blade.php               # Halaman fallback /off
│       ├── parent/{register,login,dashboard,registration-closed}.blade.php
│       └── admin/{login,dashboard}.blade.php
│           ├── parents/index.blade.php
│           ├── classes/{index,print-qr}.blade.php
│           └── queues/index.blade.php
├── routes/
│   ├── web.php                                 # Seluruh rute publik, parent, dan admin
│   └── console.php                             # Command artisan phqrueue:export-qr
├── docker/
│   ├── entrypoint.sh                           # Auto storage:link, wait MySQL, migrate, seed classes, optimize
│   ├── nginx/default.conf                      # Reverse proxy FastCGI ke app:9000 + cache static assets
│   ├── php/php.ini                             # Timezone Asia/Jakarta, upload 16M/20M, OPcache prod
│   └── deploy.{ps1,sh}                         # Skrip otomatis build, Podman NAT fix, deploy & healthcheck
└── tests/Feature/
    ├── PHQrueueFlowTest.php                    # 7 test skenario inti end-to-end
    ├── ServiceToggleTest.php                   # 6 test kill-switch layanan, epoch & gate pendaftaran
    └── AdminParentImportTest.php               # 2 test impor CSV valid & rollback atomik
```

---

## 4. Skema Database & Relasi (ERD)

```text
┌──────────────────┐         ┌──────────────────────┐         ┌────────────────────────┐
│     classes      │ 1     N │       parents        │ 1     1 │         queues         │
├──────────────────┤────────▶├──────────────────────┤────────▶├────────────────────────┤
│ id (PK)          │         │ id (PK)              │         │ id (PK)                │
│ class_name (UQ)  │         │ parent_name          │         │ parent_id (FK, UQ)     │
│ class_code (UQ)  │         │ child_name           │         │ class_id (FK)          │
│ timestamps       │         │ phone_num (30)       │         │ queue_number (UINT)    │
└──────────────────┘         │ email (UQ)           │         │ formatted_number (10)  │
         │                   │ password (hashed)    │         │ ticket_image_path      │
         │ 1               N │ class_id (FK)        │         │ scanned_at (TIMESTAMP) │
         └──────────────────▶│ remember_token       │         │ timestamps             │
                             │ timestamps           │         │ UQ(class_id,           │
                             └──────────────────────┘         │    queue_number)       │
                                                              └────────────────────────┘

┌──────────────────┐         ┌──────────────────────┐
│      admins      │         │     app_settings     │
├──────────────────┤         ├──────────────────────┤
│ id (PK)          │         │ key (PK, string)     │
│ name             │         │ value (text, null)   │
│ email (UQ)       │         │ timestamps           │
│ password (hashed)│         └──────────────────────┘
│ remember_token   │
│ timestamps       │
└──────────────────┘
```

### Detail Foreign Key & Constraint Kritis
1. **`parents.class_id` → `classes.id`**: `cascadeOnUpdate()`, **`restrictOnDelete()`** — mencegah penghapusan kelas yang masih memiliki wali murid.
2. **`queues.parent_id` → `parents.id`**: `unique()`, `cascadeOnDelete()` — menjamin **1 wali murid maksimal punya 1 antrean**.
3. **`queues.class_id` → `classes.id`**: `cascadeOnDelete()`.
4. **Composite Unique `queues_class_number_unique(class_id, queue_number)`**: Menjamin tidak ada nomor antrean kembar di dalam kelas yang sama, sementara kelas berbeda boleh sama-sama punya nomor `01`, `02`, dst.
5. **Model Casts & Password**:
   - Baik [Admin](./app/Models/Admin.php) maupun [ParentUser](./app/Models/ParentUser.php) memakai cast `'password' => 'hashed'`. Controller cukup menyimpan string password plaintext langsung ke atribut model (auto-hash bcrypt).
   - [Queue::formatNumber(int $number)](./app/Models/Queue.php): `str_pad((string) $number, 2, '0', STR_PAD_LEFT)` (`1` → `"01"`, `15` → `"15"`, `105` → `"105"`).
   - [SchoolClass::generateUniqueCode(string $className)](./app/Models/SchoolClass.php): format `PHQ-{SLUG}-{6_RANDOM_UPPER}`, diulang hingga unik di kolom `class_code`.

### Data Seed Resmi (`SchoolClassSeeder`)
Seeder [SchoolClassSeeder](./database/seeders/SchoolClassSeeder.php) mengisi tepat **14 kelas** secara idempoten (`updateOrCreate` by `class_name`):
- `1A` (`PHQ-1A-7429K1`), `1B` (`PHQ-1B-3851M2`), `1C` (`PHQ-1C-9164P3`)
- `2A` (`PHQ-2A-5287R4`), `2B` (`PHQ-2B-6390T5`)
- `3A` (`PHQ-3A-2748W6`), `3B` (`PHQ-3B-8513X7`), `3C` (`PHQ-3C-4902Y8`)
- `4A` (`PHQ-4A-1637Z9`), `4B` (`PHQ-4B-7054B1`)
- `5A` (`PHQ-5A-8329C2`), `5B` (`PHQ-5B-4196D3`)
- `6A` (`PHQ-6A-9541E4`), `6B` (`PHQ-6B-2873F5`)

> **Aturan Keamanan**: `DatabaseSeeder` **tidak pernah** membuat akun `Admin` hardcoded. Akun admin dibuat manual langsung di database/tinker.

### Kunci Konfigurasi Runtime (`app_settings`)
| `key` | Default jika tidak ada | Makna |
|---|---|---|
| `parent_service_enabled` | `'1'` (aktif) | `'1'` = portal wali murid aktif; `'0'` = nonaktif (redirect ke `/off`) |
| `parent_session_epoch` | `'0'` | Integer naik `+1` setiap kali layanan dimatikan (`OFF`), untuk menginvalidasi sesi lama |
| `parent_registration_enabled` | `'1'` (dibuka) | `'1'` = pendaftaran dibuka; `'0'` = form `/register` ditutup, login tetap aktif |

---

## 5. Arsitektur Autentikasi & Middleware

### Multi-Guard Config ([config/auth.php](./config/auth.php))
- `defaults.guard` = `'parent'`, `defaults.passwords` = `'parents'`
- Guard `parent` → driver `session`, provider `parents` (`App\Models\ParentUser`)
- Guard `admin` → driver `session`, provider `admins` (`App\Models\Admin`)
- Guard `web` → driver `session`, provider `users` (`App\Models\User`)

### Middleware & Routing Bootstrap ([bootstrap/app.php](./bootstrap/app.php))
- `trustProxies(at: '*')` — wajib agar scheme HTTPS di belakang Nginx / Cloudflare Tunnel dikenali Laravel (`route()`, secure cookies, dll.).
- Alias middleware:
  - `'service.enabled'` → [EnsureParentServiceEnabled](./app/Http/Middleware/EnsureParentServiceEnabled.php)
  - `'registration.enabled'` → [EnsureParentRegistrationIsEnabled](./app/Http/Middleware/EnsureParentRegistrationIsEnabled.php)
- Redirect dinamis:
  - `redirectGuestsTo`: jika URL `/admin` atau `/admin/*` → `route('admin.login')`; selain itu → `route('parent.login')`.
  - `redirectUsersTo`: jika URL `/admin` atau `/admin/*` → `route('admin.dashboard')`; selain itu → `route('parent.dashboard')`.
- Exception rendering: `shouldRenderJsonWhen(fn ($req) => $req->is('api/*') || $req->expectsJson())`.
- Health check bawaan Laravel: `GET /up`.

### View Composer ([AppServiceProvider](./app/Providers/AppServiceProvider.php))
Menyuntikkan variabel `$registrationEnabled` (bool) ke view `layouts.app` dan `welcome` agar tombol/kartu "Daftar" otomatis menyesuaikan status buka/tutup pendaftaran.

---

## 6. Alur & Mekanisme Bisnis Inti

### 6.1. Alur Pendaftaran Wali Murid (H-1)
1. Wali murid membuka `/register` (dijaga middleware `service.enabled`, `guest:parent`, dan `registration.enabled`).
2. Mengisi `parent_name`, `child_name`, `class_id` (dropdown dari `classes`), `phone_num`, `email` (unik, dinormalisasi `strtolower(trim())`), `password` (min. 6 karakter).
3. Data **HANYA** disimpan ke tabel `parents`. **Tabel `queues` wajib tetap kosong.**
4. Redirect kembali ke `/register` dengan flash `registration_success = true` & `registered_email`, memunculkan modal konfirmasi sukses + tombol langsung ke `/login?email={registered_email}`.

### 6.2. Alur Login & Scan QR Hari Raportan
1. Wali murid login di `/login`. Saat sukses:
   - Session di-regenerate.
   - `session()->put('parent_session_epoch', $serviceStatus->sessionEpoch())` disimpan untuk pengamanan kill-switch.
   - Redirect ke `/dashboard`.
2. Di `/dashboard` ([ParentQueueController::dashboard](./app/Http/Controllers/ParentQueueController.php)):
   - **Jika belum punya `queue`**: Menampilkan UI pemindaian QR 3 lapis (lihat Bagian 8.2) + form input manual `class_code`.
   - **Jika sudah punya `queue`**: Menampilkan tampilan kotak **Queue Card**, tombol **Download PNG**, pratinjau file PNG, dan stempel waktu WIB.
3. Saat `POST /queue/scan` dipanggil ([QueueService::scanAndIssue](./app/Services/QueueService.php)):
   ```text
   Input: rawClassCode (dari live camera / foto QR / input manual)
     │
     ▼
   Cari SchoolClass WHERE class_code = trim(rawClassCode)
     │
     ├─ Tidak ketemu ATAU (int)$schoolClass->id !== (int)$parent->class_id
     │    └─▶ Throw ValidationException (HTTP 422 / flash error):
     │        "Salah kelas — silakan scan QR code kelas yang sesuai"
     │
     ▼ (Valid)
   DB::transaction():
     1. Lock baris kelas: SchoolClass::whereKey($schoolClass->id)->lockForUpdate()->first()
        (Mencegah race condition saat banyak wali murid di kelas yang sama scan bersamaan)
     2. Cek existing queue milik parent_id dengan lockForUpdate():
        └─ Jika sudah ada (Idempoten):
           - Pastikan file PNG ada di disk 'public' (regenerate jika hilang)
           - Kembalikan queue yang sama tanpa membuat baris baru
     3. Hitung nomor baru:
        $max = Queue::where('class_id', $schoolClass->id)->lockForUpdate()->max('queue_number')
        $nextNumber = ($max ?? 0) + 1
        $formatted = Queue::formatNumber($nextNumber)  // min 2 digit: "01", "02", ...
     4. Buat record Queue (scanned_at = now())
     5. Render PNG Queue Card via QueueCardGenerator::generate($queue) & simpan ticket_image_path
     6. Return Queue (JSON jika expectsJson, atau redirect ke /dashboard jika form POST)
   ```

### 6.3. Mekanisme Kill-Switch Layanan (`ON` / `OFF`) & Session Epoch
Dikelola oleh [ServiceStatusService](./app/Services/ServiceStatusService.php) & [EnsureParentServiceEnabled](./app/Http/Middleware/EnsureParentServiceEnabled.php):

- **Saat Admin mematikan layanan (`PATCH /admin/service-status` dengan `enabled=0`)**:
  1. `app_settings['parent_service_enabled'] = '0'`.
  2. `app_settings['parent_session_epoch']` dinaikkan `+1`.
  3. Semua `parents.remember_token` di-set `NULL` (mematikan auto-login "Ingat saya").
  4. Jika `session.driver === 'database'`:
     - Memindai tabel `sessions`, mendecode payload (`php` `unserialize(..., ['allowed_classes' => false])` atau `json_decode`).
     - Menghapus baris session yang hanya berisi key guard `parent`.
     - Jika baris session mengandung key guard `admin` (atau adalah session admin aktif saat ini), **tidak dihapus** — hanya key guard `parent` dan `parent_session_epoch` yang dibuang dari payload lalu ditulis ulang.
  5. Pada request admin saat itu juga, `forceLogoutParentRequest()` hanya melogout guard `parent` jika admin juga pernah login sebagai parent di browser yang sama (tanpa menginvalidasi sesi admin).
- **Saat Layanan `OFF`**:
  - Semua rute di dalam group `service.enabled` (`/`, `/login`, `/register`, `/dashboard`, `/queue/*`) otomatis memanggil `forceLogoutParentRequest()` lalu:
    - Request web → redirect ke `GET /off` yang menampilkan pesan persis:
      > `Layanan PHQrueue sedang tidak tersedia silahkan tunggu lain waktu`
    - Request JSON/AJAX (seperti `html5-qrcode` scan) → HTTP `503` `{ ok: false, message: "...", redirect: "/off" }`.
  - Seluruh rute `/admin/*` berada **di luar** middleware `service.enabled` sehingga admin selalu dapat masuk dan menyalakan layanan kembali.
- **Saat Layanan dinyalakan kembali (`enabled=1`)**:
  - `GET /off` otomatis redirect ke `/`.
  - Sesi wali murid lama yang pernah login sebelum dimatikan membawa `session('parent_session_epoch')` versi lama (`!== currentEpoch`). Middleware mendeteksi ketidaksesuaian epoch → memaksa logout → redirect ke `/login` (atau HTTP `401` JSON untuk AJAX).

### 6.4. Mekanisme Buka/Tutup Pendaftaran Independen
- Dikelola oleh `PATCH /admin/registration-status` (`parent_registration_enabled`).
- Saat ditutup (`'0'`):
  - `GET /register` dan `POST /register` ditahan oleh [EnsureParentRegistrationIsEnabled](./app/Http/Middleware/EnsureParentRegistrationIsEnabled.php) → redirect ke `/login` dengan flash status `"Masa pendaftaran wali murid sudah berakhir. Silakan login bila sudah memiliki akun."`.
  - Halaman utama `/` menampilkan kartu Langkah 1 dalam keadaan nonaktif ("Pendaftaran telah ditutup"), dan link "Daftar" di navbar disembunyikan.
  - Login, dashboard, dan scan QR untuk wali murid yang sudah terdaftar **tetap berfungsi normal**.
  - Terdapat juga rute statis informasional `GET /registration-closed` (`parent.registration.closed`).

### 6.5. Impor CSV Wali Murid Atomik ([AdminParentController::import](./app/Http/Controllers/Admin/AdminParentController.php))
- Endpoint: `POST /admin/parents/import` (file `csv_file`, `mimes:csv,txt`, max `10240` KB).
- Header wajib (case-insensitive, otomatis menghapus UTF-8 BOM `\xEF\xBB\xBF`, urutan persis):
  ```csv
  parent name,child name,class of their child,phone num,email,password
  ```
- Aturan validasi seluruh baris sebelum insert:
  - Baris kosong dilewati.
  - Jumlah kolom wajib tepat 6.
  - `parent_name`, `child_name` (max 255), `phone_num` (max 30), `email` (valid email, di-lowercase), `password` (min 6, max 100).
  - `class of their child` (di-uppercase) wajib cocok dengan `classes.class_name` yang ada di DB.
  - Email tidak boleh duplikat dengan tabel `parents` maupun duplikat antar baris di dalam file CSV itu sendiri.
  - File tidak boleh hanya berisi header tanpa baris data.
- **Atomik**: Jika ada **1 saja** error di baris mana pun, **0 akun** yang dibuat dan semua pesan error dikembalikan. Jika semua valid, seluruh akun dibuat dalam 1 `DB::transaction()`.

### 6.6. Otoritas Penuh Admin (CRUD & Edge Cases)
- **Reset Password Langsung**: `PATCH /admin/parents/{parent}/reset-password` dengan `new_password` (min 6). Tidak mengirim email sama sekali (`Mail` tidak disentuh); pesan flash menampilkan password baru agar admin bisa langsung menginfokannya ke wali murid.
- **Edit Wali Murid**: `PUT /admin/parents/{parent}`. Jika wali murid sudah punya antrean dan admin mencoba mengubah `class_id`, ditolak dengan error (wajib hapus antrean dulu). Jika nama wali/siswa diubah saat antrean sudah ada, `QueueService::syncCardImage()` otomatis merender ulang PNG Queue Card.
- **Hapus Wali Murid**: Satuan (`DELETE /admin/parents/{parent}`), terpilih via checkbox (`DELETE /admin/parents/bulk-selected`), atau semua (`DELETE /admin/parents/bulk-all`). Selalu menghapus file PNG Queue Card terkait dari storage sebelum menghapus record.
- **Kelola Kelas & QR**: Tambah kelas (auto-generate `class_code` jika dikosongkan), edit `class_name`/`class_code`, regenerasi `class_code`, hapus kelas (hanya jika `parents` dan `queues` = 0), download QR `1080x1080` PNG, dan buka halaman poster siap cetak (`/qr-print`).
- **Kelola & Modifikasi Antrean**:
  - Tambah manual (`POST /admin/queues`): pilih dari wali murid yang belum punya antrean (`doesntHave('queue')`); `queue_number` opsional (kosong = otomatis `max+1`, diisi = cek anti-duplikat).
  - Edit nomor (`PATCH /admin/queues/{queue}`): dalam `DB::transaction()` + `lockForUpdate()`, cek anti-duplikat di `class_id` yang sama, update `queue_number` & `formatted_number`, render ulang PNG & hapus PNG lama.
  - Hapus satuan (`DELETE /admin/queues/{queue}`) atau hapus semua / per filter `class_id` (`DELETE /admin/queues/bulk-all`): selalu hapus file PNG dari disk `public`.

---

## 7. Spesifikasi Generasi Gambar Server-Side (PHP GD + FreeType)

### 7.1. Queue Card PNG ([QueueCardGenerator](./app/Services/QueueCardGenerator.php))
- **Dimensi**: `960 × 640` px, output PNG kompresi level 6.
- **Palet Warna**:
  - Latar luar: `#F8FAFC`, Kartu dalam: `#FFFFFF` (padding `28px`)
  - Frame 3px: `#1E293B`, Strip aksen atas (`11px` tinggi): `#2563EB`
  - Garis pemisah footer (`y=494..495`): `#CBD5E1`
  - Teks: `#0F172A` (nomor & footer), `#334155` (kelas), `#64748B` (header), `#2563EB` (nama sekolah)
- **Tata Letak Teks**:
  1. `Pelita Hati School` — 20pt Bold, center, `y=92`
  2. `Queue Card` — 26pt Bold, center, `y=134`
  3. `{formatted_number}` — 160pt Bold (atau 132pt jika >2 karakter), center, `y=350`
  4. `CLASS – {class_name}` — 34pt Bold, center, `y=434`
  5. Footer (`y=560`): `Parent: {parent_name}` (rata kiri `x=72`) & `Student: {child_name}` (rata kanan `x=960-72-width`), ukuran font disusutkan otomatis dari `22pt` ke minimal `13pt` (`fitFontSize()`) agar tidak saling bertabrakan.
- **Resolusi Font TTF**:
  - Windows: `segoeui[b].ttf`, `arial[bd].ttf`, `calibri[b].ttf`, `verdana[b].ttf` di `C:\Windows\Fonts\`
  - Linux/Docker: `/usr/share/fonts/truetype/dejavu/DejaVuSans[-Bold].ttf`
  - Fallback otomatis ke GD built-in font jika tidak ada TTF.
- **Penyimpanan**: Disk `public` (`storage/app/public/tickets/queue-{classSlug}-{formatted}-p{parentId}-{YmdHis}{ms}.png`). File lama dihapus otomatis saat regenerasi.
- **Nama File Unduhan**: `Queue-Card-{CLASS}-{FORMATTED}.png` (`Content-Type: image/png`).

### 7.2. QR Code Kelas Berlogo ([QrCodeService](./app/Services/QrCodeService.php))
- **Payload QR**: String mentah `class_code` (contoh: `PHQ-2A-5287R4`).
- **Parameter `chillerlan/php-qrcode`**:
  - `outputInterface`: `QRGdImagePNG::class`
  - `eccLevel`: `EccLevel::H` (toleransi kerusakan 30% agar logo tengah 100% aman dipindai)
  - `version`: `4` (matriks `33×33` modul)
  - `scale`: `20`, `quietzoneSize`: `2` (total `37×37` modul)
  - `addLogoSpace`: `true`, `logoSpaceWidth`: `9`, `logoSpaceHeight`: `9`
  - `outputBase64`: `false`, `imageTransparent`: `false`
- **Scaling & Overlay Logo**:
  - Resize QR menggunakan **nearest-neighbor** (`imagecopyresized`) agar batas modul hitam-putih tetap tajam tanpa blur.
  - Kotak putih penutup tengah: `23.5%` dari ukuran QR.
  - Logo (`public/images/pelitahati_logo_v2.png`, fallback `v3.png`): di-resample (`imagecopyresampled`) maksimal `21.5%` ukuran QR dengan mempertahankan rasio aspek.
- **Output**:
  1. `svgDataUri(string $classCode)` *(nama historis; sebenarnya mengembalikan `data:image/png;base64,...` ukuran `520×520` px)* untuk preview di grid admin & halaman `/qr-print`.
  2. `pngBinary(SchoolClass $schoolClass)`: Poster PNG siap cetak ukuran tepat **`1080×1080` px**:
     - Frame tipis `#CBD5E1` (`pad=24`), strip atas `#2563EB`
     - Header: `PELITA HATI SCHOOL` (22pt bold biru, `y=82`), `CLASS {class_name}` (48pt bold slate-900, `y=150`)
     - QR berlogo ukuran `740×740` di tengah (`x=170, y=185`)
     - Footer: `Scan QR Code ini untuk mengambil nomor antrean rapor` (`y=974`) dan `{class_code}` (`y=1018`).
- **CLI Export Massal** ([routes/console.php](./routes/console.php)):
  - `php artisan phqrueue:export-qr` mengekspor semua QR kelas ke `qr-codes-1080/QR-CLASS-{CLASS}.png`.

---

## 8. Interaksi Frontend ([resources/js/app.js](./resources/js/app.js))

1. **Toggle Visibilitas Password (`[data-password-toggle]`)**:
   - Dipakai di halaman register parent, login parent, dan login admin. Mengubah `input.type` antara `password`/`text`, menyinkronkan `aria-pressed`, `aria-label`, dan ikon mata show/hide.
2. **Scanner QR 3 Lapis di Dashboard Wali Murid (`#qr-scanner-root`)**:
   - **Lapis 1 — Kamera Live (`html5-qrcode`)**: Memeriksa `window.isSecureContext && navigator.mediaDevices.getUserMedia`. Memancing izin kamera terlebih dahulu lewat `getUserMedia({ video: { facingMode: { ideal: 'environment' } } })`, memprioritaskan kamera belakang (`/back|rear|belakang|environment/i`), menjalankan `Html5Qrcode.start(..., { fps: 10, qrbox: { width: 240, height: 240 } })`.
   - **Lapis 2 — Fallback Foto Kamera HP / Galeri (`#qr-file-input`)**: `<input type="file" accept="image/*" capture="environment">` didekode via `Html5Qrcode.scanFile(file, false)`. Tetap bekerja meskipun diakses lewat HTTP LAN non-HTTPS! Jika `!window.isSecureContext`, banner peringatan `#qr-https-warning` otomatis ditampilkan.
   - **Lapis 3 — Input Manual `class_code`**: Form POST biasa ke `parent.queue.scan`.
   - **Penanganan Respons AJAX**: Mengirim `POST /queue/scan` dengan header `Accept: application/json` dan `X-CSRF-TOKEN`. Jika `200` → redirect ke `data.redirect`; jika `503`/`401` dengan `data.redirect` → redirect ke `/off` atau `/login`; jika `422` → tampilkan error di `#qr-scan-error`.
3. **3D Slide Toggle Switch di Admin Dashboard (`#service-switch-form`)**:
   - Mendukung **klik**, **drag/geser pointer kiri-kanan** (mouse & layar sentuh HP dengan `MAX_SLIDE_PX = 40`), klik label `OFF`/`ON`, serta keyboard submit (`Enter`/`Space`).
   - Melakukan *optimistic UI update* (warna kartu, badge, ikon centang/silang, posisi knob), mengirim `PATCH /admin/service-status` JSON, menampilkan banner `#service-live-feedback`, dan *rollback* otomatis jika request gagal.

---

## 9. Daftar Lengkap Rute HTTP ([routes/web.php](./routes/web.php))

### Publik & Fallback
| Method | URI | Name | Middleware | Keterangan |
|---|---|---|---|---|
| `GET` | `/up` | — | — | Health check Laravel |
| `GET` | `/off` | `service.off` | — | Halaman layanan nonaktif (redirect ke `/` jika layanan ON) |
| `GET` | `/` | `home` | `service.enabled` | Landing portal (redirect ke `/dashboard` jika sudah login parent) |

### Portal Wali Murid (`service.enabled`)
| Method | URI | Name | Middleware | Controller@Method |
|---|---|---|---|---|
| `GET` | `/registration-closed` | `parent.registration.closed` | `guest:parent` | View `parent.registration-closed` |
| `GET` | `/register` | `parent.register` | `guest:parent`, `registration.enabled` | `ParentAuthController@showRegister` |
| `POST` | `/register` | `parent.register.store` | `guest:parent`, `registration.enabled` | `ParentAuthController@register` |
| `GET` | `/login` | `parent.login` | `guest:parent` | `ParentAuthController@showLogin` |
| `POST` | `/login` | `parent.login.attempt` | `guest:parent` | `ParentAuthController@login` |
| `POST` | `/logout` | `parent.logout` | `auth:parent` | `ParentAuthController@logout` |
| `GET` | `/dashboard` | `parent.dashboard` | `auth:parent` | `ParentQueueController@dashboard` |
| `POST` | `/queue/scan` | `parent.queue.scan` | `auth:parent` | `ParentQueueController@scan` |
| `GET` | `/queue/ticket-image` | `parent.queue.image` | `auth:parent` | `ParentQueueController@ticketImage` |
| `GET` | `/queue/download` | `parent.queue.download` | `auth:parent` | `ParentQueueController@download` |

### Portal Admin (`/admin`, di luar `service.enabled`)
| Method | URI | Name | Middleware | Controller@Method |
|---|---|---|---|---|
| `GET` | `/admin/login` | `admin.login` | `guest:admin` | `AdminAuthController@showLogin` |
| `POST` | `/admin/login` | `admin.login.attempt` | `guest:admin` | `AdminAuthController@login` |
| `POST` | `/admin/logout` | `admin.logout` | `auth:admin` | `AdminAuthController@logout` |
| `GET` | `/admin` | `admin.dashboard` | `auth:admin` | `AdminDashboardController@index` |
| `PATCH` | `/admin/service-status` | `admin.service.toggle` | `auth:admin` | `AdminDashboardController@toggleService` |
| `PATCH` | `/admin/registration-status` | `admin.registration.toggle` | `auth:admin` | `AdminDashboardController@toggleRegistration` |
| `GET` | `/admin/parents` | `admin.parents.index` | `auth:admin` | `AdminParentController@index` |
| `POST` | `/admin/parents` | `admin.parents.store` | `auth:admin` | `AdminParentController@store` |
| `POST` | `/admin/parents/import` | `admin.parents.import` | `auth:admin` | `AdminParentController@import` |
| `DELETE` | `/admin/parents/bulk-selected` | `admin.parents.destroy-selected` | `auth:admin` | `AdminParentController@destroySelected` |
| `DELETE` | `/admin/parents/bulk-all` | `admin.parents.destroy-all` | `auth:admin` | `AdminParentController@destroyAll` |
| `PATCH` | `/admin/parents/{parent}/reset-password` | `admin.parents.reset-password` | `auth:admin` | `AdminParentController@resetPassword` |
| `PUT` | `/admin/parents/{parent}` | `admin.parents.update` | `auth:admin` | `AdminParentController@update` |
| `DELETE` | `/admin/parents/{parent}` | `admin.parents.destroy` | `auth:admin` | `AdminParentController@destroy` |
| `GET` | `/admin/classes` | `admin.classes.index` | `auth:admin` | `AdminClassController@index` |
| `POST` | `/admin/classes` | `admin.classes.store` | `auth:admin` | `AdminClassController@store` |
| `PUT` | `/admin/classes/{schoolClass}` | `admin.classes.update` | `auth:admin` | `AdminClassController@update` |
| `POST` | `/admin/classes/{schoolClass}/regenerate-code` | `admin.classes.regenerate-code` | `auth:admin` | `AdminClassController@regenerateCode` |
| `DELETE` | `/admin/classes/{schoolClass}` | `admin.classes.destroy` | `auth:admin` | `AdminClassController@destroy` |
| `GET` | `/admin/classes/{schoolClass}/qr-download` | `admin.classes.qr-download` | `auth:admin` | `AdminClassController@qrDownload` |
| `GET` | `/admin/classes/{schoolClass}/qr-print` | `admin.classes.qr-print` | `auth:admin` | `AdminClassController@qrPrint` |
| `GET` | `/admin/queues` | `admin.queues.index` | `auth:admin` | `AdminQueueController@index` |
| `POST` | `/admin/queues` | `admin.queues.store` | `auth:admin` | `AdminQueueController@store` |
| `DELETE` | `/admin/queues/bulk-all` | `admin.queues.destroy-all` | `auth:admin` | `AdminQueueController@destroyAll` |
| `PATCH` | `/admin/queues/{queue}` | `admin.queues.update` | `auth:admin` | `AdminQueueController@update` |
| `DELETE` | `/admin/queues/{queue}` | `admin.queues.destroy` | `auth:admin` | `AdminQueueController@destroy` |
| `GET` | `/admin/queues/{queue}/image` | `admin.queues.image` | `auth:admin` | `AdminQueueController@image` |
| `GET` | `/admin/queues/{queue}/download` | `admin.queues.download` | `auth:admin` | `AdminQueueController@download` |

---

## 10. Deployment & Containerization

Arsitektur produksi berjalan di 3 container ([compose.yml](./compose.yml)) + 1 container opsional ([compose.cloudflare.yml](./compose.cloudflare.yml)):

1. **`nginx`** (`nginx:1.27-alpine`, port host `0.0.0.0:${APP_PORT:-8080}:80`):
   - Menyajikan aset statis hasil build Vite (`/build/` cache 30 hari immutable, `/images/` cache 7 hari) dan volume read-only `phqrueue_storage` (`/storage`).
   - Meneruskan request `.php` ke `app:9000` via FastCGI (`client_max_body_size 20M`).
   - Healthcheck: `wget -qO- http://127.0.0.1/up`.
2. **`app`** (`php:8.4-fpm-bookworm`, target `app` pada [Dockerfile](./Dockerfile)):
   - Multi-stage build: `php-base` (PHP + GD FreeType + DejaVu fonts + OPcache) → `vendor` (`composer install --no-dev`) → `assets` (`oven/bun:1` + `bun --bun run build`) → `app`.
   - [docker/entrypoint.sh](./docker/entrypoint.sh) otomatis saat startup `php-fpm`: menyiapkan folder writable `storage`, membuat symlink `public/storage`, memastikan `APP_KEY` terisi, menunggu MySQL siap (maks 60 detik), menjalankan `migrate --force`, menjalankan `SchoolClassSeeder` **hanya jika `SchoolClass::count() === 0`**, dan menjalankan `php artisan optimize`.
3. **`db`** (`mysql:8.4`):
   - Volume persisten `phqrueue_mysql`, timezone `Asia/Jakarta`, healthcheck `mysqladmin ping`.
4. **`cloudflared`** (opsional, [compose.cloudflare.yml](./compose.cloudflare.yml)):
   - `network_mode: host`, `TUNNEL_TOKEN` dari `.env`, mengarahkan public hostname HTTPS ke `http://localhost:${APP_PORT}`.
5. **Skrip Otomatis**: [docker/deploy.ps1](./docker/deploy.ps1) (Windows) & [docker/deploy.sh](./docker/deploy.sh) (Linux/macOS/WSL) mendukung `-NoCache`, `-SkipBuild`, `-NoCloudflare`, `-Down`.

---

## 11. Cakupan Pengujian Otomatis (Verification Contract)

Konfigurasi [phpunit.xml](./phpunit.xml) memakai `DB_CONNECTION=mysql`, `DB_DATABASE=phqrueue_test`, `SESSION_DRIVER=array`, `CACHE_STORE=array`.

| Test Suite | Skenario yang Wajib Lolos Saat Recreate |
|---|---|
| [PHQrueueFlowTest.php](./tests/Feature/PHQrueueFlowTest.php) | 1. Seeder membuat tepat 14 kelas unik (`1A`–`6B`), `admins` kosong (0), `queues` kosong (0); admin manual dapat login.<br>2. Pendaftaran parent hanya mengisi `parents` (password ter-hash) dan `queues` tetap 0.<br>3. Scan QR kelas salah atau kode invalid ditolak (form & JSON 422) dengan pesan persis `"Salah kelas — silakan scan QR code kelas yang sesuai"`.<br>4. Scan QR valid menerbitkan nomor 2 digit per kelas (`01`, `02`, dan kelas lain mulai `01`), menghasilkan file PNG valid, bersifat idempoten saat scan ulang, dan dapat diunduh (`image/png`).<br>5. Admin cari parent & reset password langsung tanpa mengirim email (`Mail::assertNothingSent()`), parent langsung bisa login dengan password baru.<br>6. Admin melihat daftar kelas & mengunduh QR PNG valid.<br>7. Modifikasi nomor antrean oleh admin menolak duplikat, me-resync PNG & menghapus PNG lama saat sukses, serta hapus antrean membersihkan PNG.<br>8. Admin tambah parent, tambah antrean manual (otomatis & kustom anti-duplikat), serta bulk delete semua parent + queue + PNG. |
| [ServiceToggleTest.php](./tests/Feature/ServiceToggleTest.php) | 1. Toggle service ON/OFF lewat form & AJAX JSON.<br>2. Saat OFF: `/`, `/login`, `/register` (GET & POST) redirect ke `/off` dengan pesan persis; portal admin tetap normal.<br>3. Parent yang sedang login (termasuk `remember_token`) dipaksa logout saat OFF; akses dashboard redirect `/off`; AJAX scan merespons HTTP `503`.<br>4. Sesi parent sebelum OFF tetap dipaksa logout setelah layanan di-ON-kan lagi (uji `session_epoch`).<br>5. Admin tetap login ketika mematikan layanan meski guard `parent` juga sedang login di browser yang sama.<br>6. Tutup/buka pendaftaran memblokir `/register` (redirect `/login` + flash status) dan menyembunyikan CTA daftar di `/`, sementara login & layanan parent tetap aktif. |
| [AdminParentImportTest.php](./tests/Feature/AdminParentImportTest.php) | 1. Impor CSV valid membuat akun dengan `class_id` cocok & password ter-hash sehingga parent langsung bisa login.<br>2. Impor CSV dengan 1 baris kelas tidak valid membatalkan seluruh impor (`parents` tetap 0). |

---

## 12. Checklist Rekonstruksi (*Step-by-Step Recreation Guide*)

Jika AI/agent diminta membangun ulang proyek ini dari nol, ikuti urutan berikut:

1. **Inisialisasi proyek**: Buat proyek Laravel 13 (PHP 8.3+), pasang `chillerlan/php-qrcode`, `html5-qrcode`, `tailwindcss` v4, `@tailwindcss/vite`, `laravel-vite-plugin`, dan siapkan logo di `public/images/pelitahati_logo_v2.png` & `v4.png`.
2. **Database & Model**:
   - Buat 5 migrasi (`admins`, `classes`, `parents`, `queues`, `app_settings`) dengan seluruh unique index & FK constraint di Bagian 4.
   - Buat 5 model (`Admin`, `SchoolClass`, `ParentUser`, `Queue`, `AppSetting`) dengan relasi, cast `'password' => 'hashed'`, `formatNumber()`, dan `generateUniqueCode()`.
   - Buat `SchoolClassSeeder` (14 kelas) dan daftarkan di `DatabaseSeeder` (tanpa admin seeder).
3. **Auth & Middleware**:
   - Konfigurasi multi-guard `parent` (default) dan `admin` di `config/auth.php`.
   - Implementasikan `ServiceStatusService`, `EnsureParentServiceEnabled`, `EnsureParentRegistrationIsEnabled`, daftarkan di `bootstrap/app.php` (termasuk `trustProxies('*')` dan dynamic redirects), serta daftarkan View Composer `$registrationEnabled` di `AppServiceProvider`.
4. **Core Services**:
   - Implementasikan `QueueCardGenerator` (960×640 PNG via GD + FreeType) dan `QrCodeService` (ECC Level H, logo tengah, 520 preview & 1080×1080 poster).
   - Implementasikan `QueueService` dengan `DB::transaction()` + `lockForUpdate()` untuk `scanAndIssue()`, `createManualQueue()`, `updateQueueNumber()`, `syncCardImage()`, `deleteQueue()`, dan `deleteAllQueues()`.
5. **Controllers, Routes & Artisan Command**:
   - Bangun `ParentAuthController`, `ParentQueueController`, dan 5 controller di namespace `Admin`.
   - Definisikan seluruh rute sesuai tabel di Bagian 9 dan command `phqrueue:export-qr` di `routes/console.php`.
6. **Frontend Blade + JS**:
   - Bangun layout `app` & `admin`, seluruh halaman parent & admin, dan `resources/js/app.js` (password toggle, 3-tier QR scanner, 3D drag/click slide toggle switch).
   - Build aset lokal via `bun --bun run build`.
7. **Verifikasi & Deployment**:
   - Jalankan `php artisan test` untuk memastikan seluruh 15+ skenario feature test lolos.
   - Siapkan multi-stage `Dockerfile`, `compose.yml`, `compose.cloudflare.yml`, `docker/entrypoint.sh`, `docker/nginx/default.conf`, dan `docker/php/php.ini`.
   - Buat akun admin pertama secara manual via `php artisan tinker`.
