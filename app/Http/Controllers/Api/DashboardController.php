<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return the dashboard summary for the Android app.
     */
    public function index(): JsonResponse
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

        $recentTransactions = Transaction::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'last_debet' => $lastDebet ? (new TransactionResource($lastDebet))->resolve() : null,
                'last_kredit' => $lastKredit ? (new TransactionResource($lastKredit))->resolve() : null,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo' => $totalMasuk - $totalKeluar,
                'recent_transactions' => TransactionResource::collection($recentTransactions)->resolve(),
            ],
        ]);
    }
}
