import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../models/app_user.dart';

/// Persists the API token and the last known user profile.
class TokenStore {
  TokenStore({FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'azam_token';
  static const _userKey = 'azam_user';
  static const _baseUrlKey = 'azam_base_url';
  static const _pkceKey = 'azam_pkce_verifier';

  final FlutterSecureStorage _storage;

  Future<String?> readBaseUrl() async {
    try {
      final value = await _storage.read(key: _baseUrlKey);
      if (value == null || value.trim().isEmpty) {
        return null;
      }

      return value;
    } catch (_) {
      return null;
    }
  }

  Future<void> saveBaseUrl(String value) async {
    try {
      await _storage.write(key: _baseUrlKey, value: value);
    } catch (_) {
      // Gagal menyimpan konfigurasi tidak boleh membuat aplikasi crash.
    }
  }

  Future<void> savePkceVerifier(String value) async {
    try {
      await _storage.write(key: _pkceKey, value: value);
    } catch (_) {
      // Gagal menyimpan verifier akan menggagalkan exchange dengan aman.
    }
  }

  Future<String?> readPkceVerifier() async {
    try {
      return await _storage.read(key: _pkceKey);
    } catch (_) {
      return null;
    }
  }

  Future<void> clearPkceVerifier() async {
    try {
      await _storage.delete(key: _pkceKey);
    } catch (_) {
      // Abaikan kegagalan hapus verifier.
    }
  }

  Future<String?> readToken() async {
    try {
      return await _storage.read(key: _tokenKey);
    } catch (_) {
      return null;
    }
  }

  Future<AppUser?> readUser() async {
    try {
      final raw = await _storage.read(key: _userKey);
      if (raw == null || raw.isEmpty) {
        return null;
      }

      final decoded = jsonDecode(raw);
      if (decoded is Map<String, dynamic>) {
        return AppUser.fromJson(decoded);
      }
    } catch (_) {
      // Corrupted cache: ignore it and require a fresh login.
    }

    return null;
  }

  Future<void> saveSession(String token, AppUser user) async {
    try {
      await _storage.write(key: _tokenKey, value: token);
      await _storage.write(key: _userKey, value: jsonEncode(user.toJson()));
    } catch (_) {
      // Storage failures should not block a successful login.
    }
  }

  Future<void> saveUser(AppUser user) async {
    try {
      await _storage.write(key: _userKey, value: jsonEncode(user.toJson()));
    } catch (_) {
      // Ignore cache write failures.
    }
  }

  Future<void> clear() async {
    try {
      await _storage.delete(key: _tokenKey);
      await _storage.delete(key: _userKey);
    } catch (_) {
      // Ignore storage failures during logout.
    }
  }
}
