<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SavedReportFilter;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenantId = ($user->isTenantAdmin() && $user->tenant_id) ? $user->tenant_id : null;

        return response()->json([
            'sales_summary' => $this->reportService->salesSummary($user),
            'product_ranking' => $this->reportService->productRanking($tenantId),
        ]);
    }

    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_a' => ['required', 'date'],
            'to_a' => ['required', 'date'],
            'from_b' => ['required', 'date'],
            'to_b' => ['required', 'date'],
        ]);

        $user = $request->user();
        $tenantId = ($user->isTenantAdmin() && $user->tenant_id) ? $user->tenant_id : null;

        return response()->json(
            $this->reportService->comparePeriods(
                $validated['from_a'],
                $validated['to_a'],
                $validated['from_b'],
                $validated['to_b'],
                $tenantId
            )
        );
    }

    public function saveFilter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'filters' => ['required', 'array'],
        ]);

        $filter = SavedReportFilter::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'filters' => $validated['filters'],
        ]);

        return response()->json(['data' => $filter], 201);
    }
}
