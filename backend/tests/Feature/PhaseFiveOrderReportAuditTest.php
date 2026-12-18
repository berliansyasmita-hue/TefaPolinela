<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveOrderReportAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_idempotent_order_creation_stock_mutation_cancellation_and_db_trigger_guard(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::SuperAdmin,
        ]);
        $tenant = Tenant::create([
            'name' => 'TEFA Farm',
            'slug' => 'tefa-farm',
            'whatsapp_number' => '6281234567891',
        ]);
        $category = Category::create([
            'name' => 'Sayuran',
            'slug' => 'sayuran',
            'is_approved' => true,
        ]);
        $product = Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Selada Hidroponik',
            'slug' => 'selada-hidroponik',
            'price' => 20000,
            'stock' => 10,
            'is_available' => true,
        ]);
        Discount::create([
            'code' => 'TEFA10',
            'name' => 'Diskon 10%',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ]);

        $payload = [
            'tenant_id' => $tenant->id,
            'customer_name' => 'Andi',
            'customer_phone' => '628111222333',
            'discount_code' => 'TEFA10',
            'idempotency_key' => 'idem-key-001',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ];

        $first = $this->postJson('/api/orders', $payload)->assertStatus(201);
        $orderNumber = $first->json('data.order_number');
        $this->assertEquals(54000, (float) $first->json('data.total_amount'));
        $this->assertEquals(7, $product->fresh()->stock);

        // Idempotency retry returns same order without deducting stock again
        $retry = $this->postJson('/api/orders', $payload)->assertStatus(201);
        $this->assertEquals($orderNumber, $retry->json('data.order_number'));
        $this->assertEquals(7, $product->fresh()->stock);

        // Cancellation reverses stock
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/orders/{$orderNumber}/transition", ['status' => 'cancelled', 'reason' => 'Dibatalkan pembeli'])
            ->assertOk();
        $this->assertEquals(10, $product->fresh()->stock);

        // DB trigger automatically recorded product stock changes into audit_logs
        $this->assertTrue(AuditLog::where('table_name', 'products')->where('record_id', $product->id)->exists());

        // Reports & Audit endpoints return data
        $this->actingAs($admin, 'sanctum')->getJson('/api/reports/summary')->assertOk()->assertJsonStructure(['sales_summary', 'product_ranking']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/audit/logs')->assertOk();
    }
}
