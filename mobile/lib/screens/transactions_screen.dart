import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../core/formatters.dart';
import '../models/transaction.dart';
import '../providers/finance_provider.dart';
import '../theme/app_theme.dart';
import '../widgets/common.dart';
import 'transaction_form_sheet.dart';

class TransactionsScreen extends StatefulWidget {
  const TransactionsScreen({super.key});

  @override
  State<TransactionsScreen> createState() => _TransactionsScreenState();
}

class _TransactionsScreenState extends State<TransactionsScreen> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  void _onSearchChanged(String value) {
    setState(() {});
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      if (!mounted) {
        return;
      }
      context.read<FinanceProvider>().setSearch(value);
    });
  }

  Future<void> _openForm([TransactionRecord? transaction]) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      barrierColor: Colors.black.withValues(alpha: 0.55),
      builder: (_) => TransactionFormSheet(initial: transaction),
    );

    if (saved == true && mounted) {
      _showToast(
        transaction == null
            ? 'Transaksi berhasil disimpan'
            : 'Transaksi berhasil diperbarui',
      );
      if (transaction == null) {
        _searchController.clear();
      }
    }
  }

  Future<void> _confirmDelete(TransactionRecord transaction) async {
    final confirmed = await showShadDialog<bool>(
      context: context,
      builder: (dialogContext) {
        return ShadDialog.alert(
          title: const Text('Hapus transaksi?'),
          description: Text(
            'Transaksi "${transaction.judul}" sebesar ${rupiah(transaction.nominal)} akan dihapus permanen.',
          ),
          actions: <Widget>[
            ShadButton.outline(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: const Text('Batal'),
            ),
            ShadButton.destructive(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: const Text('Hapus'),
            ),
          ],
        );
      },
    );

    if (confirmed != true || !mounted) {
      return;
    }

    final error =
        await context.read<FinanceProvider>().deleteTransaction(transaction);

    if (!mounted) {
      return;
    }

    if (error == null) {
      _showToast('Transaksi berhasil dihapus');
    } else {
      _showToast(error, isError: true);
    }
  }

  void _showToast(String title, {bool isError = false}) {
    final sonner = ShadSonner.of(context);

    sonner.show(
      isError
          ? ShadToast.destructive(
              title: Text(title),
              description: const Text('Silakan coba lagi.'),
            )
          : ShadToast(
              title: Text(title),
              description: const Text('Data sudah tersinkron ke server.'),
            ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final finance = context.watch<FinanceProvider>();
    final theme = ShadTheme.of(context);
    final isWide = MediaQuery.sizeOf(context).width >= 820;

    return Column(
      children: <Widget>[
        Padding(
          padding: EdgeInsets.fromLTRB(isWide ? 28 : 16, 20, isWide ? 28 : 16, 0),
          child: Column(
            children: <Widget>[
              PageHeader(
                title: 'Pencatatan',
                subtitle: 'Kelola uang masuk dan keluar',
                actions: <Widget>[
                  ShadButton(
                    height: 40,
                    leading: const Icon(LucideIcons.plus, size: 16),
                    onPressed: () => _openForm(),
                    child: const Text('Tambah'),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              _SummaryRow(summary: finance.summary),
              const SizedBox(height: 12),
              _FilterBar(
                controller: _searchController,
                jenis: finance.jenis,
                onSearchChanged: _onSearchChanged,
                onClearSearch: () {
                  _searchController.clear();
                  setState(() {});
                  context.read<FinanceProvider>().setSearch('');
                },
                onJenisChanged: (value) {
                  context.read<FinanceProvider>().setJenis(value);
                },
                onRefresh: finance.refresh,
              ),
            ],
          ),
        ),
        if (finance.loadingTransactions)
          const LinearProgressIndicator(
            minHeight: 2,
            color: AppColors.red,
            backgroundColor: AppColors.redSoft,
          )
        else
          const SizedBox(height: 2),
        const SizedBox(height: 8),
        Expanded(
          child: _buildBody(finance, theme, isWide),
        ),
        if (finance.transactionsError == null)
          _PaginationBar(finance: finance, theme: theme),
      ],
    );
  }

  Widget _buildBody(
    FinanceProvider finance,
    ShadThemeData theme,
    bool isWide,
  ) {
    if (finance.transactionsError != null) {
      return ListView(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        children: <Widget>[
          ErrorBanner(
            message: finance.transactionsError!,
            onRetry: finance.loadTransactions,
          ),
        ],
      );
    }

    if (finance.transactions.isEmpty) {
      if (finance.loadingTransactions) {
        return const Center(
          child: CircularProgressIndicator(color: AppColors.red),
        );
      }

      return ListView(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        children: <Widget>[
          EmptyState(
            title: 'Belum ada transaksi',
            message:
                'Tekan tombol Tambah untuk mencatat uang masuk atau keluar pertama Anda.',
            action: ShadButton(
              leading: const Icon(LucideIcons.plus, size: 16),
              onPressed: () => _openForm(),
              child: const Text('Tambah transaksi'),
            ),
          ),
        ],
      );
    }

    if (isWide) {
      return _TransactionTable(
        finance: finance,
        theme: theme,
        onEdit: _openForm,
        onDelete: _confirmDelete,
      );
    }

    return RefreshIndicator(
      color: AppColors.red,
      onRefresh: finance.refresh,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 2, 16, 12),
        itemCount: finance.transactions.length,
        separatorBuilder: (_, __) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final transaction = finance.transactions[index];
          return _TransactionCard(
            transaction: transaction,
            onEdit: () => _openForm(transaction),
            onDelete: () => _confirmDelete(transaction),
          );
        },
      ),
    );
  }
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({required this.summary});

  final TransactionSummary summary;

  @override
  Widget build(BuildContext context) {
    return SurfaceCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      child: Row(
        children: <Widget>[
          Expanded(
            child: _SummaryItem(
              label: 'Masuk',
              value: summary.totalMasuk,
              color: AppColors.emerald,
              background: AppColors.emeraldSoft,
              icon: LucideIcons.arrowDownLeft,
            ),
          ),
          _divider(),
          Expanded(
            child: _SummaryItem(
              label: 'Keluar',
              value: summary.totalKeluar,
              color: AppColors.red,
              background: AppColors.redSoft,
              icon: LucideIcons.arrowUpRight,
            ),
          ),
          _divider(),
          Expanded(
            child: _SummaryItem(
              label: 'Saldo',
              value: summary.saldo,
              color: AppColors.orange,
              background: AppColors.orangeSoft,
              icon: LucideIcons.wallet,
            ),
          ),
        ],
      ),
    );
  }

  Widget _divider() {
    return Container(
      width: 1,
      height: 34,
      color: AppColors.border,
      margin: const EdgeInsets.symmetric(horizontal: 8),
    );
  }
}

class _SummaryItem extends StatelessWidget {
  const _SummaryItem({
    required this.label,
    required this.value,
    required this.color,
    required this.background,
    required this.icon,
  });

  final String label;
  final double value;
  final Color color;
  final Color background;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return Row(
      children: <Widget>[
        Container(
          width: 26,
          height: 26,
          decoration: BoxDecoration(
            color: background,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, size: 13, color: color),
        ),
        const SizedBox(width: 7),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(
                label,
                style: theme.textTheme.small.copyWith(
                  fontSize: 10.5,
                  color: theme.colorScheme.mutedForeground,
                ),
              ),
              FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(
                  rupiah(value),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: color,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _FilterBar extends StatelessWidget {
  const _FilterBar({
    required this.controller,
    required this.jenis,
    required this.onSearchChanged,
    required this.onClearSearch,
    required this.onJenisChanged,
    required this.onRefresh,
  });

  final TextEditingController controller;
  final String jenis;
  final ValueChanged<String> onSearchChanged;
  final VoidCallback onClearSearch;
  final ValueChanged<String> onJenisChanged;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return Column(
      children: <Widget>[
        Row(
          children: <Widget>[
            Expanded(
              child: ShadInput(
                controller: controller,
                placeholder: const Text('Cari keterangan atau nominal'),
                leading: const Icon(LucideIcons.search, size: 16),
                padding:
                    const EdgeInsets.symmetric(horizontal: 13, vertical: 11),
                textInputAction: TextInputAction.search,
                onChanged: onSearchChanged,
                trailing: controller.text.isEmpty
                    ? null
                    : ShadIconButton(
                        icon: const Icon(LucideIcons.x, size: 14),
                        padding: EdgeInsets.zero,
                        onPressed: onClearSearch,
                      ),
              ),
            ),
            const SizedBox(width: 8),
            ShadButton.outline(
              width: 42,
              height: 42,
              padding: EdgeInsets.zero,
              onPressed: onRefresh,
              child: const Icon(LucideIcons.refreshCw, size: 16),
            ),
          ],
        ),
        const SizedBox(height: 9),
        Row(
          children: <Widget>[
            _FilterChip(
              label: 'Semua',
              selected: jenis == 'semua',
              onTap: () => onJenisChanged('semua'),
            ),
            const SizedBox(width: 7),
            _FilterChip(
              label: 'Debet',
              selected: jenis == 'debet',
              color: AppColors.emerald,
              onTap: () => onJenisChanged('debet'),
            ),
            const SizedBox(width: 7),
            _FilterChip(
              label: 'Kredit',
              selected: jenis == 'kredit',
              color: AppColors.red,
              onTap: () => onJenisChanged('kredit'),
            ),
            const Spacer(),
            Text(
              '${controller.text.isEmpty ? '' : 'Mencari... '}',
              style: theme.textTheme.small.copyWith(
                color: theme.colorScheme.mutedForeground,
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _FilterChip extends StatelessWidget {
  const _FilterChip({
    required this.label,
    required this.selected,
    required this.onTap,
    this.color = AppColors.red,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(20),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: selected ? color : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: selected ? color : theme.colorScheme.border,
          ),
        ),
        child: Text(
          label,
          style: theme.textTheme.small.copyWith(
            fontWeight: FontWeight.w700,
            color: selected ? Colors.white : theme.colorScheme.mutedForeground,
          ),
        ),
      ),
    );
  }
}

class _TransactionTable extends StatelessWidget {
  const _TransactionTable({
    required this.finance,
    required this.theme,
    required this.onEdit,
    required this.onDelete,
  });

  final FinanceProvider finance;
  final ShadThemeData theme;
  final ValueChanged<TransactionRecord> onEdit;
  final ValueChanged<TransactionRecord> onDelete;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(28, 0, 28, 0),
      child: SurfaceCard(
        padding: EdgeInsets.zero,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: ShadTable.list(
            header: const <ShadTableCell>[
              ShadTableCell.header(child: Text('Tanggal')),
              ShadTableCell.header(child: Text('Jenis')),
              ShadTableCell.header(child: Text('Nominal')),
              ShadTableCell.header(child: Text('Keterangan')),
              ShadTableCell.header(
                alignment: Alignment.center,
                child: Text('Aksi'),
              ),
            ],
            columnSpanExtent: (index) {
              switch (index) {
                case 0:
                  return const FixedTableSpanExtent(112);
                case 1:
                  return const FixedTableSpanExtent(92);
                case 2:
                  return const FixedTableSpanExtent(145);
                case 4:
                  return const FixedTableSpanExtent(92);
                default:
                  return null;
              }
            },
            children: finance.transactions.map((transaction) {
              return <ShadTableCell>[
                ShadTableCell(
                  child: Text(
                    formatTanggalPendek(transaction.tanggal),
                    style: theme.textTheme.small,
                  ),
                ),
                ShadTableCell(
                  child: JenisBadge(isDebet: transaction.isDebet),
                ),
                ShadTableCell(
                  child: NominalText(
                    transaction: transaction,
                    fontSize: 13,
                    showSign: true,
                  ),
                ),
                ShadTableCell(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      Text(
                        transaction.judul,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: theme.textTheme.small.copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      if (transaction.namaPengguna != null)
                        Text(
                          transaction.namaPengguna!,
                          style: theme.textTheme.small.copyWith(
                            fontSize: 10.5,
                            color: theme.colorScheme.mutedForeground,
                          ),
                        ),
                    ],
                  ),
                ),
                ShadTableCell(
                  alignment: Alignment.center,
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      ShadIconButton(
                        icon: const Icon(LucideIcons.pencil, size: 14),
                        padding: const EdgeInsets.all(4),
                        width: 28,
                        height: 28,
                        onPressed: () => onEdit(transaction),
                      ),
                      ShadIconButton(
                        icon: const Icon(LucideIcons.trash2, size: 14),
                        padding: const EdgeInsets.all(4),
                        width: 28,
                        height: 28,
                        foregroundColor: AppColors.red,
                        onPressed: () => onDelete(transaction),
                      ),
                    ],
                  ),
                ),
              ];
            }).toList(),
          ),
        ),
      ),
    );
  }
}

class _TransactionCard extends StatelessWidget {
  const _TransactionCard({
    required this.transaction,
    required this.onEdit,
    required this.onDelete,
  });

  final TransactionRecord transaction;
  final VoidCallback onEdit;
  final VoidCallback onDelete;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return InkWell(
      onTap: onEdit,
      borderRadius: BorderRadius.circular(16),
      child: SurfaceCard(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppColors.orangeSoft,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      const Icon(
                        LucideIcons.calendarDays,
                        size: 11,
                        color: AppColors.orange,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        formatTanggal(transaction.tanggal),
                        style: const TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF9A3412),
                        ),
                      ),
                    ],
                  ),
                ),
                const Spacer(),
                JenisBadge(isDebet: transaction.isDebet, compact: true),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: <Widget>[
                Expanded(
                  child: Text(
                    transaction.judul,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: theme.textTheme.p.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                NominalText(
                  transaction: transaction,
                  fontSize: 16,
                  showSign: true,
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: <Widget>[
                if (transaction.namaPengguna != null) ...<Widget>[
                  const Icon(
                    LucideIcons.user,
                    size: 11,
                    color: AppColors.mutedInk,
                  ),
                  const SizedBox(width: 4),
                  Flexible(
                    child: Text(
                      transaction.namaPengguna!,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: theme.textTheme.small.copyWith(
                        fontSize: 10.5,
                        color: theme.colorScheme.mutedForeground,
                      ),
                    ),
                  ),
                ],
                const Spacer(),
                ShadIconButton(
                  icon: const Icon(LucideIcons.pencil, size: 14),
                  padding: const EdgeInsets.all(4),
                  width: 30,
                  height: 30,
                  onPressed: onEdit,
                ),
                ShadIconButton(
                  icon: const Icon(LucideIcons.trash2, size: 14),
                  padding: const EdgeInsets.all(4),
                  width: 30,
                  height: 30,
                  foregroundColor: AppColors.red,
                  onPressed: onDelete,
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _PaginationBar extends StatelessWidget {
  const _PaginationBar({required this.finance, required this.theme});

  final FinanceProvider finance;
  final ShadThemeData theme;

  @override
  Widget build(BuildContext context) {
    final meta = finance.meta;
    final isWide = MediaQuery.sizeOf(context).width >= 820;

    return Padding(
      padding: EdgeInsets.fromLTRB(
        isWide ? 28 : 16,
        4,
        isWide ? 28 : 16,
        10,
      ),
      child: Row(
        children: <Widget>[
          Text(
            meta.total == 0
                ? 'Tidak ada data'
                : '${meta.from ?? 0}-${meta.to ?? 0} dari ${meta.total} transaksi',
            style: theme.textTheme.small.copyWith(
              color: theme.colorScheme.mutedForeground,
            ),
          ),
          const Spacer(),
          Text(
            'Hal ${meta.currentPage} / ${meta.lastPage}',
            style: theme.textTheme.small.copyWith(
              color: theme.colorScheme.mutedForeground,
            ),
          ),
          const SizedBox(width: 8),
          ShadIconButton(
            icon: const Icon(LucideIcons.chevronLeft, size: 17),
            width: 34,
            height: 34,
            enabled: meta.hasPrevious,
            onPressed: finance.previousPage,
          ),
          ShadIconButton(
            icon: const Icon(LucideIcons.chevronRight, size: 17),
            width: 34,
            height: 34,
            enabled: meta.hasNext,
            onPressed: finance.nextPage,
          ),
        ],
      ),
    );
  }
}
