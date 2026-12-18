<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['tenant', 'items'])->latest('id');

        if ($user->isTenantAdmin() && $user->tenant_id) {
            $query->where('tenant_id', $user->tenant_id);
        } elseif (! $user->isSuperAdmin()) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'discount_code' => ['nullable', 'string'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = $this->orderService->createOrder(
            tenantId: (int) $validated['tenant_id'],
            items: $validated['items'],
            customerName: $validated['customer_name'],
            customerPhone: $validated['customer_phone'],
            idempotencyKey: $validated['idempotency_key'],
            userId: $request->user()?->id,
            notes: $validated['notes'] ?? null,
            discountCode: $validated['discount_code'] ?? null,
        );

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::with(['tenant', 'items', 'statusLogs', 'stockMutations'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return response()->json(['data' => $order]);
    }

    public function transition(Request $request, string $orderNumber): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:submitted,approved,paid,completed,cancelled'],
            'reason' => ['nullable', 'string'],
        ]);

        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();
        $updated = $this->orderService->transitionStatus($order, $validated['status'], $request->user(), $validated['reason'] ?? null);

        return response()->json([
            'message' => 'Status pesanan diperbarui.',
            'data' => $updated,
        ]);
    }

    public function paymentWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'exists:orders,order_number'],
            'payment_status' => ['required', 'in:paid,failed,expired'],
        ]);

        $order = Order::with('items')->where('order_number', $validated['order_number'])->firstOrFail();
        $target = $validated['payment_status'] === 'paid' ? 'paid' : 'cancelled';
        $updated = $this->orderService->transitionStatus($order, $target, null, "Webhook pembayaran: {$validated['payment_status']}");

        return response()->json(['message' => 'Webhook diproses.', 'data' => $updated]);
    }
}
