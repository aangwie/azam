<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    /**
     * Return a paginated listing of transactions.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in([Transaction::JENIS_DEBET, Transaction::JENIS_KREDIT])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Transaction::query()
            ->where('user_id', $user->id)
            ->with('user')
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if (filled($filters['q'] ?? null)) {
            $search = trim($filters['q']);

            $query->where(function ($builder) use ($search) {
                $builder->where('keterangan', 'like', '%'.$search.'%')
                    ->orWhere('nominal', 'like', $search.'%');
            });
        }

        if (filled($filters['jenis'] ?? null)) {
            $query->where('jenis', $filters['jenis']);
        }

        if (filled($filters['from'] ?? null)) {
            $query->whereDate('tanggal', '>=', $filters['from']);
        }

        if (filled($filters['to'] ?? null)) {
            $query->whereDate('tanggal', '<=', $filters['to']);
        }

        $totalMasuk = (float) (clone $query)->reorder()->where('jenis', Transaction::JENIS_DEBET)->sum('nominal');
        $totalKeluar = (float) (clone $query)->reorder()->where('jenis', Transaction::JENIS_KREDIT)->sum('nominal');

        $perPage = (int) ($filters['per_page'] ?? 25);
        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => TransactionResource::collection($paginator->items())->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'summary' => [
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo' => $totalMasuk - $totalKeluar,
            ],
        ]);
    }

    /**
     * Store a newly recorded transaction.
     */
    public function store(TransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'data' => (new TransactionResource($transaction->load('user')))->resolve($request),
        ], 201);
    }

    /**
     * Update an existing transaction.
     */
    public function update(TransactionRequest $request, Transaction $transaction): JsonResponse
    {
        if ((int) $transaction->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah transaksi ini.'], 403);
        }

        $transaction->update($request->validated());

        return response()->json([
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => (new TransactionResource($transaction->load('user')))->resolve($request),
        ]);
    }

    /**
     * Remove a transaction.
     */
    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        if ((int) $transaction->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus transaksi ini.'], 403);
        }

        $transaction->delete();

        return response()->json(['message' => 'Transaksi berhasil dihapus.']);
    }
}
