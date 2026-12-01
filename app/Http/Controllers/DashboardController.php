<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $lastDebet = Transaction::query()
            ->where('user_id', $userId)
            ->debet()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $lastKredit = Transaction::query()
            ->where('user_id', $userId)
            ->kredit()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        $totalMasuk = (float) Transaction::query()->where('user_id', $userId)->debet()->sum('nominal');
        $totalKeluar = (float) Transaction::query()->where('user_id', $userId)->kredit()->sum('nominal');
        $saldo = $totalMasuk - $totalKeluar;

        $recentTransactions = Transaction::query()
            ->where('user_id', $userId)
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
            'totalTransaksi' => Transaction::query()->where('user_id', $userId)->count(),
        ]);
    }
}
