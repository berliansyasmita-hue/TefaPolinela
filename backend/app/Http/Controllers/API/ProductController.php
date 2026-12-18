<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\ProductIndexRequest;
use App\Http\Requests\API\SlugLookupRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Return a paginated list of available products with optional filters.
     *
     * Supported query params (validated via ProductIndexRequest):
     *   - search   : string (max:100) — filter by product name or description
     *   - category : string (slug)    — filter by category slug
     *   - tenant   : string (slug)    — filter by tenant slug
     *   - page     : int (1-1000)     — pagination
     */
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        $query = Product::withoutGlobalScopes()
            ->with(['tenant', 'category'])
            ->where('is_available', true);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            // ILIKE (case-insensitive) is PostgreSQL-specific; fall back to LIKE for SQLite in tests
            $likeOp = config('database.default') === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('products.name', $likeOp, "%{$search}%")
                    ->orWhere('products.description', $likeOp, "%{$search}%")
                    ->orWhereHas('category', function ($cq) use ($search, $likeOp): void {
                        $cq->where('name', $likeOp, "%{$search}%");
                    })
                    ->orWhereHas('tenant', function ($tq) use ($search, $likeOp): void {
                        $tq->where('name', $likeOp, "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request): void {
                $q->where('slug', $request->string('category')->trim()->value());
            });
        }

        if ($request->filled('tenant')) {
            $query->whereHas('tenant', function ($q) use ($request): void {
                $q->where('slug', $request->string('tenant')->trim()->value());
            });
        }

        $perPage = min(max($request->integer('per_page', 12), 1), 50);
        $products = $query->orderBy('products.name')->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Return a single product by slug.
     */
    public function show(SlugLookupRequest $request, string $slug): ProductResource|JsonResponse
    {
        $product = Product::withoutGlobalScopes()
            ->with(['tenant', 'category'])
            ->where('slug', $slug)
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        return new ProductResource($product);
    }
}
