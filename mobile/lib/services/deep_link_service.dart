import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Receives deep links (`azam://auth/callback?...`) and opens external URLs.
///
/// The native side lives in `MainActivity.kt` and is exposed through a method
/// channel, so the app needs no extra plugin dependency for OAuth handoff.
class DeepLinkService {
  DeepLinkService({MethodChannel? channel})
      : _channel = channel ?? const MethodChannel(_channelName);

  static const String _channelName = 'azam/deeplink';

  final MethodChannel _channel;
  final StreamController<String> _links = StreamController<String>.broadcast();

  bool _listening = false;

  /// Deep links received while the app is running.
  Stream<String> get links => _links.stream;

  /// Registers the native callback once. Safe to call multiple times.
  void listen() {
    if (_listening || kIsWeb) {
      return;
    }

    _listening = true;

    _channel.setMethodCallHandler((MethodCall call) async {
      if (call.method == 'onDeepLink') {
        final Object? argument = call.arguments;

        if (argument is String && argument.isNotEmpty) {
          _links.add(argument);
        }
      }

      return null;
    });
  }

  /// The deep link that cold-started the app, if any.
  Future<String?> getInitialLink() async {
    if (kIsWeb) {
      return null;
    }

    try {
      final String? link = await _channel.invokeMethod<String>('getInitialLink');

      return (link == null || link.isEmpty) ? null : link;
    } on PlatformException {
      return null;
    } on MissingPluginException {
      return null;
    }
  }

  /// Opens [url] in the device browser. Returns `false` when no browser exists.
  Future<bool> openUrl(String url) async {
    if (kIsWeb) {
      return false;
    }

    try {
      final bool? opened = await _channel.invokeMethod<bool>(
        'openUrl',
        <String, String>{'url': url},
      );

      return opened ?? false;
    } on PlatformException {
      return false;
    } on MissingPluginException {
      return false;
    }
  }

  Future<void> dispose() async {
    await _links.close();
  }
}
