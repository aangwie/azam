<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display the transaction form and listing.
     */
    public function index(): View
    {
        $transactions = Transaction::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $totalMasuk = (float) $transactions->where('jenis', Transaction::JENIS_DEBET)->sum('nominal');
        $totalKeluar = (float) $transactions->where('jenis', Transaction::JENIS_KREDIT)->sum('nominal');

        return view('transactions.index', [
            'transactions' => $transactions,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldo' => $totalMasuk - $totalKeluar,
        ]);
    }

    /**
     * Store a newly recorded transaction.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $validated['user_id'] = $request->user()->id;

        Transaction::query()->create($validated);

        return back()->with('success', 'Transaksi berhasil disimpan.');
    }

    /**
     * Update an existing transaction.
     */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($this->validated($request));

        return back()->with('success', 'Transaksi berhasil diperbarui.');
    }

    /**
     * Remove a transaction.
     */
    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }

    /**
     * Validate the transaction payload.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jenis' => ['required', Rule::in([Transaction::JENIS_DEBET, Transaction::JENIS_KREDIT])],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'jenis.in' => 'Jenis transaksi hanya boleh Debet atau Kredit.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka.',
            'nominal.gt' => 'Nominal harus lebih besar dari nol.',
            'nominal.max' => 'Nominal terlalu besar.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);
    }
}
