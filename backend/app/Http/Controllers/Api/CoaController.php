<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCoaRequest;
use App\Http\Requests\UpdateCoaRequest;
use App\Http\Resources\CoaResource;
use App\Models\Coa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CoaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $coas = Coa::query()
            ->where('user_id', $request->user()->id)
            ->with('category')
            ->withCount('transactions')
            ->when($request->filled('coa_category_id'), fn ($q) => $q->where('coa_category_id', $request->integer('coa_category_id')))
            ->when($request->filled('type'), fn ($q) => $q->whereHas('category', fn ($cq) => $cq->where('type', $request->string('type'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->orderBy('code')
            ->get();

        return CoaResource::collection($coas);
    }

    public function store(StoreCoaRequest $request): JsonResponse
    {
        $coa = Coa::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);
        $coa->load('category')->loadCount('transactions');

        return (new CoaResource($coa))
            ->additional(['message' => 'COA berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Coa $coa): CoaResource
    {
        abort_if($coa->user_id !== $request->user()->id, 404);

        $coa->load('category')->loadCount('transactions');

        return new CoaResource($coa);
    }

    public function update(UpdateCoaRequest $request, Coa $coa): JsonResponse
    {
        abort_if($coa->user_id !== $request->user()->id, 404);

        $coa->update($request->validated());
        $coa->load('category')->loadCount('transactions');

        return (new CoaResource($coa))
            ->additional(['message' => 'COA berhasil diperbarui.'])
            ->response();
    }

    public function destroy(Request $request, Coa $coa): JsonResponse
    {
        abort_if($coa->user_id !== $request->user()->id, 404);

        $usedCount = $coa->transactions()->count();

        if ($usedCount > 0) {
            return response()->json([
                'message' => "COA '{$coa->code} - {$coa->name}' tidak dapat dihapus karena masih digunakan oleh {$usedCount} transaksi.",
            ], 422);
        }

        $coa->delete();

        return response()->json([
            'message' => 'COA berhasil dihapus.',
        ]);
    }
}
