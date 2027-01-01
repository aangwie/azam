# Azam Tabungan — Aplikasi Android (Flutter)

Aplikasi Android untuk mencatat tabungan **masuk (debet)** dan **keluar (kredit)**.
Aplikasi ini adalah klien dari server Laravel di `https://azam.billnesia.com` dan
memakai **login Google** yang sama dengan versi web.

Seluruh data transaksi disimpan di **MySQL pada server Laravel**. Aplikasi Android
tidak menyimpan data transaksi secara lokal; yang disimpan hanya token akses
(Sanctum) dan profil pengguna terakhir pada penyimpanan aman perangkat.

## Fitur

- Login dengan **Google** (ID token diverifikasi di server) dan login
  **username & password**.
- **Dashboard**: saldo, total masuk, total keluar, nominal terakhir, dan
  transaksi terbaru.
- **Pencatatan**: tambah, ubah, dan hapus transaksi dengan pencarian, filter
  jenis, serta pagination. Setiap akun hanya melihat catatannya sendiri.
- **Pengaturan**: profil (termasuk peran admin/user), info koneksi server, dan
  logout.
- Tema **shadcn_ui** dengan aksen **merah, putih, dan oranye**.

## Teknologi

- Flutter 3.50 / Dart 3.14
- `shadcn_ui` untuk komponen antarmuka
- `provider` untuk manajemen state
- Login Google lewat browser (OAuth server) + deep link `azam://` melalui
  method channel native (tanpa plugin tambahan)
- `flutter_secure_storage` untuk token
- `http` + `intl`

## Konfigurasi

Nilai dapat diubah saat build memakai `--dart-define`:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `API_BASE_URL` | `https://azam.billnesia.com/api/v1` | Base URL API Laravel |
| `GOOGLE_WEB_CLIENT_ID` | Web client ID di `lib/core/app_config.dart` | Harus sama dengan `GOOGLE_CLIENT_ID` server |

Base URL API juga dapat diubah **langsung dari aplikasi** melalui menu
**Pengaturan → Koneksi → Base URL API**. Masukkan alamat server Laravel, misalnya
`http://192.168.1.10:8000` atau `https://azam.billnesia.com/api/v1`; akhiran
`/api/v1` ditambahkan otomatis bila belum ada. Nilai disimpan di perangkat.
Mengganti server akan mengakhiri sesi saat ini sehingga Anda perlu masuk
kembali ke server baru. Koneksi `http://` (tanpa HTTPS) diizinkan untuk server
lokal/jaringan internal.

Contoh:

```bash
flutter run --dart-define=API_BASE_URL=https://azam.billnesia.com/api/v1
```

## Login Google di Android

Aplikasi memakai **alur OAuth yang sama dengan versi web**, sehingga tidak perlu
OAuth client tambahan atau `google-services.json`:

1. Aplikasi membuka `https://azam.billnesia.com/auth/google?mobile=android` di
   browser perangkat.
2. Server **menyimpan niat handoff di session** lalu mengarahkan ke Google.
   Session ini penting karena Google hanya mengembalikan pengguna ke
   `redirect_uri` (`/auth/google/callback`) **tanpa** query string asli, sehingga
   `?mobile=android` tidak ikut terbawa.
3. Pengguna memilih akun Google. Server memproses callback seperti login web
   biasa, membuat **kode sekali pakai** (berlaku 5 menit), lalu menampilkan
   halaman perantara yang membuka aplikasi.
4. Halaman perantara memakai skema `intent://auth/callback?...#Intent;scheme=azam;package=com.billnesia.azam;end`
   pada Chrome/Chromium (skema kustom biasa diabaikan browser), dan `azam://`
   pada browser lain. Tombol **Buka Aplikasi** tersedia sebagai jalur utama
   karena navigasi otomatis bisa diblokir.
5. Aplikasi menukar kode tersebut ke `POST /api/v1/auth/google/exchange` dan
   menerima token Sanctum.

Karena itu, syaratnya hanya konfigurasi Google yang **sudah dipakai versi web**:

- `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` terisi di `.env` server.
- `GOOGLE_REDIRECT_URI` = `https://azam.billnesia.com/auth/google/callback`
  dan URI tersebut terdaftar di **Authorized redirect URIs** pada OAuth client
  bertipe *Web application*.
- Semua akun Google diizinkan masuk; akun baru otomatis dibuat dengan peran
  **user**.

> Jika browser sudah memiliki sesi login web, aplikasi langsung menerima kode
> tanpa memilih akun lagi.

Deep link `azam://auth/callback` didaftarkan pada `AndroidManifest.xml` dan
ditangani oleh `MainActivity.kt` melalui method channel `azam/deeplink`:

- **Cold start** (aplikasi belum berjalan): tautan disimpan lalu diambil Dart
  lewat `getInitialLink()`.
- **Warm start** (aplikasi di latar belakang): tautan dikirim lewat
  `onDeepLink` sehingga login selesai tanpa memuat ulang aplikasi.

### Jika aplikasi tidak terbuka setelah login Google

1. Pastikan APK yang terpasang adalah versi terbaru (folder `releases/`), karena
   perbaikan handoff ada di sisi server **dan** aplikasi.
2. Setelah halaman “Login berhasil” muncul di browser, tekan tombol
   **Buka Aplikasi**. Bila muncul pilihan aplikasi, pilih **Azam Tabungan**.
3. Pastikan aplikasi tidak dinonaktifkan/dibekukan oleh penghemat baterai
   (beberapa perangkat membatasi peluncuran aplikasi dari browser).
4. Cek `php artisan config:clear` di server agar perubahan `.env`/kode terbaca.


## Unduhan APK

APK rilis siap pasang tersedia di folder [`releases/`](releases/).
Pilih sesuai arsitektur perangkat:

| Arsitektur | APK | Ukuran | Perangkat |
| --- | --- | --- | --- |
| **v7** / armeabi-v7a | `azam-tabungan-1.0.0-armeabi-v7a.apk` | 17,2 MB | HP Android 32-bit (keluaran lama) |
| **v8** / arm64-v8a | `azam-tabungan-1.0.0-arm64-v8a.apk` | 19,3 MB | Sebagian besar HP Android modern |
| **x86_64** | `azam-tabungan-1.0.0-x86_64.apk` | 20,5 MB | Emulator Android (Google APIs / Play) |

> Flutter tidak lagi mendukung **x86 32-bit**, sehingga padanan terdekatnya
> adalah **x86_64**. Pakai APK ini hanya untuk emulator.

Periksa keutuhan unduhan dengan `releases/SHA256SUMS.txt`:

```bash
sha256sum -c SHA256SUMS.txt
```

> **Catatan:** APK di folder ini ditandatangani dengan **keystore debug**
> sehingga cocok untuk pengujian dan pemasangan langsung. Untuk publikasi Play
> Store, buat keystore rilis sendiri dan atur `signingConfig` di
> `android/app/build.gradle.kts`.

## Menjalankan & Membangun

```bash
flutter pub get
flutter run                     # jalankan di perangkat/emulator
flutter build apk --release     # APK rilis
```

APK debug dibangun ke `build/app/outputs/flutter-apk/app-debug.apk`.

> **Catatan:** `android/gradle.properties` memuat `kotlin.incremental=false`
> agar build tidak gagal ketika path project mengandung spasi.

## Struktur

```
lib/
  core/        ApiClient, konfigurasi, formatter
  models/      AppUser, TransactionRecord, dsb.
  providers/   AuthProvider, FinanceProvider
  screens/     login, dashboard, pencatatan, pengaturan
  services/    TokenStore (secure storage)
  theme/       tema shadcn merah/putih/oranye
  widgets/     komponen bersama
```

## Pengujian

```bash
flutter test
flutter analyze
```

## Lisensi

MIT.

