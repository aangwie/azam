import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../core/app_config.dart';
import '../providers/auth_provider.dart';
import '../providers/finance_provider.dart';
import '../theme/app_theme.dart';
import '../widgets/app_logo.dart';
import '../widgets/common.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  Future<void> _logout(BuildContext context) async {
    final confirmed = await showShadDialog<bool>(
      context: context,
      builder: (dialogContext) {
        return ShadDialog.alert(
          title: const Text('Keluar dari aplikasi?'),
          description: const Text(
            'Anda perlu masuk kembali untuk melihat dan mencatat transaksi.',
          ),
          actions: <Widget>[
            ShadButton.outline(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: const Text('Batal'),
            ),
            ShadButton.destructive(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: const Text('Keluar'),
            ),
          ],
        );
      },
    );

    if (confirmed != true || !context.mounted) {
      return;
    }

    context.read<FinanceProvider>().reset();
    await context.read<AuthProvider>().logout();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final finance = context.watch<FinanceProvider>();
    final theme = ShadTheme.of(context);
    final user = auth.user;
    final isWide = MediaQuery.sizeOf(context).width >= 820;

    return ListView(
      padding: EdgeInsets.fromLTRB(
        isWide ? 28 : 16,
        20,
        isWide ? 28 : 16,
        28,
      ),
      children: <Widget>[
        const PageHeader(
          title: 'Pengaturan',
          subtitle: 'Akun, koneksi server, dan aplikasi',
        ),
        const SizedBox(height: 18),
        if (user != null)
          SurfaceCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    UserAvatar(user: user, size: 58),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            user.name,
                            style: theme.textTheme.h4.copyWith(
                              fontWeight: FontWeight.w800,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          Text(
                            user.username.isEmpty
                                ? user.email
                                : '@${user.username}',
                            style: theme.textTheme.muted,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 4),
                          Text(
                            user.email,
                            style: theme.textTheme.small.copyWith(
                              color: theme.colorScheme.mutedForeground,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: <Widget>[
                    ShadBadge(
                      backgroundColor: user.googleConnected
                          ? AppColors.emeraldSoft
                          : AppColors.orangeSoft,
                      foregroundColor: user.googleConnected
                          ? AppColors.emerald
                          : AppColors.orange,
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: <Widget>[
                          Icon(
                            user.googleConnected
                                ? LucideIcons.circleCheck
                                : LucideIcons.lock,
                            size: 12,
                            color: user.googleConnected
                                ? AppColors.emerald
                                : AppColors.orange,
                          ),
                          const SizedBox(width: 5),
                          Text(
                            user.googleConnected
                                ? 'Google terhubung'
                                : 'Login username',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              color: user.googleConnected
                                  ? AppColors.emerald
                                  : AppColors.orange,
                            ),
                          ),
                        ],
                      ),
                    ),
                    ShadBadge.outline(
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: <Widget>[
                          const Icon(LucideIcons.shieldCheck, size: 12),
                          const SizedBox(width: 5),
                          Text(
                            'Sesi aman',
                            style: theme.textTheme.small.copyWith(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        const SizedBox(height: 20),
        const SectionTitle(title: 'Koneksi'),
        const SizedBox(height: 10),
        SurfaceCard(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: <Widget>[
              _ServerUrlEditor(theme: theme),
              Divider(height: 1, color: theme.colorScheme.border),
              _InfoRow(
                icon: LucideIcons.wallet,
                label: 'Versi web',
                value: AppConfig.webBaseUrl,
                theme: theme,
              ),
              Divider(height: 1, color: theme.colorScheme.border),
              _InfoRow(
                icon: LucideIcons.user,
                label: 'Metode login',
                value: user?.loginMethod ?? '-',
                theme: theme,
              ),
              Divider(height: 1, color: theme.colorScheme.border),
              _InfoRow(
                icon: LucideIcons.database,
                label: 'Penyimpanan',
                value: 'MySQL di server Laravel',
                theme: theme,
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const SectionTitle(title: 'Aksi'),
        const SizedBox(height: 10),
        Row(
          children: <Widget>[
            Expanded(
              child: ShadButton.outline(
                height: 46,
                leading: finance.loadingDashboard
                    ? const SizedBox(
                        width: 15,
                        height: 15,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: AppColors.red,
                        ),
                      )
                    : const Icon(LucideIcons.refreshCw, size: 16),
                onPressed: finance.loadingDashboard ? null : finance.refresh,
                child: const Text('Muat ulang data'),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: ShadButton.destructive(
                height: 46,
                leading: const Icon(LucideIcons.logOut, size: 16),
                onPressed: auth.busy ? null : () => _logout(context),
                child: const Text('Keluar'),
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        const SectionTitle(title: 'Tentang aplikasi'),
        const SizedBox(height: 10),
        SurfaceCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  const AppLogo(size: 44),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          AppConfig.appName,
                          style: theme.textTheme.large.copyWith(
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        Text(
                          'Versi ${AppConfig.appVersion} • Flutter + shadcn',
                          style: theme.textTheme.small.copyWith(
                            color: theme.colorScheme.mutedForeground,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Text(
                'Aplikasi pencatatan tabungan yang terhubung langsung ke server Laravel. '
                'Semua transaksi disimpan pada database MySQL yang sama dengan versi web, '
                'sehingga data selalu konsisten di mana pun Anda membukanya.',
                style: theme.textTheme.small.copyWith(
                  color: theme.colorScheme.mutedForeground,
                  height: 1.6,
                ),
              ),
              const SizedBox(height: 14),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: <Widget>[
                  _ColorDot(color: AppColors.red, label: 'Merah'),
                  _ColorDot(color: Colors.white, label: 'Putih', bordered: true),
                  _ColorDot(color: AppColors.orange, label: 'Oranye'),
                  _ColorDot(color: AppColors.emerald, label: 'Emerald'),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _ServerUrlEditor extends StatefulWidget {
  const _ServerUrlEditor({required this.theme});

  final ShadThemeData theme;

  @override
  State<_ServerUrlEditor> createState() => _ServerUrlEditorState();
}

class _ServerUrlEditorState extends State<_ServerUrlEditor> {
  late final TextEditingController _controller;
  String? _error;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: AppConfig.apiBaseUrl);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    FocusScope.of(context).unfocus();

    final String normalized;

    try {
      normalized = AppConfig.normalizeApiBaseUrl(_controller.text);
    } on FormatException catch (e) {
      setState(() => _error = e.message);
      return;
    }

    setState(() {
      _error = null;
      _controller.text = normalized;
    });

    if (normalized == AppConfig.apiBaseUrl) {
      return;
    }

    final confirmed = await showShadDialog<bool>(
      context: context,
      builder: (dialogContext) {
        return ShadDialog.alert(
          title: const Text('Ganti server API?'),
          description: Text(
            'Aplikasi akan terhubung ke:\n$normalized\n\n'
            'Sesi saat ini akan berakhir dan Anda perlu masuk kembali.',
          ),
          actions: <Widget>[
            ShadButton.outline(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: const Text('Batal'),
            ),
            ShadButton(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: const Text('Ganti Server'),
            ),
          ],
        );
      },
    );

    if (confirmed != true || !mounted) {
      return;
    }

    setState(() => _saving = true);
    context.read<FinanceProvider>().reset();
    final error = await context.read<AuthProvider>().updateBaseUrl(normalized);

    if (!mounted) {
      return;
    }

    setState(() {
      _saving = false;
      _error = error;
    });
  }

  void _fillDefault() {
    setState(() {
      _controller.text = AppConfig.defaultApiBaseUrl;
      _error = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = widget.theme;
    final errorColor = theme.colorScheme.destructive;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 13),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: AppColors.orangeSoft,
                  borderRadius: BorderRadius.circular(9),
                ),
                child: const Icon(
                  LucideIcons.server,
                  size: 15,
                  color: AppColors.orange,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      'Base URL API',
                      style: theme.textTheme.small.copyWith(
                        fontSize: 10.5,
                        color: theme.colorScheme.mutedForeground,
                      ),
                    ),
                    Text(
                      'Dapat diubah manual sesuai server Laravel Anda',
                      style: theme.textTheme.small.copyWith(
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ShadInput(
            controller: _controller,
            enabled: !_saving,
            placeholder: const Text('https://multazam.hiihuu.my.id/api/v1'),
            leading: const Icon(LucideIcons.link, size: 16),
            keyboardType: TextInputType.url,
            autocorrect: false,
            enableSuggestions: false,
            textInputAction: TextInputAction.done,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            onSubmitted: (_) => _saving ? null : _save(),
            onChanged: (_) {
              if (_error != null) {
                setState(() => _error = null);
              }
            },
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                _error!,
                style: theme.textTheme.small.copyWith(
                  fontSize: 11,
                  color: errorColor,
                ),
              ),
            )
          else
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                'Contoh: http://192.168.1.10:8000 atau https://multazam.hiihuu.my.id/api/v1',
                style: theme.textTheme.small.copyWith(
                  fontSize: 10.5,
                  color: theme.colorScheme.mutedForeground,
                ),
              ),
            ),
          const SizedBox(height: 10),
          Row(
            children: <Widget>[
              Expanded(
                child: ShadButton(
                  height: 40,
                  enabled: !_saving,
                  leading: _saving
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(LucideIcons.save, size: 15),
                  onPressed: _saving ? null : _save,
                  child: Text(_saving ? 'Menyimpan...' : 'Simpan'),
                ),
              ),
              const SizedBox(width: 8),
              ShadButton.outline(
                height: 40,
                enabled: !_saving,
                onPressed: _saving ? null : _fillDefault,
                child: const Text('Default'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
    required this.theme,
  });

  final IconData icon;
  final String label;
  final String value;
  final ShadThemeData theme;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 13),
      child: Row(
        children: <Widget>[
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: AppColors.orangeSoft,
              borderRadius: BorderRadius.circular(9),
            ),
            child: Icon(icon, size: 15, color: AppColors.orange),
          ),
          const SizedBox(width: 11),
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
                Text(
                  value,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: theme.textTheme.small.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _ColorDot extends StatelessWidget {
  const _ColorDot({
    required this.color,
    required this.label,
    this.bordered = false,
  });

  final Color color;
  final String label;
  final bool bordered;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Container(
          width: 13,
          height: 13,
          decoration: BoxDecoration(
            color: color,
            shape: BoxShape.circle,
            border: bordered ? Border.all(color: AppColors.border) : null,
          ),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: theme.textTheme.small.copyWith(
            fontSize: 10.5,
            color: theme.colorScheme.mutedForeground,
          ),
        ),
      ],
    );
  }
}
