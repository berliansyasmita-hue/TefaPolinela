<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Sales summary from DB View scoped by user role (F45, F47, F51, F53).
     *
     * @return array<int, object>
     */
    public function salesSummary(?User $user = null): array
    {
        $query = DB::table('v_sales_summary');

        if ($user && $user->isTenantAdmin() && $user->tenant_id !== null) {
            $query->where('tenant_id', $user->tenant_id);
        }

        return $query->orderByDesc('total_revenue')->get()->all();
    }

    /**
     * Product ranking using SQL window functions (F46, F106).
     *
     * @return array<int, object>
     */
    public function productRanking(?int $tenantId = null): array
    {
        $params = [];
        $where = '';
        if ($tenantId !== null) {
            $where = 'WHERE tenant_id = ?';
            $params[] = $tenantId;
        }

        return DB::select("
            SELECT
                product_id,
                product_name,
                category_name,
                tenant_name,
                total_qty_sold,
                total_sales,
                RANK() OVER (PARTITION BY tenant_name ORDER BY total_sales DESC) AS tenant_rank,
                SUM(total_sales) OVER (ORDER BY total_sales DESC ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) AS running_total_sales
            FROM v_top_products
            {$where}
            ORDER BY total_sales DESC
        ", $params);
    }

    /**
     * Period comparison report (F48).
     */
    public function comparePeriods(string $fromA, string $toA, string $fromB, string $toB, ?int $tenantId = null): array
    {
        $calc = function (string $from, string $to) use ($tenantId): float {
            $q = DB::table('orders')
                ->where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
            if ($tenantId !== null) {
                $q->where('tenant_id', $tenantId);
            }

            return (float) $q->sum('total_amount');
        };

        $totalA = $calc($fromA, $toA);
        $totalB = $calc($fromB, $toB);
        $diff = $totalB - $totalA;
        $pct = $totalA > 0 ? round(($diff / $totalA) * 100, 2) : ($totalB > 0 ? 100.0 : 0.0);

        return [
            'period_a' => ['from' => $fromA, 'to' => $toA, 'total' => $totalA],
            'period_b' => ['from' => $fromB, 'to' => $toB, 'total' => $totalB],
            'difference' => $diff,
            'percentage_change' => $pct,
        ];
    }
}
