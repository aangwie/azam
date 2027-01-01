import 'package:material_ui/material_ui.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'app.dart';
import 'core/app_config.dart';
import 'services/token_store.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID');

  final savedBaseUrl = await TokenStore().readBaseUrl();

  if (savedBaseUrl != null) {
    try {
      AppConfig.setApiBaseUrl(savedBaseUrl);
    } on FormatException {
      // Abaikan nilai tersimpan yang rusak dan pakai base URL default.
    }
  }

  runApp(const AzamApp());
}
