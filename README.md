# Azam Tabungan

Aplikasi pencatatan keuangan tabungan **masuk (debet)** dan **keluar (kredit)** berbasis Laravel 12 + Tailwind CSS 4. Aplikasi ini responsif, memiliki dua metode login (username/password dan Google), serta pengaturan pembaruan aplikasi langsung dari GitHub.

## Fitur

- **Login dua metode**
  - Username & password dengan pembatasan percobaan login (rate limit).
  - Login dengan Google (Laravel Socialite).
  - Opsional: batasi email Google yang boleh masuk melalui `GOOGLE_ALLOWED_EMAILS`.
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
  - Pengaturan repository dan branch, token disimpan terenkripsi.
  - Tombol migrasi database dan clear cache.
  - Informasi lingkungan aplikasi.
- **Desain** dengan aksen merah, putih, orange, dan hijau emerald, serta sidebar responsif.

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

### Akun admin default

| Username | Password |
| -------- | -------- |
| `admin`  | `password` |

> **Penting:** segera ubah password default setelah login pertama. Untuk saat ini password dapat diubah melalui Tinker:
>
> ```bash
> php artisan tinker
> >>> $user = App\Models\User::where('username', 'admin')->first();
> >>> $user->password = 'PasswordBaruYangKuat';
> >>> $user->save();
> ```

## Konfigurasi Login Google

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials).
2. Buat **OAuth 2.0 Client ID** bertipe *Web application*.
3. Tambahkan **Authorized redirect URI**: `http://domain-anda/auth/google/callback` (atau `http://localhost:8000/auth/google/callback` untuk lokal).
4. Isi `.env`:

```env
GOOGLE_CLIENT_ID=xxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxx
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

# Opsional, pisahkan dengan koma. Kosongkan untuk hanya mengizinkan email yang sudah terdaftar.
GOOGLE_ALLOWED_EMAILS=email.anda@gmail.com
```

Lalu jalankan `php artisan config:clear`.

Catatan: jika email Google sama dengan email user yang sudah ada, akun akan ditautkan otomatis. Akun Google baru hanya dibuat jika emailnya ada di `GOOGLE_ALLOWED_EMAILS` atau sudah terdaftar sebelumnya.

## Update Aplikasi via GitHub

1. Masuk ke menu **Pengaturan**.
2. Isi **Personal Access Token** dengan format `github_pat_xxxxxxxxxxx`.
   - Disarankan *fine-grained token* dengan akses **Read** pada repository.
3. Isi repository dengan format `pemilik/repository` dan branch (default `main`).
4. Simpan, lalu tekan **Update Sekarang** untuk menjalankan `git pull`.

Syarat penting: aplikasi harus di-deploy sebagai hasil `git clone` dari repository tersebut. Folder aplikasi harus memiliki direktori `.git`, jika tidak maka `git pull` akan gagal (aplikasi akan menampilkan pesan kesalahan).

Aset frontend (`public/build`) ikut di-commit ke repository agar perubahan tampilan langsung aktif setelah `git pull`. Jalankan `npm run build` sebelum push jika ada perubahan CSS/JS. Jika dependensi Composer berubah, jalankan `composer install` di server setelah update.

## Semantik Transaksi

- **Debet** = tabungan masuk, menambah saldo.
- **Kredit** = tabungan keluar/diambil, mengurangi saldo.
- **Saldo** = total debet − total kredit.

Data transaksi saat ini bersifat **global** (satu buku tabungan), sehingga semua user yang berhasil login melihat catatan yang sama. Kolom pembuat transaksi tetap disimpan untuk keperluan audit.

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
