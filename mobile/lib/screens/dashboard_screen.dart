import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../core/formatters.dart';
import '../models/transaction.dart';
import '../providers/auth_provider.dart';
import '../providers/finance_provider.dart';
import '../theme/app_theme.dart';
import '../widgets/common.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({super.key, required this.onOpenTransactions});

  final VoidCallback onOpenTransactions;

  @override
  Widget build(BuildContext context) {
    final finance = context.watch<FinanceProvider>();
    final auth = context.watch<AuthProvider>();
    final theme = ShadTheme.of(context);
    final data = finance.dashboard;
    final userName = auth.user?.name.split(' ').first ?? 'Pengguna';
    final isWide = MediaQuery.sizeOf(context).width >= 800;
    final padding = EdgeInsets.fromLTRB(
      isWide ? 28 : 16,
      20,
      isWide ? 28 : 16,
      28,
    );

    if (data == null && finance.loadingDashboard) {
      return const Center(
        child: CircularProgressIndicator(color: AppColors.red),
      );
    }

    if (data == null) {
      return ListView(
        padding: padding,
        children: <Widget>[
          PageHeader(
            title: 'Dashboard',
            subtitle: '${sapaan()}, $userName',
          ),
          const SizedBox(height: 16),
          ErrorBanner(
            message: finance.dashboardError ??
                'Data dashboard belum tersedia. Silakan muat ulang.',
            onRetry: finance.loadDashboard,
          ),
        ],
      );
    }

    return RefreshIndicator(
      color: AppColors.red,
      onRefresh: finance.refresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: padding,
        children: <Widget>[
          PageHeader(
            title: 'Dashboard',
            subtitle: '${sapaan()}, $userName',
            actions: <Widget>[
              ShadButton.outline(
                width: 40,
                height: 40,
                padding: EdgeInsets.zero,
                onPressed: finance.refresh,
                child: finance.loadingDashboard
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: AppColors.red,
                        ),
                      )
                    : const Icon(LucideIcons.refreshCw, size: 17),
              ),
            ],
          ),
          if (finance.dashboardError != null) ...<Widget>[
            const SizedBox(height: 14),
            ErrorBanner(
              message: finance.dashboardError!,
              onRetry: finance.loadDashboard,
            ),
          ],
          const SizedBox(height: 18),
          _BalanceHero(summary: data.summary),
          const SizedBox(height: 18),
          LayoutBuilder(
            builder: (context, constraints) {
              final first = _LastTransactionCard(
                title: 'Nominal terakhir masuk',
                transaction: data.lastDebet,
                isDebet: true,
              );
              final second = _LastTransactionCard(
                title: 'Nominal terakhir keluar',
                transaction: data.lastKredit,
                isDebet: false,
              );

              if (constraints.maxWidth < 560) {
                return Column(
                  children: <Widget>[
                    first,
                    const SizedBox(height: 12),
                    second,
                  ],
                );
              }

              return Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  Expanded(child: first),
                  const SizedBox(width: 12),
                  Expanded(child: second),
                ],
              );
            },
          ),
          const SizedBox(height: 22),
          SectionTitle(
            title: 'Transaksi terbaru',
            subtitle: '5 pencatatan terakhir',
            action: TextButton(
              onPressed: onOpenTransactions,
              style: TextButton.styleFrom(
                foregroundColor: AppColors.red,
                padding: const EdgeInsets.symmetric(horizontal: 8),
                minimumSize: const Size(0, 34),
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
              child: const Row(
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  Text('Lihat semua'),
                  SizedBox(width: 4),
                  Icon(LucideIcons.arrowRight, size: 14),
                ],
              ),
            ),
          ),
          const SizedBox(height: 10),
          if (data.recentTransactions.isEmpty)
            EmptyState(
              title: 'Belum ada transaksi',
              message:
                  'Mulai catat uang masuk atau keluar agar saldo tabungan terlihat di sini.',
              action: ShadButton(
                leading: const Icon(LucideIcons.plus, size: 16),
                onPressed: onOpenTransactions,
                child: const Text('Catat transaksi'),
              ),
            )
          else
            SurfaceCard(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              child: Column(
                children: <Widget>[
                  for (var index = 0;
                      index < data.recentTransactions.length;
                      index++) ...<Widget>[
                    _RecentTransactionRow(
                      transaction: data.recentTransactions[index],
                      onTap: onOpenTransactions,
                    ),
                    if (index < data.recentTransactions.length - 1)
                      Divider(height: 1, color: theme.colorScheme.border),
                  ],
                ],
              ),
            ),
          const SizedBox(height: 10),
          Text(
            'Sinkron otomatis dengan data di server.',
            textAlign: TextAlign.center,
            style: theme.textTheme.small.copyWith(
              color: theme.colorScheme.mutedForeground,
            ),
          ),
        ],
      ),
    );
  }
}

class _BalanceHero extends StatelessWidget {
  const _BalanceHero({required this.summary});

  final TransactionSummary summary;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: brandGradient,
        borderRadius: BorderRadius.circular(22),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.red.withValues(alpha: 0.28),
            blurRadius: 28,
            offset: const Offset(0, 14),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: <Widget>[
          Positioned(
            right: -40,
            top: -50,
            child: Container(
              width: 170,
              height: 170,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.12),
              ),
            ),
          ),
          Positioned(
            right: 40,
            bottom: -60,
            child: Container(
              width: 120,
              height: 120,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.08),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(22),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Container(
                      width: 34,
                      height: 34,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(11),
                      ),
                      child: const Icon(LucideIcons.wallet,
                          color: Colors.white, size: 18),
                    ),
                    const SizedBox(width: 10),
                    Text(
                      'SALDO SAAT INI',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.82),
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.1,
                      ),
                    ),
                    const Spacer(),
                    ShadBadge(
                      backgroundColor: Colors.white.withValues(alpha: 0.18),
                      foregroundColor: Colors.white,
                      child: const Text(
                        'Live',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    rupiah(summary.saldo),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 38,
                      height: 1.05,
                      fontWeight: FontWeight.w900,
                      letterSpacing: -1.1,
                    ),
                  ),
                ),
                const SizedBox(height: 22),
                Row(
                  children: <Widget>[
                    Expanded(
                      child: _HeroStat(
                        label: 'Total masuk',
                        value: summary.totalMasuk,
                        icon: LucideIcons.arrowDownLeft,
                      ),
                    ),
                    Container(
                      width: 1,
                      height: 34,
                      color: Colors.white.withValues(alpha: 0.22),
                      margin: const EdgeInsets.symmetric(horizontal: 14),
                    ),
                    Expanded(
                      child: _HeroStat(
                        label: 'Total keluar',
                        value: summary.totalKeluar,
                        icon: LucideIcons.arrowUpRight,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _HeroStat extends StatelessWidget {
  const _HeroStat({
    required this.label,
    required this.value,
    required this.icon,
  });

  final String label;
  final double value;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Row(
          children: <Widget>[
            Icon(icon, color: Colors.white.withValues(alpha: 0.75), size: 13),
            const SizedBox(width: 5),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.78),
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 3),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: Alignment.centerLeft,
          child: Text(
            rupiah(value),
            style: const TextStyle(
              color: Colors.white,
              fontSize: 16,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.3,
            ),
          ),
        ),
      ],
    );
  }
}

class _LastTransactionCard extends StatelessWidget {
  const _LastTransactionCard({
    required this.title,
    required this.transaction,
    required this.isDebet,
  });

  final String title;
  final TransactionRecord? transaction;
  final bool isDebet;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);
    final color = isDebet ? AppColors.emerald : AppColors.orange;
    final background = isDebet ? AppColors.emeraldSoft : AppColors.orangeSoft;
    final item = transaction;

    return SurfaceCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: background,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(
                  isDebet ? LucideIcons.arrowDownLeft : LucideIcons.arrowUpRight,
                  color: color,
                  size: 17,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  title,
                  style: theme.textTheme.small.copyWith(
                    color: theme.colorScheme.mutedForeground,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          if (item == null)
            Text(
              'Belum ada data',
              style: theme.textTheme.large.copyWith(
                fontWeight: FontWeight.w700,
                color: theme.colorScheme.mutedForeground,
              ),
            )
          else ...<Widget>[
            FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: Text(
                rupiah(item.nominal),
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.6,
                  color: color,
                ),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              '${formatTanggal(item.tanggal)} • ${item.judul}',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: theme.textTheme.small.copyWith(
                color: theme.colorScheme.mutedForeground,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _RecentTransactionRow extends StatelessWidget {
  const _RecentTransactionRow({
    required this.transaction,
    required this.onTap,
  });

  final TransactionRecord transaction;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);
    final color = transaction.isDebet ? AppColors.emerald : AppColors.red;
    final background =
        transaction.isDebet ? AppColors.emeraldSoft : AppColors.redSoft;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Row(
          children: <Widget>[
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: background,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                transaction.isDebet
                    ? LucideIcons.arrowDownLeft
                    : LucideIcons.arrowUpRight,
                color: color,
                size: 17,
              ),
            ),
            const SizedBox(width: 11),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    transaction.judul,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: theme.textTheme.small.copyWith(
                      fontWeight: FontWeight.w700,
                      color: theme.colorScheme.foreground,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    formatTanggalPanjang(transaction.tanggal),
                    style: theme.textTheme.small.copyWith(
                      color: theme.colorScheme.mutedForeground,
                      fontSize: 11.5,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 10),
            NominalText(
              transaction: transaction,
              fontSize: 13.5,
              showSign: true,
            ),
          ],
        ),
      ),
    );
  }
}
