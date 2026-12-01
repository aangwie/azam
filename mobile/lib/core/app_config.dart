/// Static application configuration.
///
/// Values can be overridden at build time, for example:
/// `flutter build apk --dart-define=API_BASE_URL=https://example.com/api/v1`.
class AppConfig {
  const AppConfig._();

  static const String appName = 'Azam Tabungan';
  static const String appVersion = '1.0.0';
  static const String webUrl = 'https://azam.billnesia.com';

  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://azam.billnesia.com/api/v1',
  );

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

  static String get apiHost => Uri.tryParse(apiBaseUrl)?.host ?? apiBaseUrl;

  /// Base URL of the Laravel web application (API base without `/api/v1`).
  static String get webBaseUrl {
    final int index = apiBaseUrl.indexOf('/api');

    if (index > 0) {
      return apiBaseUrl.substring(0, index);
    }

    return webUrl;
  }

  /// The URL opened in the browser to start the Google login.
  ///
  /// The server redirects back to `azam://auth/callback` with a single-use
  /// code once Google confirms the account.
  static Uri googleAuthUri({String device = deviceName}) {
    return Uri.parse('$webBaseUrl/auth/google').replace(
      queryParameters: <String, String>{
        'mobile': 'android',
        'device': device,
      },
    );
  }
}
