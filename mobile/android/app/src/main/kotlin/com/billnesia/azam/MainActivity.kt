package com.billnesia.azam

import android.content.ActivityNotFoundException
import android.content.Intent
import android.net.Uri
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

/**
 * Hosts the Flutter app and exposes two small native helpers:
 *
 *  - `getInitialLink` returns the deep link that cold-started the app.
 *  - `openUrl` opens a URL in the external browser (used for Google login).
 *
 * Links received while the app is already running are forwarded to Dart through
 * the `onDeepLink` callback. Using a method channel keeps the app free of extra
 * plugin dependencies.
 */
class MainActivity : FlutterActivity() {
    private var pendingLink: String? = null
    private var channel: MethodChannel? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        channel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, CHANNEL).apply {
            setMethodCallHandler { call, result ->
                when (call.method) {
                    "getInitialLink" -> {
                        // Baca ulang dari intent sebagai jaring pengaman bila
                        // tautan belum sempat tersimpan saat engine dibuat.
                        if (pendingLink == null) {
                            readInitialLink()
                        }

                        result.success(pendingLink)
                        pendingLink = null
                    }

                    "openUrl" -> {
                        val url = call.argument<String>("url")
                        if (url.isNullOrBlank()) {
                            result.error("invalid_url", "URL kosong.", null)
                        } else {
                            result.success(openInBrowser(url))
                        }
                    }

                    else -> result.notImplemented()
                }
            }
        }

        // Cold start: Dart belum memasang handler, jadi tautan hanya disimpan.
        // Memanggil invokeMethod di sini akan hilang tanpa jejak.
        readInitialLink()
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)

        // Warm start: engine Dart sudah berjalan sehingga aman di-invoke.
        val data = intent.data ?: return

        if (!isOurScheme(data)) {
            return
        }

        val link = data.toString()
        intent.data = null

        val currentChannel = channel

        if (currentChannel == null) {
            pendingLink = link
        } else {
            currentChannel.invokeMethod("onDeepLink", link)
        }
    }

    private fun readInitialLink() {
        val data = intent?.data ?: return

        if (!isOurScheme(data)) {
            return
        }

        pendingLink = data.toString()
        intent.data = null
    }

    private fun isOurScheme(uri: Uri): Boolean {
        return uri.scheme == SCHEME && uri.host == HOST && uri.path == PATH
    }

    private fun openInBrowser(url: String): Boolean {
        val uri = Uri.parse(url)

        if (uri.scheme != "https" && uri.scheme != "http") {
            return false
        }

        return try {
            val browserIntent = Intent(Intent.ACTION_VIEW, uri).apply {
                addCategory(Intent.CATEGORY_BROWSABLE)
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            startActivity(browserIntent)
            true
        } catch (e: ActivityNotFoundException) {
            false
        }
    }

    companion object {
        private const val CHANNEL = "azam/deeplink"
        private const val SCHEME = "azam"
        private const val HOST = "auth"
        private const val PATH = "/callback"
    }
}

