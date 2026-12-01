import 'package:flutter/foundation.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../core/app_config.dart';
import '../providers/auth_provider.dart';
import '../theme/app_theme.dart';
import '../widgets/app_logo.dart';
import '../widgets/common.dart';
import '../widgets/google_logo.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _usernameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _passwordFocus = FocusNode();

  bool _obscure = true;
  String? _usernameError;
  String? _passwordError;

  @override
  void dispose() {
    _usernameController.dispose();
    _passwordController.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();

    final username = _usernameController.text.trim();
    final password = _passwordController.text;

    setState(() {
      _usernameError = username.isEmpty ? 'Username wajib diisi.' : null;
      _passwordError = password.isEmpty ? 'Password wajib diisi.' : null;
    });

    if (_usernameError != null || _passwordError != null) {
      return;
    }

    await context.read<AuthProvider>().login(username, password);
  }

  Future<void> _googleLogin() async {
    FocusScope.of(context).unfocus();
    await context.read<AuthProvider>().loginWithGoogle();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final theme = ShadTheme.of(context);

    return Scaffold(
      backgroundColor: AppColors.warmWhite,
      body: Container(
        decoration: const BoxDecoration(gradient: warmBackgroundGradient),
        child: SafeArea(
          child: LayoutBuilder(
            builder: (context, constraints) {
              final isWide = constraints.maxWidth >= 900;
              final form = _buildForm(auth, theme);

              return Center(
                child: SingleChildScrollView(
                  padding: EdgeInsets.symmetric(
                    horizontal: isWide ? 32 : 18,
                    vertical: 24,
                  ),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 1000),
                    child: isWide
                        ? Container(
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(28),
                              border: Border.all(color: AppColors.border),
                              boxShadow: <BoxShadow>[
                                BoxShadow(
                                  color: AppColors.ink.withValues(alpha: 0.08),
                                  blurRadius: 40,
                                  offset: const Offset(0, 18),
                                ),
                              ],
                            ),
                            child: Row(
                              children: <Widget>[
                                Expanded(
                                  flex: 5,
                                  child: ClipRRect(
                                    borderRadius: const BorderRadius.horizontal(
                                      left: Radius.circular(27),
                                    ),
                                    child: _BrandPanel(theme: theme),
                                  ),
                                ),
                                Expanded(
                                  flex: 6,
                                  child: Padding(
                                    padding: const EdgeInsets.all(40),
                                    child: form,
                                  ),
                                ),
                              ],
                            ),
                          )
                        : Column(
                            children: <Widget>[
                              const AppLogo(size: 64),
                              const SizedBox(height: 14),
                              Text(
                                AppConfig.appName,
                                style: theme.textTheme.h2.copyWith(
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -0.7,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'Kelola tabungan dalam satu tempat.',
                                style: theme.textTheme.muted,
                              ),
                              const SizedBox(height: 22),
                              Container(
                                padding: const EdgeInsets.all(22),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(24),
                                  border: Border.all(color: AppColors.border),
                                  boxShadow: <BoxShadow>[
                                    BoxShadow(
                                      color:
                                          AppColors.ink.withValues(alpha: 0.06),
                                      blurRadius: 28,
                                      offset: const Offset(0, 14),
                                    ),
                                  ],
                                ),
                                child: form,
                              ),
                            ],
                          ),
                  ),
                ),
              );
            },
          ),
        ),
      ),
    );
  }

  Widget _buildForm(AuthProvider auth, ShadThemeData theme) {
    final canUseGoogle = !kIsWeb;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Text(
          'Masuk ke akun Anda',
          style: theme.textTheme.h3.copyWith(
            fontWeight: FontWeight.w800,
            letterSpacing: -0.4,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          'Gunakan username dan password atau akun Google Anda.',
          style: theme.textTheme.muted,
        ),
        const SizedBox(height: 20),
        if (auth.error != null) ...<Widget>[
          ErrorBanner(message: auth.error!),
          const SizedBox(height: 16),
        ],
        _FieldLabel(text: 'Username', theme: theme),
        const SizedBox(height: 6),
        ShadInput(
          controller: _usernameController,
          placeholder: const Text('Masukkan username'),
          leading: const Icon(LucideIcons.user, size: 16),
          textInputAction: TextInputAction.next,
          autofillHints: const <String>[AutofillHints.username],
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          onSubmitted: (_) => _passwordFocus.requestFocus(),
          onChanged: (_) {
            if (_usernameError != null) {
              setState(() => _usernameError = null);
            }
          },
        ),
        if (_usernameError != null) _FieldError(message: _usernameError!),
        const SizedBox(height: 14),
        _FieldLabel(text: 'Password', theme: theme),
        const SizedBox(height: 6),
        ShadInput(
          controller: _passwordController,
          focusNode: _passwordFocus,
          placeholder: const Text('Masukkan password'),
          leading: const Icon(LucideIcons.lock, size: 16),
          obscureText: _obscure,
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          autofillHints: const <String>[AutofillHints.password],
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _submit(),
          trailing: ShadIconButton(
            icon: Icon(
              _obscure ? LucideIcons.eyeOff : LucideIcons.eye,
              size: 17,
            ),
            padding: EdgeInsets.zero,
            onPressed: () => setState(() => _obscure = !_obscure),
          ),
          onChanged: (_) {
            if (_passwordError != null) {
              setState(() => _passwordError = null);
            }
          },
        ),
        if (_passwordError != null) _FieldError(message: _passwordError!),
        const SizedBox(height: 20),
        ShadButton(
          width: double.infinity,
          height: 48,
          enabled: !auth.busy,
          leading: auth.busy
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: Colors.white,
                  ),
                )
              : const Icon(LucideIcons.logIn, size: 17),
          onPressed: auth.busy ? null : _submit,
          child: Text(auth.busy ? 'Memproses...' : 'Masuk'),
        ),
        if (canUseGoogle) ...<Widget>[
          const SizedBox(height: 18),
          Row(
            children: <Widget>[
              const Expanded(child: Divider(color: AppColors.border)),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 10),
                child: Text('atau', style: theme.textTheme.small),
              ),
              const Expanded(child: Divider(color: AppColors.border)),
            ],
          ),
          const SizedBox(height: 14),
          ShadButton.outline(
            width: double.infinity,
            height: 48,
            enabled: !auth.busy,
            leading: const GoogleLogo(size: 19),
            onPressed: auth.busy ? null : _googleLogin,
            child: const Text('Masuk dengan Google'),
          ),
        ],
        const SizedBox(height: 18),
        Text(
          'Dengan masuk, data transaksi disimpan pada server ${AppConfig.apiHost}.',
          textAlign: TextAlign.center,
          style: theme.textTheme.small.copyWith(
            color: theme.colorScheme.mutedForeground,
          ),
        ),
      ],
    );
  }
}

class _BrandPanel extends StatelessWidget {
  const _BrandPanel({required this.theme});

  final ShadThemeData theme;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      constraints: const BoxConstraints(minHeight: 610),
      padding: const EdgeInsets.all(40),
      decoration: const BoxDecoration(gradient: brandGradient),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: <Widget>[
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const AppLogo(size: 58, showShadow: false),
              const SizedBox(height: 28),
              const Text(
                'Azam\nTabungan',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 40,
                  height: 1.05,
                  fontWeight: FontWeight.w900,
                  letterSpacing: -1.2,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                'Catat uang masuk dan keluar, pantau saldo, dan kelola tabungan keluarga dari mana saja.',
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.88),
                  fontSize: 15,
                  height: 1.55,
                ),
              ),
            ],
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              _Feature(text: 'Pencatatan cepat dan rapi'),
              _Feature(text: 'Saldo otomatis dan akurat'),
              _Feature(text: 'Sinkron dengan versi web'),
            ],
          ),
          Text(
            'Aman, sederhana, dan selalu dalam kendali Anda.',
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.75),
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }
}

class _Feature extends StatelessWidget {
  const _Feature({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: <Widget>[
          Container(
            width: 22,
            height: 22,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.18),
              shape: BoxShape.circle,
            ),
            child: const Icon(LucideIcons.check, color: Colors.white, size: 13),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.92),
                fontSize: 13.5,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _FieldLabel extends StatelessWidget {
  const _FieldLabel({required this.text, required this.theme});

  final String text;
  final ShadThemeData theme;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: theme.textTheme.small.copyWith(
        fontWeight: FontWeight.w700,
        color: theme.colorScheme.foreground,
      ),
    );
  }
}

class _FieldError extends StatelessWidget {
  const _FieldError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 5),
      child: Text(
        message,
        style: const TextStyle(color: AppColors.red, fontSize: 12),
      ),
    );
  }
}
