import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import 'core/api_client.dart';
import 'core/app_config.dart';
import 'providers/auth_provider.dart';
import 'providers/finance_provider.dart';
import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'screens/splash_screen.dart';
import 'services/deep_link_service.dart';
import 'services/token_store.dart';
import 'theme/app_theme.dart';

class AzamApp extends StatefulWidget {
  const AzamApp({super.key});

  @override
  State<AzamApp> createState() => _AzamAppState();
}

class _AzamAppState extends State<AzamApp> {
  late final ApiClient _api;
  late final AuthProvider _auth;
  late final FinanceProvider _finance;
  late final DeepLinkService _deepLinks;

  @override
  void initState() {
    super.initState();

    _api = ApiClient(baseUrl: AppConfig.apiBaseUrl);
    _deepLinks = DeepLinkService();
    _auth = AuthProvider(api: _api, store: TokenStore(), deepLinks: _deepLinks);
    _finance = FinanceProvider(api: _api);

    _api.onUnauthorized = _auth.handleUnauthorized;
    _auth.bootstrap();
  }

  @override
  void dispose() {
    _finance.dispose();
    _auth.dispose();
    _deepLinks.dispose();
    _api.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider<AuthProvider>.value(value: _auth),
        ChangeNotifierProvider<FinanceProvider>.value(value: _finance),
      ],
      child: ShadApp(
        title: AppConfig.appName,
        debugShowCheckedModeBanner: false,
        theme: buildLightTheme(),
        darkTheme: buildDarkTheme(),
        themeMode: ThemeMode.light,
        home: const _RootGate(),
      ),
    );
  }
}

class _RootGate extends StatelessWidget {
  const _RootGate();

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    if (!auth.initialized) {
      return const SplashScreen();
    }

    if (!auth.isAuthenticated) {
      return const LoginScreen();
    }

    return const HomeShell();
  }
}
