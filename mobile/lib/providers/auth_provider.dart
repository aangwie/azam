import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:google_sign_in/google_sign_in.dart';

import '../core/api_client.dart';
import '../core/app_config.dart';
import '../models/app_user.dart';
import '../services/token_store.dart';

class AuthProvider extends ChangeNotifier {
  AuthProvider({required ApiClient api, required TokenStore store})
      : _api = api,
        _store = store;

  final ApiClient _api;
  final TokenStore _store;

  bool _initialized = false;
  bool _busy = false;
  bool _googleInitialized = false;
  String? _error;
  String? _token;
  AppUser? _user;

  bool get initialized => _initialized;

  bool get busy => _busy;

  String? get error => _error;

  String? get token => _token;

  AppUser? get user => _user;

  bool get isAuthenticated => _token != null && _user != null;

  /// Restores the previous session, if any, and refreshes the profile.
  Future<void> bootstrap() async {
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
          'device_name': 'Azam Tabungan Android',
        },
      );

      await _applyLogin(response);
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _setBusy(false);
    }
  }

  Future<void> loginWithGoogle() async {
    _setBusy(true);

    try {
      final googleSignIn = GoogleSignIn.instance;

      if (!_googleInitialized) {
        await googleSignIn.initialize(
          serverClientId: AppConfig.googleWebClientId,
        );
        _googleInitialized = true;
      }

      final account = await googleSignIn.authenticate();
      final idToken = account.authentication.idToken;

      if (idToken == null || idToken.isEmpty) {
        throw const GoogleSignInException(
          code: GoogleSignInExceptionCode.unknownError,
          description: 'Google tidak mengirimkan ID token.',
        );
      }

      final response = await _api.post(
        '/auth/google',
        body: <String, dynamic>{
          'id_token': idToken,
          'device_name': 'Azam Tabungan Android',
        },
      );

      await _applyLogin(response);
    } on GoogleSignInException catch (e) {
      if (e.code != GoogleSignInExceptionCode.canceled) {
        _error = e.code == GoogleSignInExceptionCode.clientConfigurationError
            ? 'Login Google belum dikonfigurasi dengan benar pada aplikasi.'
            : (e.description ?? 'Gagal masuk dengan Google.');
      }
    } on ApiException catch (e) {
      _error = e.message;
    } catch (_) {
      _error = 'Gagal masuk dengan Google. Silakan coba lagi.';
    } finally {
      _setBusy(false);
    }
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
}
