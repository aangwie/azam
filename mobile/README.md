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
  jenis, serta pagination.
- **Pengaturan**: profil, info koneksi server, dan logout.
- Tema **shadcn_ui** dengan aksen **merah, putih, dan oranye**.

## Teknologi

- Flutter 3.50 / Dart 3.14
- `shadcn_ui` untuk komponen antarmuka
- `provider` untuk manajemen state
- `google_sign_in` 7.x (Credential Manager, `serverClientId`)
- `flutter_secure_storage` untuk token
- `http` + `intl`

## Konfigurasi

Nilai dapat diubah saat build memakai `--dart-define`:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `API_BASE_URL` | `https://azam.billnesia.com/api/v1` | Base URL API Laravel |
| `GOOGLE_WEB_CLIENT_ID` | Web client ID di `lib/core/app_config.dart` | Harus sama dengan `GOOGLE_CLIENT_ID` server |

Contoh:

```bash
flutter run --dart-define=API_BASE_URL=https://azam.billnesia.com/api/v1
```

## Menyiapkan Login Google di Android

Login Google di Android memerlukan **OAuth client bertipe Android** di Google
Cloud Console, selain OAuth client Web yang sudah dipakai versi web.

1. Ambil **SHA-1** fingerprint sertifikat aplikasi:

   ```bash
   cd android
   ./gradlew signingReport
   ```

   Untuk build debug gunakan SHA-1 dari keystore `debug`. Untuk Play Store
   gunakan SHA-1 dari App Signing di Play Console.

2. Buka [Google Cloud Console → Credentials](https://console.cloud.google.com/apis/credentials)
   pada project yang sama dengan client Web.
3. Buat **OAuth 2.0 Client ID** bertipe **Android**:
   - **Package name**: `com.billnesia.azam`
   - **SHA-1**: fingerprint dari langkah 1
4. Tidak perlu `google-services.json`; `google_sign_in` 7.x memakai Credential
   Manager dan `serverClientId`.
5. Pastikan `GOOGLE_WEB_CLIENT_ID` aplikasi **sama persis** dengan
   `GOOGLE_CLIENT_ID` di `.env` server, karena server memverifikasi `aud` token.
6. Pastikan email Google pengguna ada di `GOOGLE_ALLOWED_EMAILS` server (atau
   akun sudah terdaftar). Jika tidak, server menolak dengan status 403.

## Unduhan APK

APK rilis siap pasang tersedia di folder [`releases/`](releases/).
Pilih sesuai arsitektur perangkat:

| Arsitektur | APK | Ukuran | Perangkat |
| --- | --- | --- | --- |
| **v7** / armeabi-v7a | `azam-tabungan-1.0.0-armeabi-v7a.apk` | 17,8 MB | HP Android 32-bit (keluaran lama) |
| **v8** / arm64-v8a | `azam-tabungan-1.0.0-arm64-v8a.apk` | 19,9 MB | Sebagian besar HP Android modern |
| **x86_64** | `azam-tabungan-1.0.0-x86_64.apk` | 21,1 MB | Emulator Android (Google APIs / Play) |

> Flutter tidak lagi mendukung **x86 32-bit**, sehingga padanan terdekatnya
> adalah **x86_64**. Pakai APK ini hanya untuk emulator.

Periksa keutuhan unduhan dengan `releases/SHA256SUMS.txt`:

```bash
sha256sum -c SHA256SUMS.txt
```

> **Catatan:** APK di folder ini ditandatangani dengan **keystore debug**
> sehingga cocok untuk pengujian dan pemasangan langsung. Sertifikat debug:
>
> - SHA-1: `A3:37:25:F2:56:81:A1:4F:08:FC:66:20:1A:FE:32:CB:1F:C4:C0:DB`
>
> Gunakan SHA-1 tersebut saat membuat OAuth client Android di Google Cloud
> Console. Untuk publikasi Play Store, buat keystore rilis sendiri dan atur
> `signingConfig` di `android/app/build.gradle.kts`.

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

