<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Return the dashboard summary for the Android app.
     */
    public function index(Request $request): JsonResponse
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

        $recentTransactions = Transaction::query()
            ->where('user_id', $userId)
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
