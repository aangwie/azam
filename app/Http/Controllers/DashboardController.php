<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     */
    public function index(): View
    {
        $lastDebet = Transaction::query()
            ->debet()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $lastKredit = Transaction::query()
            ->kredit()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $totalMasuk = (float) Transaction::query()->debet()->sum('nominal');
        $totalKeluar = (float) Transaction::query()->kredit()->sum('nominal');
        $saldo = $totalMasuk - $totalKeluar;

        $recentTransactions = Transaction::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'lastDebet' => $lastDebet,
            'lastKredit' => $lastKredit,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldo' => $saldo,
            'recentTransactions' => $recentTransactions,
            'totalTransaksi' => Transaction::query()->count(),
        ]);
    }
}
