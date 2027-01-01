/// Application configuration.
///
/// Nilai awal dapat ditimpa saat build, misalnya:
/// `flutter build apk --dart-define=API_BASE_URL=https://example.com/api/v1`.
/// Base URL juga dapat diubah langsung dari menu Pengaturan (profil) dan
/// disimpan di perangkat.
class AppConfig {
  const AppConfig._();

  static const String appName = 'Azam Tabungan';
  static const String appVersion = '1.0.3';
  static const String webUrl = 'https://multazam.hiihuu.my.id';

  static const String defaultApiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://multazam.hiihuu.my.id/api/v1',
  );

  static String _apiBaseUrl = defaultApiBaseUrl;

  /// Base URL API yang sedang dipakai aplikasi.
  static String get apiBaseUrl => _apiBaseUrl;

  /// Tetapkan base URL API yang sudah tervalidasi.
  static void setApiBaseUrl(String value) {
    _apiBaseUrl = normalizeApiBaseUrl(value);
  }

  /// The Web OAuth client ID from Google Cloud Console.
  ///
  /// Kept for documentation: the Android app now performs the Google login
  /// through the server (browser based OAuth), so this value is only needed by
  /// the Laravel backend (`GOOGLE_CLIENT_ID`).
  static const String googleWebClientId = String.fromEnvironment(
    'GOOGLE_WEB_CLIENT_ID',
    defaultValue:
        '463116759265-64k4id1cq4vnk5dbpi9naqg9dmq6qk5t.apps.googleusercontent.com',
  );

  /// The device name stored on the Sanctum token.
  static const String deviceName = 'Azam Tabungan Android';

  static String get apiHost => Uri.tryParse(_apiBaseUrl)?.host ?? _apiBaseUrl;

  /// Base URL of the Laravel web application (API base without `/api/v1`).
  static String get webBaseUrl {
    final int index = _apiBaseUrl.indexOf('/api');

    if (index > 0) {
      return _apiBaseUrl.substring(0, index);
    }

    return _apiBaseUrl;
  }

  /// The URL opened in the browser to start the Google login.
  ///
  /// The server redirects back to `azam://auth/callback` with a single-use
  /// code once Google confirms the account.
  static Uri googleAuthUri({
    String device = deviceName,
    String? codeChallenge,
  }) {
    final parameters = <String, String>{
      'mobile': 'android',
      'device': device,
    };

    if (codeChallenge != null && codeChallenge.isNotEmpty) {
      parameters['code_challenge'] = codeChallenge;
      parameters['code_challenge_method'] = 'S256';
    }

    return Uri.parse('$webBaseUrl/auth/google').replace(
      queryParameters: parameters,
    );
  }

  /// Normalisasi base URL API yang diisi pengguna.
  ///
  /// - Menambahkan skema `https://` bila pengguna tidak menuliskannya.
  /// - Menambahkan akhiran `/api/v1` bila belum ada.
  /// - Membuang garis miring di akhir.
  ///
  /// Melempar [FormatException] dengan pesan yang siap ditampilkan bila URL
  /// tidak valid.
  static String normalizeApiBaseUrl(String raw) {
    var value = raw.trim();

    if (value.isEmpty) {
      throw const FormatException('Base URL tidak boleh kosong.');
    }

    if (!RegExp(r'^[a-zA-Z][a-zA-Z0-9+.-]*://').hasMatch(value)) {
      value = 'https://$value';
    }

    final uri = Uri.tryParse(value);

    if (uri == null || !uri.hasAuthority || uri.host.isEmpty) {
      throw const FormatException(
        'Format URL tidak valid. Contoh: https://multazam.hiihuu.my.id/api/v1',
      );
    }

    final scheme = uri.scheme.toLowerCase();

    if (scheme != 'http' && scheme != 'https') {
      throw const FormatException(
        'Base URL harus memakai http:// atau https://.',
      );
    }

    if (uri.hasQuery || uri.hasFragment) {
      throw const FormatException(
        'Base URL tidak boleh memuat tanda tanya (?) atau pagar (#).',
      );
    }

    if (uri.userInfo.isNotEmpty) {
      throw const FormatException(
        'Base URL tidak boleh memuat username atau password.',
      );
    }

    if (scheme == 'http' && !_isLocalOrPrivateHost(uri.host)) {
      throw const FormatException(
        'Base URL http:// hanya diizinkan untuk alamat lokal atau jaringan privat. Gunakan https:// untuk host publik.',
      );
    }

    var path = uri.path;

    while (path.endsWith('/')) {
      path = path.substring(0, path.length - 1);
    }

    if (!path.toLowerCase().endsWith('/api/v1')) {
      path = '$path/api/v1';
    }

    return Uri(
      scheme: scheme,
      host: uri.host,
      port: uri.hasPort ? uri.port : null,
      path: path,
    ).toString();
  }

  /// Apakah host termasuk localhost atau rentang IP privat (RFC 1918/link-local).
  static bool _isLocalOrPrivateHost(String host) {
    final value = host.toLowerCase();

    if (value == 'localhost' ||
        value == '127.0.0.1' ||
        value == '::1' ||
        value.endsWith('.local') ||
        value.endsWith('.localhost')) {
      return true;
    }

    final parts = value.split('.');

    if (parts.length == 4) {
      final numbers = parts.map(int.tryParse).toList();

      if (numbers.every((part) => part != null && part >= 0 && part <= 255)) {
        final a = numbers[0]!;
        final b = numbers[1]!;

        return a == 10 ||
            a == 127 ||
            (a == 192 && b == 168) ||
            (a == 172 && b >= 16 && b <= 31) ||
            (a == 169 && b == 254);
      }
    }

    return false;
  }
}
