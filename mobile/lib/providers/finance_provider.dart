import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../core/formatters.dart';
import '../models/transaction.dart';

class FinanceProvider extends ChangeNotifier {
  FinanceProvider({required ApiClient api}) : _api = api;

  final ApiClient _api;

  DashboardData? _dashboard;
  List<TransactionRecord> _transactions = const <TransactionRecord>[];
  TransactionSummary _summary = TransactionSummary.empty;
  PaginationMeta _meta = PaginationMeta.empty;

  bool _loadingDashboard = false;
  bool _loadingTransactions = false;
  bool _saving = false;
  String? _dashboardError;
  String? _transactionsError;

  int _page = 1;
  int _perPage = 10;
  String _search = '';
  String _jenis = 'semua';

  DashboardData? get dashboard => _dashboard;

  List<TransactionRecord> get transactions => _transactions;

  TransactionSummary get summary => _summary;

  PaginationMeta get meta => _meta;

  bool get loadingDashboard => _loadingDashboard;

  bool get loadingTransactions => _loadingTransactions;

  bool get saving => _saving;

  String? get dashboardError => _dashboardError;

  String? get transactionsError => _transactionsError;

  int get page => _page;

  String get search => _search;

  String get jenis => _jenis;

  bool get hasAnyData => _dashboard != null || _transactions.isNotEmpty;

  Future<void> loadAll() async {
    await Future.wait<void>(<Future<void>>[
      loadDashboard(),
      loadTransactions(),
    ]);
  }

  Future<void> refresh() async {
    await Future.wait<void>(<Future<void>>[
      loadDashboard(),
      loadTransactions(),
    ]);
  }

  Future<void> loadDashboard({bool silent = false}) async {
    if (!silent) {
      _loadingDashboard = true;
      _dashboardError = null;
      notifyListeners();
    }

    try {
      final response = await _api.get('/dashboard');
      final data = response['data'];

      if (data is Map<String, dynamic>) {
        _dashboard = DashboardData.fromJson(data);
        _dashboardError = null;
      }
    } on ApiException catch (e) {
      _dashboardError = e.message;
    } catch (_) {
      _dashboardError = 'Gagal memuat dashboard.';
    } finally {
      _loadingDashboard = false;
      notifyListeners();
    }
  }

  Future<void> loadTransactions({
    int? page,
    String? search,
    String? jenis,
    bool silent = false,
  }) async {
    if (page != null) {
      _page = page;
    }

    if (search != null) {
      _search = search;
      _page = 1;
    }

    if (jenis != null) {
      _jenis = jenis;
      _page = 1;
    }

    if (!silent) {
      _loadingTransactions = true;
      _transactionsError = null;
      notifyListeners();
    }

    try {
      final query = <String, String>{
        'page': '$_page',
        'per_page': '$_perPage',
      };

      if (_search.trim().isNotEmpty) {
        query['q'] = _search.trim();
      }

      if (_jenis != 'semua') {
        query['jenis'] = _jenis;
      }

      final response = await _api.get('/transactions', query: query);
      final rawItems = response['data'];
      final rawMeta = response['meta'];
      final rawSummary = response['summary'];

      _transactions = rawItems is List
          ? rawItems
              .whereType<Map<String, dynamic>>()
              .map(TransactionRecord.fromJson)
              .toList()
          : const <TransactionRecord>[];

      _meta = rawMeta is Map<String, dynamic>
          ? PaginationMeta.fromJson(rawMeta)
          : PaginationMeta.empty;

      _summary = rawSummary is Map<String, dynamic>
          ? TransactionSummary.fromJson(rawSummary)
          : TransactionSummary.empty;

      _transactionsError = null;
    } on ApiException catch (e) {
      _transactionsError = e.message;
    } catch (_) {
      _transactionsError = 'Gagal memuat data transaksi.';
    } finally {
      _loadingTransactions = false;
      notifyListeners();
    }
  }

  Future<void> nextPage() async {
    if (!_meta.hasNext) {
      return;
    }

    await loadTransactions(page: _meta.currentPage + 1);
  }

  Future<void> previousPage() async {
    if (!_meta.hasPrevious) {
      return;
    }

    await loadTransactions(page: _meta.currentPage - 1);
  }

  Future<void> setSearch(String value) async {
    await loadTransactions(search: value);
  }

  Future<void> setJenis(String value) async {
    await loadTransactions(jenis: value);
  }

  /// Creates or updates a transaction. Returns an error message, or null on
  /// success.
  Future<String?> saveTransaction({
    TransactionRecord? existing,
    required DateTime tanggal,
    required String jenis,
    required double nominal,
    String? keterangan,
  }) async {
    _saving = true;
    notifyListeners();

    try {
      final body = <String, dynamic>{
        'tanggal': formatTanggalApi(tanggal),
        'jenis': jenis,
        'nominal': nominal,
        'keterangan': (keterangan?.trim().isEmpty ?? true)
            ? null
            : keterangan!.trim(),
      };

      if (existing == null) {
        await _api.post('/transactions', body: body);
        _page = 1;
      } else {
        await _api.put('/transactions/${existing.id}', body: body);
      }

      await Future.wait<void>(<Future<void>>[
        loadDashboard(silent: true),
        loadTransactions(page: _page, silent: true),
      ]);

      return null;
    } on ApiException catch (e) {
      if (e.errors.isNotEmpty) {
        return e.errors.values.expand((messages) => messages).first;
      }

      return e.message;
    } catch (_) {
      return 'Gagal menyimpan transaksi. Silakan coba lagi.';
    } finally {
      _saving = false;
      notifyListeners();
    }
  }

  /// Deletes a transaction. Returns an error message, or null on success.
  Future<String?> deleteTransaction(TransactionRecord transaction) async {
    _saving = true;
    notifyListeners();

    try {
      await _api.delete('/transactions/${transaction.id}');

      if (_transactions.length == 1 && _page > 1) {
        _page -= 1;
      }

      await Future.wait<void>(<Future<void>>[
        loadDashboard(silent: true),
        loadTransactions(page: _page, silent: true),
      ]);

      return null;
    } on ApiException catch (e) {
      return e.message;
    } catch (_) {
      return 'Gagal menghapus transaksi. Silakan coba lagi.';
    } finally {
      _saving = false;
      notifyListeners();
    }
  }

  void reset() {
    _dashboard = null;
    _transactions = const <TransactionRecord>[];
    _summary = TransactionSummary.empty;
    _meta = PaginationMeta.empty;
    _page = 1;
    _search = '';
    _jenis = 'semua';
    _dashboardError = null;
    _transactionsError = null;
    notifyListeners();
  }
}
