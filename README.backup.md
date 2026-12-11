# PHQrueue — Pelita Hati QR Queue

Aplikasi web berbasis **Laravel** untuk sistem antrean pengambilan rapor wali murid **Pelita Hati School** menggunakan validasi **QR Code per kelas**.

---

## Ringkasan Alur Sistem

1. **Pendaftaran Wali Murid**
   - Wali murid mendaftar melalui `/register` (Nama Wali Murid, Nama Siswa, Kelas, No. HP, Email, dan Password min. 6 karakter).
   - Data pendaftaran **hanya** disimpan pada tabel `parents` — tabel `queues` tetap kosong sampai hari raportan.
2. **Hari Raportan (Login & Scan QR Kelas)**
   - Wali murid login melalui `/login`, lalu menekan tombol **Scan QR** (kamera browser via `html5-qrcode`), mengambil **Foto QR** (fallback kamera HP tanpa HTTPS), atau memasukkan `class_code` manual.
   - Sistem mencocokkan `class.id` dari QR Code yang dipindai dengan `class_id` akun wali murid.
   - Jika valid, sistem menerbitkan nomor antrean **2 digit** berurutan per kelas (`01`, `02`, `03`, dst.) secara aman terhadap *race condition* (`DB::transaction` + `lockForUpdate()`), bersifat idempoten jika dipindai ulang, serta menghasilkan gambar **Queue Card PNG** siap unduh.
3. **Dasbor Admin Full Authority (`/admin/login`)**
   - Guard autentikasi terpisah (`admin` vs `parent`), dengan akun admin dibuat manual langsung di database (tanpa seeder/kredensial default hardcoded).
   - **Kontrol Switch Layanan (ON / OFF)**: tombol 3D *slide toggle switch* interaktif (klik maupun geser kiri-kanan) di Dasbor Admin (`/admin`) untuk mengaktifkan atau menonaktifkan portal wali murid secara real-time. Saat dimatikan (`OFF`), seluruh akses login, pendaftaran, dan portal wali murid diarahkan ke halaman fallback `/off`, seluruh sesi & `remember_token` wali murid dipaksa logout, sementara portal admin tetap dapat diakses normal.
   - **Kelola Akun Wali Murid**: tambah, cari, edit, reset password langsung tanpa kirim email verifikasi, hapus satuan, hapus terpilih, hingga *bulk* hapus semua wali murid.
   - **Kelola 14 Kelas & QR Code**: preview QR berlogo Pelita Hati, unduh PNG QR ukuran `1080x1080`, cetak poster QR, ubah atau regenerasi `class_code`.
   - **Kelola & Modifikasi Antrean**: tambah antrean manual, filter per kelas, edit nomor antrean (validasi anti-duplikat + sinkronisasi ulang PNG Queue Card otomatis), dan hapus antrean.

---

## Fitur Utama

- **14 Kelas Resmi (Seeder)**: `1A`, `1B`, `1C`, `2A`, `2B`, `3A`, `3B`, `3C`, `4A`, `4B`, `5A`, `5B`, `6A`, `6B` dengan `class_code` unik masing-masing.
- **Anti-Salah Kelas**: Pencocokan berbasis integer `class.id === auth('parent')->user()->class_id`. QR kelas lain ditolak dengan pesan: *"Salah kelas — silakan scan QR code kelas yang sesuai"*.
- **Queue Card PNG Otomatis**: Dirender server-side dengan PHP GD + FreeType lengkap dengan label `Pelita Hati School`, `Queue Card`, nomor 2 digit besar, `CLASS – [nama_kelas]`, serta nama `Parent` dan `Student`.
- **Custom QR Code Berlogo (`1080x1080` PNG)**: Menggunakan Error Correction Level `H` (30%) dengan logo Pelita Hati tertanam di tengah QR Code dan tetap 100% akurat dibaca.
- **Switch Kontrol Layanan Real-Time & Force Logout**: Admin dapat menyalakan (`ON`) atau mematikan (`OFF`) layanan portal wali murid lewat tombol *slide toggle* 3D di dasbor `/admin`. Saat dimatikan, pengunjung diarahkan ke `/off` (*"Layanan PHQrueue sedang tidak tersedia silahkan tunggu lain waktu"*) dan semua sesi wali murid yang masih login otomatis di-logout paksa (termasuk invalidasi `remember_token` & *session epoch*).
- **Keamanan Akun Admin Manual**: Tidak ada akun atau password admin default di dalam kode/seeder — akun admin ditambahkan manual langsung ke database (`admins`).
- **Aset Lokal (Siap Jaringan Sekolah)**: Tailwind CSS v4 & `html5-qrcode` ter-bundle lokal via **Bun + Vite** tanpa ketergantungan CDN eksternal, dan aset logo tersimpan rapi di `public/images/`.

---

## Stack Teknologi

- **Backend**: Laravel 13 (PHP 8.3+, ekstensi `gd` + FreeType, `pdo_mysql`)
- **Database**: MySQL 8 (Laragon)
- **Frontend**: Blade, Tailwind CSS v4, Vite, Bun, `html5-qrcode`
- **QR Code Generator**: `chillerlan/php-qrcode` (GD PNG + ECC Level H)

---

## Struktur Tabel Utama

| Tabel | Kolom Utama | Catatan |
|---|---|---|
| `admins` | `id`, `name`, `email`, `password` | Autentikasi guard `admin` (diisi manual, tanpa seeder default) |
| `app_settings` | `key`, `value` | Pengaturan global aplikasi (`parent_service_enabled`, `parent_session_epoch`) |
| `classes` | `id`, `class_name`, `class_code` | 14 kelas resmi (`1A`–`6B`), `class_code` unik |
| `parents` | `id`, `parent_name`, `child_name`, `phone_num`, `email`, `password`, `class_id` | Autentikasi guard `parent` |
| `queues` | `id`, `parent_id`, `class_id`, `queue_number`, `formatted_number`, `ticket_image_path`, `scanned_at` | Unik pada `parent_id` & `(class_id, queue_number)` |

---

## Instalasi & Menjalankan Lokal

### Prasyarat
- PHP 8.2+ dengan ekstensi `gd` (FreeType), `pdo_mysql`, `mbstring`, `openssl`, `zip`, `fileinfo`
- Composer
- MySQL (Laragon)
- Bun (atau Node.js/npm)

### Langkah Setup

1. **Clone repository & pasang dependensi**
   ```bash
   git clone https://github.com/RahadyanRizqy/PHQrueue.git
   cd PHQrueue
   composer install
   bun install
   ```

2. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database di `.env`:
   ```env
   APP_NAME=PHQrueue
   APP_TIMEZONE=Asia/Jakarta

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=phqrueue
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Buat Database MySQL**
   ```sql
   CREATE DATABASE IF NOT EXISTS phqrueue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Migrasi, Seeder 14 Kelas & Storage Link**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   > **Catatan:** `php artisan migrate --seed` hanya mengisi 14 data kelas resmi (`SchoolClassSeeder`). Tabel `admins` sengaja dibiarkan kosong demi keamanan.

5. **Buat Akun Admin Secara Manual**
   Tambahkan akun admin pertama langsung ke database melalui `php artisan tinker`:
   ```php
   App\Models\Admin::create([
       'name' => 'Administrator PHQrueue',
       'email' => 'admin@sekolahanda.sch.id',
       'password' => 'password-kuat-anda', // otomatis di-hash bcrypt
   ]);
   ```

6. **Build Aset Frontend**
   ```bash
   bun --bun run build
   ```
   *(atau `bun run build` jika Node.js aktif di lingkungan Anda)*

7. **Jalankan Server**
   ```bash
   php artisan serve
   ```

---

## Deployment dengan Podman / Docker Compose

Proyek ini sudah dilengkapi multi-stage `Dockerfile` dan `compose.yml` dengan arsitektur **3 container terpisah** yang kompatibel penuh dengan **Podman Compose** maupun **Docker Compose**:
- **`nginx`** (`nginx:1.27-alpine`): web server + penyaji aset statis ter-bundle (`public/build`, `public/images`, `storage`) yang meneruskan PHP ke `app:9000`.
- **`app`** (`php:8.4-fpm-bookworm`): aplikasi Laravel PHP-FPM lengkap dengan GD FreeType, DejaVu Fonts, Composer `--no-dev`, dan Bun/Vite build.
- **`db`** (`mysql:8.4`): database MySQL dengan volume persisten & healthcheck.

1. **Siapkan environment produksi**
   ```bash
   cp .env.docker.example .env
   ```
   Edit `.env` lalu atur `APP_URL`, `APP_PORT`, `DOCKER_DB_PASSWORD`, dan `DOCKER_DB_ROOT_PASSWORD`.

   > **Pengguna Podman di Windows/macOS:** pastikan Podman Machine sedang berjalan terlebih dahulu:
   > ```bash
   > podman machine start
   > ```

2. **Build image & generate `APP_KEY`**
   ```bash
   podman compose build
   podman compose run --rm --no-deps app php artisan key:generate --show
   ```
   *(Pengguna Docker cukup ganti `podman compose` menjadi `docker compose`.)*
   Salin hasil `base64:...` ke variabel `APP_KEY=` di file `.env`.

3. **Jalankan seluruh stack (Nginx + Laravel PHP-FPM + MySQL)**
   ```bash
   podman compose up -d
   ```
   Saat pertama kali menyala, entrypoint otomatis menunggu MySQL siap, membuat `storage:link`, menjalankan `migrate --force`, mengisi 14 kelas resmi (`SchoolClassSeeder` hanya jika tabel `classes` masih kosong), dan menjalankan `php artisan optimize`.

4. **Buat akun Admin manual pertama kali**
   ```bash
   podman compose exec app php artisan tinker --execute="App\Models\Admin::create(['name' => 'Administrator PHQrueue', 'email' => 'admin@sekolahanda.sch.id', 'password' => 'password-kuat-anda']);"
   ```

5. **Aktifkan Cloudflare Tunnel secara terpisah (opsional, setelah admin siap)**
   Setelah aplikasi berjalan normal dan akun admin selesai dibuat, publikasikan secara aman dengan HTTPS lewat container `cloudflared` (`network_mode: host`):
   - Di **Cloudflare Zero Trust Dashboard → Networks → Tunnels**, buat tunnel dan arahkan **Public Hostname** (misal `phqrueue.sekolahanda.sch.id`) ke service `http://localhost:8080` (sesuai `APP_PORT` di `.env`).
   - Isi `APP_URL=https://phqrueue.sekolahanda.sch.id` dan `CLOUDFLARE_TUNNEL_TOKEN=<token>` di `.env` (atur `SESSION_SECURE_COOKIE=true` jika hanya diakses lewat HTTPS).
   - Muat ulang container `app` agar konfigurasi HTTPS terbaru ter-cache, lalu nyalakan tunnel terpisah:
     ```bash
     podman compose up -d app
     podman compose -f compose.cloudflare.yml up -d
     ```
   - Untuk mematikan akses publik tunnel kapan saja tanpa menghentikan aplikasi lokal:
     ```bash
     podman compose -f compose.cloudflare.yml down
     ```

6. **Skrip Rebuild & Deploy Otomatis (Podman / Docker Compose)**
   Tersedia skrip siap pakai yang otomatis mendeteksi `podman` atau `docker`, membuat `APP_KEY` jika belum terisi, membangun ulang image (`app` & `nginx`), membersihkan rule NAT stale Podman, menyalakan ulang stack (otomatis mengaktifkan Cloudflare Tunnel jika `CLOUDFLARE_TUNNEL_TOKEN` terisi di `.env`), serta mengecek endpoint `/up`:
   - **Windows (PowerShell):**
     ```powershell
     .\docker\deploy.ps1                  # Rebuild & deploy (auto Cloudflare jika token terisi)
     .\docker\deploy.ps1 -NoCache         # Rebuild penuh tanpa cache lalu deploy
     .\docker\deploy.ps1 -SkipBuild       # Redeploy cepat tanpa rebuild image
     .\docker\deploy.ps1 -NoCloudflare    # Deploy lokal saja tanpa Cloudflare Tunnel
     .\docker\deploy.ps1 -Down            # Hentikan seluruh stack (data volume tetap aman)
     ```
   - **Linux / macOS / WSL (Bash):**
     ```bash
     chmod +x docker/deploy.sh
     ./docker/deploy.sh                   # Rebuild & deploy (auto Cloudflare jika token terisi)
     ./docker/deploy.sh --no-cache        # Rebuild penuh tanpa cache lalu deploy
     ./docker/deploy.sh --skip-build      # Redeploy cepat tanpa rebuild image
     ./docker/deploy.sh --no-cloudflare   # Deploy lokal saja tanpa Cloudflare Tunnel
     ./docker/deploy.sh --down            # Hentikan seluruh stack (data volume tetap aman)
     ```

7. **Perintah bermanfaat (`podman compose` / `docker compose`)**
   - Lihat status & log: `podman compose ps` dan `podman compose logs -f app`
   - Export 14 QR Code kelas ke `./qr-codes-1080/`: `podman compose exec app php artisan phqrueue:export-qr`
   - Rebuild manual setelah update kode: `podman compose up -d --build`
   - Hentikan stack (data MySQL & tiket PNG tetap aman di volume): `podman compose down`

---

## Akses Aplikasi

| Halaman | URL | Keterangan |
|---|---|---|
| Portal Beranda | `/` | Halaman utama PHQrueue Pelita Hati School |
| Daftar Wali Murid | `/register` | Menyimpan ke tabel `parents` saja |
| Login Wali Murid | `/login` | Masuk untuk scan QR & unduh Queue Card |
| Fallback Layanan Nonaktif | `/off` | Ditampilkan otomatis saat switch layanan dimatikan (`OFF`) oleh Admin |
| Login Admin | `/admin/login` | Akun admin dibuat manual langsung di tabel `admins` |

> **Catatan Akses Kamera HP:** Browser modern (Chrome Android & Safari iOS) mewajibkan **HTTPS** untuk kamera live (`getUserMedia`). Gunakan domain SSL (Laragon SSL / server produksi ber-SSL / Cloudflare Tunnel / ngrok) saat mengakses dari HP. Untuk akses HTTP biasa, wali murid tetap dapat menggunakan tombol **Foto QR (Kamera HP / Galeri)**.

---

## Perintah Bermanfaat

- **Export semua 14 QR Code kelas (`1080x1080` PNG) ke folder lokal `qr-codes-1080/` (diabaikan oleh Git):**
  ```bash
  php artisan phqrueue:export-qr
  ```
- **Menjalankan pengujian otomatis (Feature Tests):**
  ```bash
  php artisan test
  ```
