# Azam Tabungan — Aplikasi Android (Flutter)

Aplikasi Android untuk mencatat tabungan **masuk (debet)** dan **keluar (kredit)**.
Aplikasi ini adalah klien dari server Laravel di `https://multazam.hiihuu.my.id` dan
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
| `API_BASE_URL` | `https://multazam.hiihuu.my.id/api/v1` | Base URL API Laravel |
| `GOOGLE_WEB_CLIENT_ID` | Web client ID di `lib/core/app_config.dart` | Harus sama dengan `GOOGLE_CLIENT_ID` server |

Base URL API juga dapat diubah **langsung dari aplikasi** melalui menu
**Pengaturan → Koneksi → Base URL API**. Masukkan alamat server Laravel, misalnya
`http://192.168.1.10:8000` atau `https://multazam.hiihuu.my.id/api/v1`; akhiran
`/api/v1` ditambahkan otomatis bila belum ada. Nilai disimpan di perangkat.
Mengganti server akan mengakhiri sesi saat ini sehingga Anda perlu masuk
kembali ke server baru. Koneksi `http://` (tanpa HTTPS) diizinkan untuk server
lokal/jaringan internal.

Contoh:

```bash
flutter run --dart-define=API_BASE_URL=https://multazam.hiihuu.my.id/api/v1
```

## Login Google di Android

Aplikasi memakai **alur OAuth yang sama dengan versi web**, sehingga tidak perlu
OAuth client tambahan atau `google-services.json`:

1. Aplikasi membuat **PKCE** `code_verifier` acak (disimpan di secure storage)
   beserta `code_challenge = base64url(sha256(verifier))`, lalu membuka
   `https://multazam.hiihuu.my.id/auth/google?mobile=android&device=...&code_challenge=...&code_challenge_method=S256`
   di browser perangkat.
2. Server **menyimpan niat handoff beserta `code_challenge` di session** lalu
   mengarahkan ke Google. Session ini penting karena Google hanya mengembalikan
   pengguna ke `redirect_uri` (`/auth/google/callback`) **tanpa** query string
   asli, sehingga parameter `mobile` tidak ikut terbawa.
3. Pengguna memilih akun Google. Server memverifikasi `email_verified`, memproses
   callback seperti login web biasa, membuat **kode sekali pakai** (berlaku 5
   menit, terikat `code_challenge`), lalu menampilkan halaman perantara yang
   membuka aplikasi.
4. Halaman perantara memakai skema `intent://auth/callback?...#Intent;scheme=azam;package=com.billnesia.azam;end`
   pada Chrome/Chromium (skema kustom biasa diabaikan browser), dan `azam://`
   pada browser lain. Tombol **Buka Aplikasi** tersedia sebagai jalur utama
   karena navigasi otomatis bisa diblokir.
5. Aplikasi menukar kode tersebut ke `POST /api/v1/auth/google/exchange` dengan
   `code_verifier`; server memeriksa kecocokannya dengan `code_challenge` lalu
   mengembalikan token Sanctum. Aplikasi lain yang membajak deep link `azam://`
   tidak dapat menukar kode tanpa verifier.

Karena itu, syaratnya hanya konfigurasi Google yang **sudah dipakai versi web**:

- `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` terisi di `.env` server.
- `GOOGLE_REDIRECT_URI` = `https://multazam.hiihuu.my.id/auth/google/callback`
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
| **v7** / armeabi-v7a | `azam-tabungan-1.0.3-armeabi-v7a.apk` | 18,1 MB | HP Android 32-bit |
| **v8** / arm64-v8a | `azam-tabungan-1.0.3-arm64-v8a.apk` | 20,2 MB | Sebagian besar HP Android modern |

Periksa keutuhan unduhan dengan `releases/SHA256SUMS.txt`:

```bash
sha256sum -c SHA256SUMS.txt
```

## Keamanan & Penandatanganan

- APK rilis **1.0.3** ditandatangani dengan keystore rilis di
  `android/azam-release.jks` (konfigurasi `android/key.properties`). Keduanya
  di-ignore Git dan **tidak boleh dibagikan**; simpan cadangannya di tempat aman.
  Tanpa `key.properties`, build release akan ditolak agar tidak jatuh ke debug key.
- Versi 1.0.3 memakai kunci tanda tangan baru. Pengguna 1.0.2 perlu
  **uninstall** aplikasi lama sebelum memasang 1.0.3 (data transaksi tetap aman di
  server; cukup login ulang).
- `allowBackup=false` mencegah token di secure storage ikut backup perangkat.
- `http://` hanya diizinkan untuk localhost/jaringan privat; host publik wajib
  HTTPS.
- Deep link `azam://auth/callback` divalidasi (scheme/host/path) dan kode handoff
  terikat PKCE.
- Kode OAuth Google dan login memakai logging keamanan di server.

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

## Membangun APK Rilis

Buat keystore rilis (sekali saja) lalu isi `android/key.properties`:

```bash
cd mobile/android
keytool -genkeypair -keystore azam-release.jks -alias azam \
  -keyalg RSA -keysize 2048 -validity 10000
```

```properties
storePassword=...
keyPassword=...
keyAlias=azam
storeFile=azam-release.jks
```

Lalu dari folder `mobile/`:

```bash
flutter build apk --release --split-per-abi --target-platform android-arm,android-arm64
```

## Lisensi

MIT.

