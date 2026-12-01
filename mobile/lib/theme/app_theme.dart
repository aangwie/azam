import 'package:material_ui/material_ui.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

/// Brand palette shared by the mobile app.
class AppColors {
  const AppColors._();

  static const Color red = Color(0xFFDC2626);
  static const Color redDark = Color(0xFFB91C1C);
  static const Color redSoft = Color(0xFFFEF2F2);
  static const Color orange = Color(0xFFF97316);
  static const Color orangeSoft = Color(0xFFFFF7ED);
  static const Color emerald = Color(0xFF059669);
  static const Color emeraldSoft = Color(0xFFECFDF5);
  static const Color ink = Color(0xFF1C1917);
  static const Color mutedInk = Color(0xFF78716C);
  static const Color warmWhite = Color(0xFFFFFBF7);
  static const Color border = Color(0xFFF0E4DD);
  static const Color canvas = Color(0xFFFDF8F4);
}

const ShadColorScheme _lightScheme = ShadColorScheme(
  background: AppColors.warmWhite,
  foreground: AppColors.ink,
  card: Colors.white,
  cardForeground: AppColors.ink,
  popover: Colors.white,
  popoverForeground: AppColors.ink,
  primary: AppColors.red,
  primaryForeground: Colors.white,
  secondary: AppColors.redSoft,
  secondaryForeground: AppColors.redDark,
  muted: Color(0xFFF6F1ED),
  mutedForeground: AppColors.mutedInk,
  accent: AppColors.orangeSoft,
  accentForeground: Color(0xFF9A3412),
  destructive: AppColors.red,
  destructiveForeground: Colors.white,
  border: AppColors.border,
  input: Color(0xFFEADCD4),
  ring: AppColors.red,
  selection: Color(0xFFFED7AA),
  custom: <String, Color>{
    'success': AppColors.emerald,
    'successSoft': AppColors.emeraldSoft,
    'orange': AppColors.orange,
    'orangeSoft': AppColors.orangeSoft,
    'redSoft': AppColors.redSoft,
  },
);

const ShadColorScheme _darkScheme = ShadColorScheme(
  background: Color(0xFF17110F),
  foreground: Color(0xFFFDF6F2),
  card: Color(0xFF211917),
  cardForeground: Color(0xFFFDF6F2),
  popover: Color(0xFF211917),
  popoverForeground: Color(0xFFFDF6F2),
  primary: Color(0xFFF87171),
  primaryForeground: Color(0xFF2A0F0F),
  secondary: Color(0xFF3A2320),
  secondaryForeground: Color(0xFFFECACA),
  muted: Color(0xFF2B211E),
  mutedForeground: Color(0xFFD6C5BD),
  accent: Color(0xFF432817),
  accentForeground: Color(0xFFFED7AA),
  destructive: Color(0xFFF87171),
  destructiveForeground: Color(0xFF2A0F0F),
  border: Color(0xFF3B2D28),
  input: Color(0xFF4A3832),
  ring: Color(0xFFF87171),
  selection: Color(0xFF9A3412),
  custom: <String, Color>{
    'success': Color(0xFF34D399),
    'successSoft': Color(0xFF103B2E),
    'orange': Color(0xFFFB923C),
    'orangeSoft': Color(0xFF3B2210),
    'redSoft': Color(0xFF3A1A1A),
  },
);

ShadThemeData buildLightTheme() {
  return ShadThemeData(
    brightness: Brightness.light,
    colorScheme: _lightScheme,
    radius: BorderRadius.circular(14),
    primaryButtonTheme: const ShadButtonTheme(
      backgroundColor: AppColors.red,
      hoverBackgroundColor: AppColors.redDark,
      foregroundColor: Colors.white,
      hoverForegroundColor: Colors.white,
    ),
    destructiveButtonTheme: const ShadButtonTheme(
      backgroundColor: AppColors.red,
      hoverBackgroundColor: AppColors.redDark,
      foregroundColor: Colors.white,
      hoverForegroundColor: Colors.white,
    ),
  );
}

ShadThemeData buildDarkTheme() {
  return ShadThemeData(
    brightness: Brightness.dark,
    colorScheme: _darkScheme,
    radius: BorderRadius.circular(14),
  );
}

/// Reusable gradient used by hero cards and the app logo.
const LinearGradient brandGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: <Color>[AppColors.red, Color(0xFFE23D1E), AppColors.orange],
);

/// Soft background used behind login and empty states.
const LinearGradient warmBackgroundGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: <Color>[Color(0xFFFFF4EC), AppColors.warmWhite, Color(0xFFFFF1E6)],
);
