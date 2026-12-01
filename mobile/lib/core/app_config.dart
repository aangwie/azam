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
  /// This value is also used as `serverClientId` on Android so the backend can
  /// verify the Google ID token (`aud` must match this client ID).
  static const String googleWebClientId = String.fromEnvironment(
    'GOOGLE_WEB_CLIENT_ID',
    defaultValue:
        '463116759265-64k4id1cq4vnk5dbpi9naqg9dmq6qk5t.apps.googleusercontent.com',
  );

  static String get apiHost => Uri.tryParse(apiBaseUrl)?.host ?? apiBaseUrl;
}
