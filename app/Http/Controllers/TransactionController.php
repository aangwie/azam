<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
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
    public function store(TransactionRequest $request): RedirectResponse
    {
        Transaction::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Transaksi berhasil disimpan.');
    }

    /**
     * Update an existing transaction.
     */
    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($request->validated());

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
}
