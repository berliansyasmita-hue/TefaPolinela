<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const TIERED_APPROVAL_THRESHOLD = 1_000_000;

    private const ALLOWED_TRANSITIONS = [
        'draft' => ['submitted', 'cancelled'],
        'submitted' => ['approved', 'paid', 'cancelled'],
        'approved' => ['paid', 'completed', 'cancelled'],
        'paid' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Create a head-detail order atomically with idempotency, stock hold, and discount (F34-F36, F40, F41, F102).
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function createOrder(
        int $tenantId,
        array $items,
        string $customerName,
        string $customerPhone,
        string $idempotencyKey,
        ?int $userId = null,
        ?string $notes = null,
        ?string $discountCode = null,
    ): Order {
        $existing = Order::where('idempotency_key', $idempotencyKey)->with('items')->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use (
            $tenantId,
            $items,
            $customerName,
            $customerPhone,
            $idempotencyKey,
            $userId,
            $notes,
            $discountCode
        ): Order {
            $activePeriod = AccountingPeriod::where('start_date', '<=', now()->toDateString())
                ->where('end_date', '>=', now()->toDateString())
                ->first();

            if ($activePeriod && $activePeriod->is_closed) {
                throw ValidationException::withMessages([
                    'period' => ['Periode akuntansi saat ini sudah ditutup.'],
                ]);
            }

            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($items as $itemInput) {
                $product = Product::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($itemInput['product_id']);

                $qty = (int) $itemInput['quantity'];
                if ($qty <= 0 || $product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok produk {$product->name} tidak mencukupi (tersedia: {$product->stock})."],
                    ]);
                }

                $lineSubtotal = round((float) $product->price * $qty, 2);
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => (float) $product->price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $discountAmount = 0.0;
            if ($discountCode) {
                $discount = Discount::where('code', $discountCode)->first();
                if ($discount) {
                    $discountAmount = $discount->calculateForSubtotal($subtotal);
                    if ($discountAmount > 0) {
                        $discount->increment('used_count');
                    }
                }
            }

            $total = max(0.0, round($subtotal - $discountAmount, 2));
            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.str_pad((string) (Order::count() + 1), 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'notes' => $notes,
                'status' => 'submitted',
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $total,
                'discount_code' => $discountAmount > 0 ? $discountCode : null,
                'idempotency_key' => $idempotencyKey,
                'due_at' => now()->addDays(2),
                'period_id' => $activePeriod?->id,
            ]);

            foreach ($preparedItems as $prepared) {
                /** @var Product $product */
                $product = $prepared['product'];
                $qty = $prepared['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $prepared['unit_price'],
                    'subtotal' => $prepared['subtotal'],
                ]);

                $product->decrement('stock', $qty);
                $freshBalance = (int) $product->fresh()->stock;

                StockMutation::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'type' => 'out',
                    'qty_change' => -$qty,
                    'balance_after' => $freshBalance,
                    'notes' => "Pesanan {$orderNumber}",
                    'created_by' => $userId,
                    'created_at' => now(),
                ]);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'submitted',
                'changed_by' => $userId,
                'reason' => 'Pesanan dibuat dari checkout',
                'created_at' => now(),
            ]);

            $this->auditService->log($userId, 'orders', $order->id, 'create', null, $order->toArray());

            return $order->load('items');
        });
    }

    /**
     * Transition order status with state-machine rules, tiered approval, period lock, and stock reversal (F37, F38, F39, F44).
     */
    public function transitionStatus(Order $order, string $toStatus, ?User $actor = null, ?string $reason = null): Order
    {
        if ($order->period_id) {
            $period = AccountingPeriod::find($order->period_id);
            if ($period && $period->is_closed) {
                throw ValidationException::withMessages([
                    'period' => ['Dokumen pada periode tertutup tidak dapat diubah.'],
                ]);
            }
        }

        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];
        if (! in_array($toStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Perpindahan status dari {$order->status} ke {$toStatus} tidak diizinkan."],
            ]);
        }

        if ($toStatus === 'approved' && (float) $order->total_amount >= self::TIERED_APPROVAL_THRESHOLD) {
            if (! $actor || ! $actor->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'approval' => ['Pesanan >= Rp 1.000.000 memerlukan persetujuan Super Admin (persetujuan bertingkat).'],
                ]);
            }
        }

        return DB::transaction(function () use ($order, $toStatus, $actor, $reason): Order {
            $oldStatus = $order->status;

            if ($toStatus === 'cancelled') {
                foreach ($order->items as $item) {
                    $product = Product::withoutGlobalScopes()->lockForUpdate()->findOrFail($item->product_id);
                    $product->increment('stock', $item->quantity);

                    StockMutation::create([
                        'product_id' => $product->id,
                        'order_id' => $order->id,
                        'type' => 'cancel_return',
                        'qty_change' => $item->quantity,
                        'balance_after' => (int) $product->fresh()->stock,
                        'notes' => "Pembatalan pesanan {$order->order_number}",
                        'created_by' => $actor?->id,
                        'created_at' => now(),
                    ]);
                }
            }

            $updates = ['status' => $toStatus];
            if ($toStatus === 'approved') {
                $updates['approved_by'] = $actor?->id;
                $updates['approved_at'] = now();
            }

            $order->update($updates);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => $oldStatus,
                'to_status' => $toStatus,
                'changed_by' => $actor?->id,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $this->auditService->log(
                $actor?->id,
                'orders',
                $order->id,
                'status',
                ['status' => $oldStatus],
                ['status' => $toStatus]
            );

            return $order->fresh(['items', 'statusLogs']);
        });
    }
}
