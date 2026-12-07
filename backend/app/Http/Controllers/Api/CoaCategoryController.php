<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCoaCategoryRequest;
use App\Http\Requests\UpdateCoaCategoryRequest;
use App\Http\Resources\CoaCategoryResource;
use App\Models\CoaCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CoaCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $categories = CoaCategory::query()
            ->withCount('coas')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderByRaw("CASE WHEN type = 'income' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        return CoaCategoryResource::collection($categories);
    }

    public function store(StoreCoaCategoryRequest $request): JsonResponse
    {
        $category = CoaCategory::create($request->validated());
        $category->loadCount('coas');

        return (new CoaCategoryResource($category))
            ->additional(['message' => 'Kategori COA berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(CoaCategory $coaCategory): CoaCategoryResource
    {
        $coaCategory->loadCount('coas');

        return new CoaCategoryResource($coaCategory);
    }

    public function update(UpdateCoaCategoryRequest $request, CoaCategory $coaCategory): JsonResponse
    {
        $coaCategory->update($request->validated());
        $coaCategory->loadCount('coas');

        return (new CoaCategoryResource($coaCategory))
            ->additional(['message' => 'Kategori COA berhasil diperbarui.'])
            ->response();
    }

    public function destroy(CoaCategory $coaCategory): JsonResponse
    {
        $usedCount = $coaCategory->coas()->count();

        if ($usedCount > 0) {
            return response()->json([
                'message' => "Kategori '{$coaCategory->name}' tidak dapat dihapus karena masih digunakan oleh {$usedCount} COA.",
            ], 422);
        }

        $coaCategory->delete();

        return response()->json([
            'message' => 'Kategori COA berhasil dihapus.',
        ]);
    }
}
