import 'package:flutter_test/flutter_test.dart';

import 'package:azam_tabungan/core/formatters.dart';
import 'package:azam_tabungan/models/transaction.dart';

void main() {
  group('formatters', () {
    test('rupiah formats Indonesian rupiah', () {
      expect(rupiah(1250000), 'Rp 1.250.000');
    });

    test('rupiah keeps the negative sign', () {
      expect(rupiah(-5000), '-Rp 5.000');
    });

    test('parseNominal strips thousands separators', () {
      expect(parseNominal('1.250.000'), 1250000);
      expect(parseNominal('abc'), 0);
    });
  });

  group('TransactionRecord', () {
    test('parses a debet transaction from the API payload', () {
      final record = TransactionRecord.fromJson(<String, dynamic>{
        'id': 7,
        'tanggal': '2026-12-01',
        'jenis': 'debet',
        'nominal': 250000,
        'keterangan': 'Setoran',
        'user': <String, dynamic>{'name': 'Azam'},
      });

      expect(record.id, 7);
      expect(record.isDebet, isTrue);
      expect(record.nominal, 250000);
      expect(record.judul, 'Setoran');
      expect(record.namaPengguna, 'Azam');
    });

    test('falls back to a default title when keterangan is empty', () {
      final record = TransactionRecord.fromJson(<String, dynamic>{
        'id': 8,
        'tanggal': '2026-12-01',
        'jenis': 'kredit',
        'nominal': 10000,
      });

      expect(record.isDebet, isFalse);
      expect(record.jenisLabel, 'Kredit');
      expect(record.judul, 'Uang keluar');
    });
  });
}
