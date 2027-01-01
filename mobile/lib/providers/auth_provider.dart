import 'dart:async';
import 'dart:convert';
import 'dart:math';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../core/app_config.dart';
import '../models/app_user.dart';
import '../services/deep_link_service.dart';
import '../services/token_store.dart';

class AuthProvider extends ChangeNotifier {
  AuthProvider({
    required ApiClient api,
    required TokenStore store,
    required DeepLinkService deepLinks,
  })  : _api = api,
        _store = store,
        _deepLinks = deepLinks;

  final ApiClient _api;
  final TokenStore _store;
  final DeepLinkService _deepLinks;

  /// How long the app waits for the browser to come back after a Google login.
  ///
  /// Disamakan dengan masa berlaku kode sekali pakai di server (5 menit).
  static const Duration _googleHandoffTimeout = Duration(minutes: 5);

  bool _initialized = false;
  bool _busy = false;
  String? _error;
  String? _token;
  AppUser? _user;
  Completer<String?>? _googleCompleter;
  StreamSubscription<String>? _deepLinkSubscription;

  bool get initialized => _initialized;

  bool get busy => _busy;

  String? get error => _error;

  String? get token => _token;

  AppUser? get user => _user;

  bool get isAuthenticated => _token != null && _user != null;

  /// Restores the previous session, if any, and refreshes the profile.
  Future<void> bootstrap() async {
    _deepLinks.listen();
    _deepLinkSubscription ??= _deepLinks.links.listen(_handleDeepLink);

    final initialLink = await _deepLinks.getInitialLink();

    if (initialLink != null) {
      // Tunggu penyelesaiannya agar status login sudah final sebelum UI
      // memutuskan menampilkan halaman login atau dashboard.
      await _completeInitialLink(initialLink);
    }

    final token = await _store.readToken();

    if (token == null || token.isEmpty) {
      _initialized = true;
      notifyListeners();
      return;
    }

    _token = token;
    _api.token = token;

    final cachedUser = await _store.readUser();

    if (cachedUser != null) {
      _user = cachedUser;
      _initialized = true;
      notifyListeners();
      unawaited(_refreshProfile());
      return;
    }

    await _refreshProfile();
    _initialized = true;
    notifyListeners();
  }

  Future<void> login(String username, String password) async {
    _setBusy(true);

    try {
      final response = await _api.post(
        '/login',
        body: <String, dynamic>{
          'username': username.trim(),
          'password': password,
          'device_name': AppConfig.deviceName,
        },
      );

      await _applyLogin(response);
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _setBusy(false);
    }
  }

  /// Starts the Google login in the device browser.
  ///
  /// The Laravel backend handles the OAuth exchange (the same flow used by the
  /// web app) and returns to `azam://auth/callback` with a single-use code,
  /// which is then exchanged for a Sanctum API token.
  Future<void> loginWithGoogle() async {
    if (_googleCompleter != null) {
      return;
    }

    _setBusy(true);

    final completer = Completer<String?>();
    _googleCompleter = completer;

    try {
      // PKCE: verifier hanya disimpan di perangkat dan tidak pernah dikirim
      // ke browser. Server mengikat kode handoff ke challenge turunannya,
      // sehingga aplikasi lain yang membajak skema azam:// tetap tidak bisa
      // menukar kode menjadi token.
      final verifier = _generateCodeVerifier();
      await _store.savePkceVerifier(verifier);

      final opened = await _deepLinks.openUrl(
        AppConfig.googleAuthUri(codeChallenge: _codeChallenge(verifier)).toString(),
      );

      if (!opened) {
        await _store.clearPkceVerifier();
        _error =
            'Tidak dapat membuka browser untuk login Google. Pastikan ada aplikasi browser di perangkat ini.';
        return;
      }

      final code = await completer.future.timeout(
        _googleHandoffTimeout,
        onTimeout: () => null,
      );

      if (code == null) {
        await _store.clearPkceVerifier();
        _error ??=
            'Login Google belum selesai. Silakan ulangi dan selesaikan proses di browser.';
        return;
      }

      await _exchangeCode(code);
    } on ApiException catch (e) {
      _error = e.message;
    } catch (_) {
      _error = 'Gagal masuk dengan Google. Silakan coba lagi.';
    } finally {
      _googleCompleter = null;
      _setBusy(false);
    }
  }

  /// Mengubah base URL API dan menyimpannya di perangkat.
  ///
  /// Mengembalikan pesan kesalahan, atau `null` bila berhasil. Karena token
  /// akses terikat pada server lama, sesi saat ini diakhiri sehingga pengguna
  /// perlu masuk kembali ke server baru.
  Future<String?> updateBaseUrl(String input) async {
    final String normalized;

    try {
      normalized = AppConfig.normalizeApiBaseUrl(input);
    } on FormatException catch (e) {
      return e.message;
    }

    if (normalized == AppConfig.apiBaseUrl) {
      return null;
    }

    await _store.saveBaseUrl(normalized);
    AppConfig.setApiBaseUrl(normalized);
    _api.baseUrl = normalized;
    await _clearSession();

    return null;
  }

  Future<void> logout() async {
    _setBusy(true);

    try {
      await _api.post('/logout');
    } catch (_) {
      // The local session is cleared even when the server cannot be reached.
    }

    await _clearSession();
    _setBusy(false);
  }

  /// Called by the API client when the server rejects the current token.
  void handleUnauthorized() {
    if (_token == null) {
      return;
    }

    unawaited(_clearSession());
  }

  void clearError() {
    if (_error == null) {
      return;
    }

    _error = null;
    notifyListeners();
  }

  static String _generateCodeVerifier() {
    final random = Random.secure();
    final bytes = List<int>.generate(32, (_) => random.nextInt(256));

    return base64UrlEncode(bytes).replaceAll('=', '');
  }

  static String _codeChallenge(String verifier) {
    final digest = sha256.convert(utf8.encode(verifier));

    return base64UrlEncode(digest.bytes).replaceAll('=', '');
  }

  static bool _isAuthCallback(Uri uri) {
    return uri.scheme == 'azam' &&
        uri.host == 'auth' &&
        uri.path == '/callback';
  }

  /// Processes the link that launched the app and waits for the result.
  Future<void> _completeInitialLink(String link) async {
    final uri = Uri.tryParse(link);

    if (uri == null || !_isAuthCallback(uri)) {
      return;
    }

    final error = uri.queryParameters['error'];

    if (error != null && error.isNotEmpty) {
      _error = error;
      notifyListeners();
      return;
    }

    final code = uri.queryParameters['code'];

    if (code == null || code.isEmpty) {
      return;
    }

    await _exchangeCode(code);
  }

  /// Handles a link received from the native side.
  void _handleDeepLink(String link) {
    final uri = Uri.tryParse(link);

    if (uri == null || !_isAuthCallback(uri)) {
      return;
    }

    final code = uri.queryParameters['code'];
    final error = uri.queryParameters['error'];
    final completer = _googleCompleter;

    if (error != null && error.isNotEmpty) {
      if (completer != null && !completer.isCompleted) {
        _error = error;
        completer.complete(null);
      } else {
        _error = error;
        notifyListeners();
      }

      return;
    }

    if (code == null || code.isEmpty) {
      return;
    }

    if (completer != null && !completer.isCompleted) {
      completer.complete(code);
      return;
    }

    // The app was restarted by the deep link: finish the login immediately.
    unawaited(_exchangeCode(code));
  }

  /// Exchanges a single-use handoff code for an API token.
  Future<void> _exchangeCode(String code) async {
    final wasBusy = _busy;

    if (!wasBusy) {
      _setBusy(true);
    }

    try {
      final verifier = await _store.readPkceVerifier();

      if (verifier == null || verifier.isEmpty) {
        _error =
            'Verifikasi login Google tidak ditemukan. Silakan ulangi login dari awal.';
        return;
      }

      final response = await _api.post(
        '/auth/google/exchange',
        body: <String, dynamic>{
          'code': code,
          'code_verifier': verifier,
          'device_name': AppConfig.deviceName,
        },
      );

      await _applyLogin(response);
    } on ApiException catch (e) {
      _error = e.message;
    } catch (_) {
      _error = 'Gagal menyelesaikan login Google. Silakan coba lagi.';
    } finally {
      await _store.clearPkceVerifier();

      if (!wasBusy) {
        _setBusy(false);
      }
    }
  }

  Future<void> _applyLogin(Map<String, dynamic> response) async {
    final data = response['data'];

    if (data is! Map<String, dynamic>) {
      throw ApiException('Respons server tidak dikenali.');
    }

    final token = data['token'] as String?;
    final userJson = data['user'];

    if (token == null || token.isEmpty || userJson is! Map<String, dynamic>) {
      throw ApiException('Respons login tidak lengkap.');
    }

    final user = AppUser.fromJson(userJson);

    _token = token;
    _user = user;
    _error = null;
    _api.token = token;

    await _store.saveSession(token, user);
    _initialized = true;
    notifyListeners();
  }

  Future<void> _refreshProfile() async {
    try {
      final response = await _api.get('/me');
      final data = response['data'];

      if (data is Map<String, dynamic>) {
        _user = AppUser.fromJson(data);
        await _store.saveUser(_user!);
        notifyListeners();
      }
    } on ApiException catch (e) {
      if (e.isUnauthorized) {
        await _clearSession();
      }
    } catch (_) {
      // Keep the cached profile when the network is unavailable.
    }
  }

  Future<void> _clearSession() async {
    _token = null;
    _user = null;
    _error = null;
    _api.token = null;
    await _store.clear();
    notifyListeners();
  }

  void _setBusy(bool value) {
    _busy = value;
    if (value) {
      _error = null;
    }
    notifyListeners();
  }

  @override
  void dispose() {
    _deepLinkSubscription?.cancel();
    _deepLinkSubscription = null;
    _googleCompleter = null;
    super.dispose();
  }
}
