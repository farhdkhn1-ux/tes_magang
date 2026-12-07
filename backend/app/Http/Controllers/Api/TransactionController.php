<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->with('coa.category')
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->string('end_date')))
            ->when($request->filled('coa_id'), fn ($q) => $q->where('coa_id', $request->integer('coa_id')))
            ->when($request->filled('coa_category_id'), fn ($q) => $q->whereHas('coa', fn ($cq) => $cq->where('coa_category_id', $request->integer('coa_category_id'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('description', 'like', $term)
                        ->orWhereHas('coa', fn ($cq) => $cq->where('code', 'like', $term)->orWhere('name', 'like', $term));
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if ($request->input('per_page') === 'all') {
            return TransactionResource::collection($query->get());
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        return TransactionResource::collection($query->paginate($perPage));
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);
        $transaction->load('coa.category');

        return (new TransactionResource($transaction))
            ->additional(['message' => 'Transaksi berhasil dicatat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Transaction $transaction): TransactionResource
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);

        $transaction->load('coa.category');

        return new TransactionResource($transaction);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);

        $transaction->update($request->validated());
        $transaction->load('coa.category');

        return (new TransactionResource($transaction))
            ->additional(['message' => 'Transaksi berhasil diperbarui.'])
            ->response();
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);

        $transaction->delete();

        return response()->json([
            'message' => 'Transaksi berhasil dihapus.',
        ]);
    }
}
