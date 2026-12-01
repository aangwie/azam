class TransactionRecord {
  const TransactionRecord({
    required this.id,
    required this.tanggal,
    required this.jenis,
    required this.nominal,
    this.keterangan,
    this.namaPengguna,
    this.createdAt,
    this.updatedAt,
  });

  final int id;
  final DateTime tanggal;
  final String jenis;
  final double nominal;
  final String? keterangan;
  final String? namaPengguna;
  final DateTime? createdAt;
  final DateTime? updatedAt;

  bool get isDebet => jenis == 'debet';

  String get jenisLabel => isDebet ? 'Debet' : 'Kredit';

  String get judul => (keterangan?.trim().isNotEmpty ?? false)
      ? keterangan!.trim()
      : (isDebet ? 'Uang masuk' : 'Uang keluar');

  factory TransactionRecord.fromJson(Map<String, dynamic> json) {
    final user = json['user'];

    return TransactionRecord(
      id: (json['id'] as num?)?.toInt() ?? 0,
      tanggal: DateTime.tryParse(json['tanggal'] as String? ?? '') ??
          DateTime.now(),
      jenis: json['jenis'] as String? ?? 'debet',
      nominal: (json['nominal'] as num?)?.toDouble() ?? 0,
      keterangan: json['keterangan'] as String?,
      namaPengguna: user is Map<String, dynamic>
          ? user['name'] as String?
          : null,
      createdAt: DateTime.tryParse(json['created_at'] as String? ?? ''),
      updatedAt: DateTime.tryParse(json['updated_at'] as String? ?? ''),
    );
  }

  Map<String, dynamic> toRequestJson() {
    return <String, dynamic>{
      'tanggal': _apiDate(tanggal),
      'jenis': jenis,
      'nominal': nominal,
      'keterangan': keterangan,
    };
  }

  static String _apiDate(DateTime date) {
    final month = date.month.toString().padLeft(2, '0');
    final day = date.day.toString().padLeft(2, '0');
    return '${date.year}-$month-$day';
  }
}

class TransactionSummary {
  const TransactionSummary({
    required this.totalMasuk,
    required this.totalKeluar,
    required this.saldo,
  });

  final double totalMasuk;
  final double totalKeluar;
  final double saldo;

  static const empty = TransactionSummary(
    totalMasuk: 0,
    totalKeluar: 0,
    saldo: 0,
  );

  factory TransactionSummary.fromJson(Map<String, dynamic> json) {
    return TransactionSummary(
      totalMasuk: (json['total_masuk'] as num?)?.toDouble() ?? 0,
      totalKeluar: (json['total_keluar'] as num?)?.toDouble() ?? 0,
      saldo: (json['saldo'] as num?)?.toDouble() ?? 0,
    );
  }
}

class PaginationMeta {
  const PaginationMeta({
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.total,
    this.from,
    this.to,
  });

  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;
  final int? from;
  final int? to;

  bool get hasPrevious => currentPage > 1;

  bool get hasNext => currentPage < lastPage;

  static const empty = PaginationMeta(
    currentPage: 1,
    lastPage: 1,
    perPage: 10,
    total: 0,
  );

  factory PaginationMeta.fromJson(Map<String, dynamic> json) {
    return PaginationMeta(
      currentPage: (json['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (json['last_page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 10,
      total: (json['total'] as num?)?.toInt() ?? 0,
      from: (json['from'] as num?)?.toInt(),
      to: (json['to'] as num?)?.toInt(),
    );
  }
}

class TransactionPageData {
  const TransactionPageData({
    required this.items,
    required this.meta,
    required this.summary,
  });

  final List<TransactionRecord> items;
  final PaginationMeta meta;
  final TransactionSummary summary;
}

class DashboardData {
  const DashboardData({
    required this.lastDebet,
    required this.lastKredit,
    required this.summary,
    required this.recentTransactions,
  });

  final TransactionRecord? lastDebet;
  final TransactionRecord? lastKredit;
  final TransactionSummary summary;
  final List<TransactionRecord> recentTransactions;

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    final recent = json['recent_transactions'];

    return DashboardData(
      lastDebet: json['last_debet'] is Map<String, dynamic>
          ? TransactionRecord.fromJson(json['last_debet'] as Map<String, dynamic>)
          : null,
      lastKredit: json['last_kredit'] is Map<String, dynamic>
          ? TransactionRecord.fromJson(json['last_kredit'] as Map<String, dynamic>)
          : null,
      summary: TransactionSummary(
        totalMasuk: (json['total_masuk'] as num?)?.toDouble() ?? 0,
        totalKeluar: (json['total_keluar'] as num?)?.toDouble() ?? 0,
        saldo: (json['saldo'] as num?)?.toDouble() ?? 0,
      ),
      recentTransactions: recent is List
          ? recent
              .whereType<Map<String, dynamic>>()
              .map(TransactionRecord.fromJson)
              .toList()
          : const <TransactionRecord>[],
    );
  }
}
