import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

/// An error returned by the Laravel API or the network layer.
class ApiException implements Exception {
  ApiException(
    this.message, {
    this.statusCode,
    this.errors = const <String, List<String>>{},
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;

  bool get isUnauthorized => statusCode == 401;

  @override
  String toString() => 'ApiException($statusCode): $message';
}

/// Small JSON API client used by the mobile app.
class ApiClient {
  ApiClient({required this.baseUrl, http.Client? client})
      : _client = client ?? http.Client();

  /// Base URL API. Dapat diubah saat aplikasi berjalan dari menu Pengaturan.
  String baseUrl;
  final http.Client _client;

  String? token;
  void Function()? onUnauthorized;

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? query,
  }) {
    return _send('GET', path, query: query);
  }

  Future<Map<String, dynamic>> post(String path, {Object? body}) {
    return _send('POST', path, body: body);
  }

  Future<Map<String, dynamic>> put(String path, {Object? body}) {
    return _send('PUT', path, body: body);
  }

  Future<Map<String, dynamic>> delete(String path) {
    return _send('DELETE', path);
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, String>? query,
    Object? body,
  }) async {
    final uri = Uri.parse('$baseUrl$path').replace(
      queryParameters: query == null || query.isEmpty ? null : query,
    );

    final headers = <String, String>{
      'Accept': 'application/json',
      if (body != null) 'Content-Type': 'application/json',
      if (token != null && token!.isNotEmpty) 'Authorization': 'Bearer $token',
    };

    http.Response response;

    try {
      final request = http.Request(method, uri)..headers.addAll(headers);

      if (body != null) {
        request.body = jsonEncode(body);
      }

      final streamed = await _client
          .send(request)
          .timeout(const Duration(seconds: 25));
      response = await http.Response.fromStream(streamed);
    } on TimeoutException {
      throw ApiException('Koneksi ke server terlalu lama. Silakan coba lagi.');
    } on http.ClientException {
      throw ApiException(
        'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.',
      );
    } catch (_) {
      throw ApiException('Terjadi kesalahan jaringan. Silakan coba lagi.');
    }

    Map<String, dynamic> payload = <String, dynamic>{};

    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(response.body);
        if (decoded is Map<String, dynamic>) {
          payload = decoded;
        }
      } catch (_) {
        // Ignore non-JSON responses (e.g. an HTML error page).
      }
    }

    if (response.statusCode == 401) {
      onUnauthorized?.call();
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        (payload['message'] as String?) ??
            'Permintaan gagal (${response.statusCode}).',
        statusCode: response.statusCode,
        errors: _parseErrors(payload['errors']),
      );
    }

    return payload;
  }

  Map<String, List<String>> _parseErrors(Object? raw) {
    if (raw is! Map) {
      return const <String, List<String>>{};
    }

    final result = <String, List<String>>{};

    raw.forEach((key, value) {
      if (value is List) {
        result[key.toString()] = value.map((item) => item.toString()).toList();
      } else if (value != null) {
        result[key.toString()] = <String>[value.toString()];
      }
    });

    return result;
  }

  void close() => _client.close();
}
