import 'package:intl/intl.dart';

final NumberFormat _rupiahFormat = NumberFormat.currency(
  locale: 'id_ID',
  symbol: 'Rp ',
  decimalDigits: 0,
);

final NumberFormat _decimalFormat = NumberFormat.decimalPattern('id_ID');

/// Formats a number as Indonesian rupiah, e.g. `Rp 1.250.000`.
String rupiah(num value) {
  final formatted = _rupiahFormat.format(value.abs());
  return value < 0 ? '-$formatted' : formatted;
}

/// Formats a number with Indonesian thousand separators without a currency.
String decimalNumber(num value) => _decimalFormat.format(value);

/// Formats a date as `12 November 2026`.
String formatTanggalPanjang(DateTime date) =>
    DateFormat('d MMMM yyyy', 'id_ID').format(date);

/// Formats a date as `12 Nov 2026`.
String formatTanggal(DateTime date) =>
    DateFormat('d MMM yyyy', 'id_ID').format(date);

/// Formats a date as `12/11/2026`.
String formatTanggalPendek(DateTime date) =>
    DateFormat('dd/MM/yyyy', 'id_ID').format(date);

/// Formats the date expected by the Laravel API (`yyyy-MM-dd`).
String formatTanggalApi(DateTime date) => DateFormat('yyyy-MM-dd').format(date);

/// Returns a friendly greeting based on the current hour.
String sapaan() {
  final hour = DateTime.now().hour;

  if (hour < 11) {
    return 'Selamat pagi';
  }
  if (hour < 15) {
    return 'Selamat siang';
  }
  if (hour < 18) {
    return 'Selamat sore';
  }

  return 'Selamat malam';
}

/// Parses a rupiah input such as `1.250.000` into `1250000`.
double parseNominal(String value) {
  final digits = value.replaceAll(RegExp(r'[^0-9]'), '');
  return double.tryParse(digits) ?? 0;
}
