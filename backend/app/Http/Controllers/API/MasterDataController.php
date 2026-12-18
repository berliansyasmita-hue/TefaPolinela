<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MasterDataVersion;
use App\Models\Product;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MasterDataController extends Controller
{
    public function __construct(private readonly MasterDataService $masterDataService) {}

    public function categoryTree(): JsonResponse
    {
        return response()->json([
            'data' => Category::recursiveTree(),
        ]);
    }

    public function exportProducts(Request $request): Response|JsonResponse
    {
        $format = strtolower((string) $request->query('format', 'json'));

        if ($format === 'csv') {
            return response($this->masterDataService->exportProductsCsv(), 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="products-tefa.csv"',
            ]);
        }

        return response()->json([
            'data' => Product::withoutGlobalScopes()->with(['tenant', 'category'])->get(),
        ]);
    }

    public function importProducts(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isTenantAdmin(), 403);

        $validated = $request->validate([
            'csv' => ['required', 'string'],
        ]);

        $scopedTenantId = $request->user()->isTenantAdmin() ? $request->user()->tenant_id : null;
        $result = $this->masterDataService->importProductsCsv($validated['csv'], $scopedTenantId);

        return response()->json($result);
    }

    public function restoreProduct(Request $request, int $productId): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isTenantAdmin(), 403);

        $product = $this->masterDataService->restoreProduct($productId);

        return response()->json([
            'message' => 'Produk berhasil dipulihkan.',
            'data' => $product,
        ]);
    }

    public function productVersions(Request $request, int $productId): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isTenantAdmin(), 403);

        $versions = MasterDataVersion::where('entity_type', Product::class)
            ->where('entity_id', $productId)
            ->orderByDesc('version')
            ->get();

        return response()->json(['data' => $versions]);
    }

    public function rollbackProduct(Request $request, int $productId, int $version): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isTenantAdmin(), 403);

        $product = $this->masterDataService->rollbackProductVersion($productId, $version, $request->user()->id);

        return response()->json([
            'message' => "Produk dikembalikan ke versi {$version}.",
            'data' => $product,
        ]);
    }
}
