import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../core/formatters.dart';
import '../models/transaction.dart';
import '../providers/finance_provider.dart';
import '../theme/app_theme.dart';
import '../widgets/common.dart';

class TransactionFormSheet extends StatefulWidget {
  const TransactionFormSheet({super.key, this.initial});

  final TransactionRecord? initial;

  @override
  State<TransactionFormSheet> createState() => _TransactionFormSheetState();
}

class _TransactionFormSheetState extends State<TransactionFormSheet> {
  late final TextEditingController _nominalController;
  late final TextEditingController _keteranganController;

  late DateTime _tanggal;
  late String _jenis;
  String? _nominalError;
  String? _error;
  bool _submitting = false;

  bool get _isEditing => widget.initial != null;

  @override
  void initState() {
    super.initState();

    final initial = widget.initial;
    _tanggal = initial?.tanggal ?? DateTime.now();
    _jenis = initial?.jenis ?? TransactionRecord(
      id: 0,
      tanggal: DateTime.now(),
      jenis: 'debet',
      nominal: 0,
    ).jenis;
    _nominalController = TextEditingController(
      text: initial == null ? '' : decimalNumber(initial.nominal),
    );
    _keteranganController =
        TextEditingController(text: initial?.keterangan ?? '');
  }

  @override
  void dispose() {
    _nominalController.dispose();
    _keteranganController.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    FocusScope.of(context).unfocus();

    final nominal = parseNominal(_nominalController.text);

    setState(() {
      _nominalError = nominal <= 0 ? 'Nominal harus lebih besar dari nol.' : null;
      _error = null;
    });

    if (_nominalError != null) {
      return;
    }

    setState(() => _submitting = true);

    final error = await context.read<FinanceProvider>().saveTransaction(
          existing: widget.initial,
          tanggal: _tanggal,
          jenis: _jenis,
          nominal: nominal,
          keterangan: _keteranganController.text,
        );

    if (!mounted) {
      return;
    }

    setState(() => _submitting = false);

    if (error != null) {
      setState(() => _error = error);
      return;
    }

    Navigator.of(context).pop(true);
  }

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;
    final screenWidth = MediaQuery.sizeOf(context).width;
    final horizontal = screenWidth >= 700 ? 32.0 : 20.0;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 640),
          child: Container(
            width: double.infinity,
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
            ),
            child: SafeArea(
              top: false,
              child: SingleChildScrollView(
                padding: EdgeInsets.fromLTRB(horizontal, 18, horizontal, 24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: <Widget>[
                    Center(
                      child: Container(
                        width: 42,
                        height: 4,
                        decoration: BoxDecoration(
                          color: theme.colorScheme.border,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: <Widget>[
                        Container(
                          width: 38,
                          height: 38,
                          decoration: BoxDecoration(
                            color: AppColors.redSoft,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Icon(
                            _isEditing ? LucideIcons.pencil : LucideIcons.plus,
                            color: AppColors.red,
                            size: 18,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              Text(
                                _isEditing
                                    ? 'Edit Transaksi'
                                    : 'Tambah Transaksi',
                                style: theme.textTheme.h4.copyWith(
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -0.3,
                                ),
                              ),
                              Text(
                                'Catat uang masuk atau keluar.',
                                style: theme.textTheme.muted,
                              ),
                            ],
                          ),
                        ),
                        ShadIconButton(
                          icon: const Icon(LucideIcons.x, size: 18),
                          onPressed: _submitting
                              ? null
                              : () => Navigator.of(context).pop(false),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    if (_error != null) ...<Widget>[
                      ErrorBanner(message: _error!),
                      const SizedBox(height: 16),
                    ],
                    _Label(text: 'Tanggal', theme: theme),
                    const SizedBox(height: 6),
                    ShadDatePicker(
                      selected: _tanggal,
                      toMonth: DateTime.now(),
                      selectableDayPredicate: (day) {
                        final now = DateTime.now();
                        final today = DateTime(now.year, now.month, now.day);
                        return !day.isAfter(today);
                      },
                      closeOnSelection: true,
                      formatDate: (date) => formatTanggalPanjang(date),
                      onChanged: (date) {
                        if (date != null) {
                          setState(() => _tanggal = date);
                        }
                      },
                    ),
                    const SizedBox(height: 16),
                    _Label(text: 'Jenis transaksi', theme: theme),
                    const SizedBox(height: 6),
                    _JenisSelector(
                      value: _jenis,
                      onChanged: (value) => setState(() => _jenis = value),
                    ),
                    const SizedBox(height: 16),
                    _Label(text: 'Nominal', theme: theme),
                    const SizedBox(height: 6),
                    ShadInput(
                      controller: _nominalController,
                      placeholder: const Text('0'),
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.next,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 14,
                      ),
                      leading: Text(
                        'Rp',
                        style: theme.textTheme.small.copyWith(
                          fontWeight: FontWeight.w700,
                          color: theme.colorScheme.mutedForeground,
                        ),
                      ),
                      inputFormatters: <TextInputFormatter>[
                        _ThousandsSeparatorFormatter(),
                      ],
                      onChanged: (_) {
                        if (_nominalError != null) {
                          setState(() => _nominalError = null);
                        } else {
                          setState(() {});
                        }
                      },
                    ),
                    if (_nominalError != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 5),
                        child: Text(
                          _nominalError!,
                          style: const TextStyle(
                            color: AppColors.red,
                            fontSize: 12,
                          ),
                        ),
                      )
                    else
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(
                          rupiah(parseNominal(_nominalController.text)),
                          style: theme.textTheme.small.copyWith(
                            color: theme.colorScheme.mutedForeground,
                          ),
                        ),
                      ),
                    const SizedBox(height: 16),
                    _Label(text: 'Keterangan (opsional)', theme: theme),
                    const SizedBox(height: 6),
                    ShadInput(
                      controller: _keteranganController,
                      placeholder: const Text('Contoh: Setoran tabungan bulan ini'),
                      maxLines: 3,
                      maxLength: 500,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 12,
                      ),
                    ),
                    const SizedBox(height: 22),
                    Row(
                      children: <Widget>[
                        Expanded(
                          child: ShadButton.outline(
                            height: 46,
                            enabled: !_submitting,
                            onPressed: () =>
                                Navigator.of(context).pop(false),
                            child: const Text('Batal'),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          flex: 2,
                          child: ShadButton(
                            height: 46,
                            enabled: !_submitting,
                            leading: _submitting
                                ? const SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : Icon(
                                    _isEditing
                                        ? LucideIcons.save
                                        : LucideIcons.plus,
                                    size: 17,
                                  ),
                            onPressed: _submitting ? null : _save,
                            child: Text(
                              _submitting
                                  ? 'Menyimpan...'
                                  : (_isEditing
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Transaksi'),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _Label extends StatelessWidget {
  const _Label({required this.text, required this.theme});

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

class _JenisSelector extends StatelessWidget {
  const _JenisSelector({required this.value, required this.onChanged});

  final String value;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        Expanded(
          child: _JenisOption(
            label: 'Debet',
            description: 'Uang masuk',
            icon: LucideIcons.arrowDownLeft,
            color: AppColors.emerald,
            background: AppColors.emeraldSoft,
            selected: value == 'debet',
            onTap: () => onChanged('debet'),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: _JenisOption(
            label: 'Kredit',
            description: 'Uang keluar',
            icon: LucideIcons.arrowUpRight,
            color: AppColors.red,
            background: AppColors.redSoft,
            selected: value == 'kredit',
            onTap: () => onChanged('kredit'),
          ),
        ),
      ],
    );
  }
}

class _JenisOption extends StatelessWidget {
  const _JenisOption({
    required this.label,
    required this.description,
    required this.icon,
    required this.color,
    required this.background,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final String description;
  final IconData icon;
  final Color color;
  final Color background;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = ShadTheme.of(context);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(13),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 12),
        decoration: BoxDecoration(
          color: selected ? background : Colors.white,
          borderRadius: BorderRadius.circular(13),
          border: Border.all(
            color: selected ? color : theme.colorScheme.border,
            width: selected ? 1.6 : 1,
          ),
        ),
        child: Row(
          children: <Widget>[
            Container(
              width: 30,
              height: 30,
              decoration: BoxDecoration(
                color: selected ? color : background,
                borderRadius: BorderRadius.circular(9),
              ),
              child: Icon(
                icon,
                size: 15,
                color: selected ? Colors.white : color,
              ),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    label,
                    style: theme.textTheme.small.copyWith(
                      fontWeight: FontWeight.w800,
                      color: selected ? color : theme.colorScheme.foreground,
                    ),
                  ),
                  Text(
                    description,
                    style: theme.textTheme.small.copyWith(
                      fontSize: 11,
                      color: theme.colorScheme.mutedForeground,
                    ),
                  ),
                ],
              ),
            ),
            if (selected) Icon(LucideIcons.circleCheck, size: 15, color: color),
          ],
        ),
      ),
    );
  }
}

class _ThousandsSeparatorFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    final digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');

    if (digits.isEmpty) {
      return const TextEditingValue();
    }

    final value = int.tryParse(digits);

    if (value == null) {
      return oldValue;
    }

    final formatted = decimalNumber(value);
    return TextEditingValue(
      text: formatted,
      selection: TextSelection.collapsed(offset: formatted.length),
    );
  }
}
