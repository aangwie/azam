# Azam Tabungan

Aplikasi pencatatan keuangan tabungan **masuk (debet)** dan **keluar (kredit)** berbasis Laravel 12 + Tailwind CSS 4. Aplikasi ini responsif, memiliki dua metode login (username/password dan Google), serta pengaturan pembaruan aplikasi langsung dari GitHub.

## Fitur

- **Login dua metode**
  - Username & password dengan pembatasan percobaan login (rate limit).
  - Login dengan Google (Laravel Socialite). **Semua akun Google diizinkan**
    masuk, dan akun baru otomatis berperan sebagai **user**.
- **Peran pengguna**
  - `admin` dapat mengelola akun, peran, pengaturan aplikasi, dan melihat
    seluruh data.
  - `user` hanya melihat dan mencatat transaksinya sendiri.
  - Akun hasil login Google selalu berperan `user`.
- **Dashboard**
  - Card nominal terakhir yang diinput (debet).
  - Card nominal terakhir yang diambil (kredit).
  - Card total saldo sekarang.
  - Ringkasan arus tabungan dan 5 transaksi terbaru.
- **Pencatatan**
  - Form: tanggal, jenis transaksi (debet/kredit), nominal, dan keterangan.
  - Tabel DataTables (pencarian, pengurutan, pagination, responsif).
  - Edit dan hapus transaksi.
- **Pengaturan**
  - Update aplikasi via GitHub (`git pull`) dengan token `github_pat_xxxxxxxxxxx`.
  - Repository dan branch terdeteksi otomatis dari Git, token disimpan terenkripsi.
  - Tombol migrasi database dan clear cache.
  - Informasi lingkungan aplikasi.
- **Pengguna** (khusus admin)
  - Daftar akun beserta peran (admin/user), jumlah transaksi, dan metode login.
  - Tambah akun baru, ubah nama/email/peran/password, dan hapus akun beserta
    transaksinya.
  - Pengaman: admin terakhir tidak dapat diturunkan perannya atau dihapus.
- **Desain** dengan aksen merah, putih, orange, dan hijau emerald, serta sidebar responsif.
  Favicon dan ikon aplikasi memakai huruf **A** putih di atas latar gradasi
  merah–oranye.

## Aplikasi Android (Flutter)

Versi Android tersedia di folder [`mobile/`](mobile/README.md). Aplikasi ini
terhubung ke API Laravel (`/api/v1`) dan memakai **login Google** yang sama
dengan versi web. Semua data transaksi tetap disimpan di **MySQL pada server**;
aplikasi Android hanya menyimpan token akses (Sanctum) secara aman.

- Tema `shadcn_ui` dengan aksen **merah, putih, dan oranye**.
- Login Google lewat browser (alur OAuth yang sama dengan versi web) atau
  username & password. Niat login dari aplikasi disimpan di **session**, karena
  Google mengembalikan pengguna ke `redirect_uri` tanpa query string asli; server
  lalu menampilkan halaman perantara yang membuka aplikasi melalui
  `intent://…;package=com.billnesia.azam;end` (Chrome) atau `azam://` (browser lain).
- Dashboard, pencatatan (tambah/ubah/hapus), pencarian, filter, dan pagination.
  Setiap akun hanya melihat catatannya sendiri.

```bash
cd mobile
flutter pub get
flutter build apk --release --split-per-abi
```

APK rilis yang siap dipasang juga sudah tersedia di
[`mobile/releases/`](mobile/releases/):

| Arsitektur | Berkas |
| --- | --- |
| v7 (armeabi-v7a) | `azam-tabungan-1.0.3-armeabi-v7a.apk` |
| v8 (arm64-v8a) | `azam-tabungan-1.0.3-arm64-v8a.apk` |

Panduan lengkap (termasuk pembuatan OAuth client Android, SHA-1, dan
`API_BASE_URL`) ada di [`mobile/README.md`](mobile/README.md).

## Keamanan

Audit dan pengerasan berbasis OWASP Top 10 yang sudah diterapkan:

- **Dependensi**: `composer.lock` diperbarui ke versi patched; `composer audit`
  dan `npm audit --omit=dev` bersih.
- **Header & CSP**: middleware `SecurityHeaders` menambahkan CSP berbasis nonce,
  `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, COOP, dan HSTS saat HTTPS. Script inline memakai nonce;
  handler `onsubmit` inline diganti `data-confirm`.
- **Sesi & token**: `SESSION_ENCRYPT=true` default, cookie HttpOnly/SameSite,
  Sanctum token kedaluwarsa 7 hari (`SANCTUM_EXPIRATION`), API hanya menerima
  Bearer token (tanpa auth cookie web), CORS lintas-origin ditolak default.
- **Autentikasi**: rate limit login web/API, respons timing disamakan untuk
  username tidak dikenal, verifikasi `email_verified` Google (web & API),
  proteksi konflik `google_id`, handoff Android memakai PKCE S256, perubahan
  kredensial/peran mencabut token API akun.
- **Injeksi & redirect**: semua query memakai binding Eloquent, argumen Git
  tervalidasi dan token tidak lagi masuk argumen proses, `Referer` lintas-origin
  dibuang dan redirect kembali divalidasi (`SafeRedirect`).
- **Konfigurasi**: `.env.example` memakai `APP_DEBUG=false`; `robots.txt`
  melarang indeks; file `welcome.blade.php` default Laravel dihapus.
- **Logging keamanan**: peristiwa login gagal/berhasil, throttle, handoff,
  perubahan admin ditulis ke `storage/logs/security.log` (tanpa token/password).
- **Admin awal**: seeder tidak lagi memakai password default `password` dan
  tidak menimpa password akun yang sudah ada.
- **Android**: APK rilis ditandatangani keystore rilis (bukan debug), backup
  dinonaktifkan, `http://` ditolak untuk host publik (hanya localhost/jaringan
  privat), deep link divalidasi, verifier PKCE disimpan di secure storage.

Lihat bagian [Keamanan & Penandatanganan](mobile/README.md#keamanan--penandatanganan)
untuk detail sisi Android.

## Kebutuhan

- PHP 8.2 atau lebih baru
- Composer 2
- Node.js 20+ dan npm
- MySQL (default: database `azam`)
- Git (untuk fitur update aplikasi)

## Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# Sesuaikan kredensial database pada .env, lalu:
php artisan migrate --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Akun admin awal

Tidak ada lagi password default `password`. Saat menjalankan
`php artisan migrate --seed` / `php artisan db:seed --class=AdminSeeder --force`:

- Isi `ADMIN_INITIAL_PASSWORD` di `.env` (minimal 12 karakter) untuk menentukan
  password admin awal, **atau**
- biarkan kosong agar seeder membuat password acak yang kuat dan
  menampilkannya sekali di konsol. Simpan password tersebut.

Seeder tidak mengubah password akun `admin` yang sudah ada, sehingga aman
dijalankan ulang. Password dapat diubah kapan saja melalui Tinker:

```bash
php artisan tinker
>>> $user = App\Models\User::where('username', 'admin')->first();
>>> $user->password = 'PasswordBaruYangKuat123';
>>> $user->save();
```

## Troubleshooting: 419 Page Expired

Error **419** berarti token CSRF tidak cocok dengan sesi. Aplikasi ini sudah
menanganinya secara otomatis, tetapi penyebab di bawah tetap perlu dibereskan:

| Penyebab | Cara memastikan | Perbaikan |
| --- | --- | --- |
| `SESSION_SECURE_COOKIE=true` padahal aplikasi diakses lewat **HTTP** | Cookie `azam_tabungan_session` punya atribut `Secure` di DevTools → browser tidak mengirimnya kembali | Biarkan `SESSION_SECURE_COOKIE=null` (otomatis: `Secure` hanya di HTTPS). Nilai `true` pada `APP_URL` http sekarang otomatis dinetralkan |
| Konfigurasi lama masih ter-cache | `bootstrap/cache/config.php` ada setelah `.env` diubah | `php artisan config:clear` atau `php artisan optimize:clear` |
| Sesi kedaluwarsa (`SESSION_LIFETIME`, default 120 menit) | Terjadi setelah halaman dibiarkan lama | Form otomatis dikembalikan **lengkap dengan data** + pesan; cukup kirim ulang |
| Halaman dibuka lagi lewat tombol **Back** | Token berasal dari cache browser | `resources/js/csrf.js` menyegarkan token dari `/csrf-token` saat halaman dipulihkan |
| Berada di balik proxy/CDN (Cloudflare, reverse proxy) | `$request->isSecure()` salah sehingga flag cookie keliru | Isi `TRUSTED_PROXIES=*` di `.env` (otomatis `*` saat `APP_ENV=production`) |
| Tabel `sessions` belum dibuat (`SESSION_DRIVER=database`) | `SQLSTATE[42S02]` di log | `php artisan migrate --force` |
| Formulir sama dibuka di beberapa tab | Tab lama mengirim token yang sudah diganti | Kirim ulang; data yang tadi diisi tidak hilang |

Perilaku penanganan yang sekarang berlaku:

- **Form web**: dialihkan kembali ke halaman asal, seluruh input dikembalikan
  (kecuali `password`), dan muncul banner “Sesi Anda telah berakhir…”.
- **Request AJAX/JSON**: menerima `419` berisi `message` dan `csrf_token` baru;
  `fetch` mengulang permintaan sekali secara otomatis.
- **Tanpa sesi sama sekali**: ditampilkan halaman `resources/views/errors/419.blade.php`.

Cek cepat di server:

```bash
php artisan config:clear
php artisan migrate --force
curl -i https://azam.billnesia.com/csrf-token   # harus 200 + {"token":"..."}
```

## Konfigurasi Login Google

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials).
2. Buat **OAuth 2.0 Client ID** bertipe *Web application*.
3. Tambahkan **Authorized redirect URI**:
   - Lokal: `http://localhost:8000/auth/google/callback`
   - Hosting: `https://azam.billnesia.com/auth/google/callback`
4. Isi `.env`:

```env
GOOGLE_CLIENT_ID=xxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxx
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

# Tidak lagi membatasi login Google; semua akun diizinkan.
GOOGLE_ALLOWED_EMAILS=
```

Lalu jalankan `php artisan config:clear`.

Catatan: email Google wajib sudah terverifikasi (`email_verified`). Jika email Google sama dengan email user lokal yang belum tertaut Google, akun akan ditautkan otomatis; bila akun tersebut sudah tertaut ke identitas Google lain, login ditolak untuk mencegah pengambilalihan akun. Akun Google baru dibuat dengan peran **user**, sedangkan akun `admin` tetap dikelola melalui menu **Pengguna**.

### Troubleshooting: “Akses diblokir: Permintaan aplikasi ini tidak valid”

Pesan tersebut berasal dari Google dan umumnya berarti **`Error 400: redirect_uri_mismatch`**: URI callback yang dikirim aplikasi tidak sama persis dengan yang terdaftar di Google Cloud Console.

1. Pastikan OAuth client bertipe **Web application** (bukan Desktop/Android/iOS).
2. Buka **APIs & Services → Credentials → OAuth 2.0 Client ID** yang dipakai.
3. Pada **Authorized redirect URIs**, tambahkan persis:
   - `http://localhost:8000/auth/google/callback`
   - `http://127.0.0.1:8000/auth/google/callback` (jika memakai host ini)
4. Simpan, lalu tunggu 5–10 menit agar perubahan berlaku.
5. Jalankan `php artisan config:clear`, lalu buka aplikasi melalui URL yang sama dengan URI terdaftar, misalnya `http://localhost:8000`.
6. Jika memakai domain/port lain, sesuaikan `GOOGLE_REDIRECT_URI` di `.env` dan daftarkan URI tersebut.

Jika muncul pesan **“aplikasi ini belum diverifikasi”**, tambahkan email Anda sebagai **Test user** pada OAuth consent screen (mode Testing) atau publish aplikasi.

Jika setelah deploy tombol Google mengarah ke `redirect_uri=http://localhost:8000/...`, berarti `GOOGLE_REDIRECT_URI` di `.env` server belum diubah. Ubah menjadi `https://azam.billnesia.com/auth/google/callback`, lalu jalankan `php artisan optimize:clear`.

## Update Aplikasi via GitHub

1. Masuk ke menu **Pengaturan**.
2. Isi **Personal Access Token** dengan format `github_pat_xxxxxxxxxxx`.
   - Disarankan *fine-grained token* dengan akses **Read** pada repository.
3. Repository dan branch **terdeteksi otomatis** dari remote Git aplikasi (contoh: `aangwie/azam` pada branch `main`), jadi tidak perlu diisi manual. Kolom tersebut hanya perlu diubah jika ingin memakai repository/branch lain.
4. Simpan, lalu tekan **Update Sekarang** untuk menjalankan `git pull`.

Syarat penting: aplikasi harus di-deploy sebagai hasil `git clone` dari repository tersebut. Folder aplikasi harus memiliki direktori `.git`, jika tidak maka `git pull` akan gagal (aplikasi akan menampilkan pesan kesalahan).

Perintah yang dijalankan: `git pull --ff-only <url-repository> <branch>`, dengan token GitHub dikirim lewat environment variable konfigurasi Git (bukan di argumen URL) sehingga tidak terlihat di daftar proses. Jika branch lokal memiliki perubahan yang belum di-commit, pembaruan akan ditolak agar tidak menimpa pekerjaan lokal.

Aset frontend (`public/build`) ikut di-commit ke repository agar perubahan tampilan langsung aktif setelah `git pull`. Jalankan `npm run build` sebelum push jika ada perubahan CSS/JS. Jika dependensi Composer berubah, jalankan `composer install` di server setelah update.

## Deploy ke Hosting (https://azam.billnesia.com)

### 1. Siapkan `.env` di server

`.env` tidak ikut Git (sengaja di-ignore). Buat file `.env` di folder aplikasi server, lalu isi:

```env
APP_NAME="Azam Tabungan"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://azam.billnesia.com
APP_TIMEZONE=Asia/Jakarta

# Hasil dari: php artisan key:generate
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database_dari_cpanel
DB_USERNAME=nama_user_database
DB_PASSWORD=password_database

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

CACHE_STORE=database
QUEUE_CONNECTION=database

SANCTUM_EXPIRATION=10080
CORS_ALLOWED_ORIGINS=

# Opsional: password awal admin (minimal 12 karakter). Kosongkan agar acak.
ADMIN_INITIAL_PASSWORD=

GOOGLE_CLIENT_ID=xxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxx
GOOGLE_REDIRECT_URI="https://azam.billnesia.com/auth/google/callback"
GOOGLE_ALLOWED_EMAILS=
```

Catatan:
- `APP_URL` harus `https://` dan tanpa garis miring di akhir.
- `SESSION_SECURE_COOKIE=true` wajib untuk HTTPS. Jika mengakses lewat http lokal, ubah ke `false`.
- Jangan mengaktifkan `APP_DEBUG=true` di hosting karena dapat membocorkan informasi server.

### 2. Document root

Arahkan document root subdomain `azam.billnesia.com` ke folder **`public`** aplikasi, misalnya:

```
/home/USER/azam/public
```

Jangan mengarahkan ke folder root project, karena `.env` dan folder `vendor` bisa ikut terekspos.

### 3. Perintah di server

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force
php artisan optimize
```

Jika `public/build` sudah ikut ter-commit, tidak perlu menjalankan `npm run build` di server.

Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh web server (biasanya `755` atau `775`).

### 4. Google Cloud Console untuk domain hosting

Tambahkan di OAuth client yang sama:

- **Authorized redirect URI**: `https://azam.billnesia.com/auth/google/callback`
- **Authorized JavaScript origin**: `https://azam.billnesia.com`
- **Authorized domain** (OAuth consent screen): `billnesia.com`

Pastikan SSL `azam.billnesia.com` aktif (Let's Encrypt/AutoSSL di cPanel) sebelum mencoba login Google.

### 5. Catatan shared hosting

Fitur **Update Sekarang** (`git pull`) memerlukan fungsi PHP `proc_open` dan binary `git`. Jika hosting menonaktifkannya, pembaruan dapat dilakukan manual lewat cPanel Git™ Version Control atau terminal SSH.

## Semantik Transaksi

- **Debet** = tabungan masuk, menambah saldo.
- **Kredit** = tabungan keluar/diambil, mengurangi saldo.
- **Saldo** = total debet − total kredit.

Data transaksi bersifat **per pengguna**. Setiap akun hanya melihat, mencatat,
mengubah, dan menghapus transaksinya sendiri, baik dari versi web maupun
aplikasi Android. Admin mengelola akun melalui menu **Pengguna**, tetapi data
tabungan tetap terpisah untuk masing-masing akun.

## Pengujian

```bash
php artisan test
```

Pengujian menggunakan SQLite in-memory (lihat `phpunit.xml`) sehingga tidak mengubah database MySQL Anda.

## Struktur Singkat

```
app/Http/Controllers/Auth/      LoginController, GoogleController
app/Http/Controllers/           DashboardController, TransactionController, SettingsController
app/Models/                     User, Transaction, Setting
database/migrations/            users (tambahan), transactions, settings
resources/views/                layouts, auth, dashboard, transactions, settings
resources/css/app.css           Tailwind 4 + tema DataTables
resources/js/app.js             DataTables + jQuery
```

## Lisensi

Aplikasi ini dibangun di atas Laravel yang dirilis dengan lisensi MIT.
