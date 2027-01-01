import 'package:flutter_test/flutter_test.dart';

import 'package:azam_tabungan/core/app_config.dart';
import 'package:azam_tabungan/core/formatters.dart';
import 'package:azam_tabungan/models/transaction.dart';

void main() {
  group('AppConfig.normalizeApiBaseUrl', () {
    test('adds /api/v1 when only the host is given', () {
      expect(
        AppConfig.normalizeApiBaseUrl('https://example.com'),
        'https://example.com/api/v1',
      );
    });

    test('keeps the port and removes trailing slashes', () {
      expect(
        AppConfig.normalizeApiBaseUrl('http://192.168.1.10:8000/'),
        'http://192.168.1.10:8000/api/v1',
      );
    });

    test('keeps an existing /api/v1 path', () {
      expect(
        AppConfig.normalizeApiBaseUrl('http://localhost:8000/api/v1/'),
        'http://localhost:8000/api/v1',
      );
    });

    test('defaults to https when the scheme is missing', () {
      expect(
        AppConfig.normalizeApiBaseUrl('server.example.com'),
        'https://server.example.com/api/v1',
      );
    });

    test('rejects invalid urls', () {
      expect(
        () => AppConfig.normalizeApiBaseUrl(''),
        throwsFormatException,
      );
      expect(
        () => AppConfig.normalizeApiBaseUrl('ftp://example.com'),
        throwsFormatException,
      );
      expect(
        () => AppConfig.normalizeApiBaseUrl('https://example.com?x=1'),
        throwsFormatException,
      );
    });
  });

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
