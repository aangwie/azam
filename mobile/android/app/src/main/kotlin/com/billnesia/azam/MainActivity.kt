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

        handleIntent(intent)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        handleIntent(intent)
    }

    private fun handleIntent(intent: Intent?) {
        val data = intent?.data ?: return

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

    private fun isOurScheme(uri: Uri): Boolean {
        return uri.scheme == SCHEME && uri.host == HOST
    }

    private fun openInBrowser(url: String): Boolean {
        return try {
            val browserIntent = Intent(Intent.ACTION_VIEW, Uri.parse(url)).apply {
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
    }
}

