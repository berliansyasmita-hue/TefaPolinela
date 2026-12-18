<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // ─── Tenant Endpoints ─────────────────────────────────────────────────────

    public function test_get_all_tenants_returns_json(): void
    {
        $response = $this->getJson('/api/tenants');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'whatsapp_number'],
                ],
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_get_single_tenant_by_slug(): void
    {
        $response = $this->getJson('/api/tenants/tefa-bakery-pastry');

        $response->assertOk()
            ->assertJsonPath('data.slug', 'tefa-bakery-pastry')
            ->assertJsonPath('data.name', 'TEFA Bakery & Pastry');
    }

    public function test_get_tenant_with_unknown_slug_returns_404(): void
    {
        $this->getJson('/api/tenants/tenant-tidak-ada')->assertNotFound();
    }

    // ─── Category Endpoints ───────────────────────────────────────────────────

    public function test_get_all_categories_returns_json(): void
    {
        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug'],
                ],
            ]);

        $this->assertGreaterThanOrEqual(4, count($response->json('data')));
    }

    public function test_get_single_category_by_slug(): void
    {
        $response = $this->getJson('/api/categories/bakery-pastry');

        $response->assertOk()
            ->assertJsonPath('data.slug', 'bakery-pastry');
    }

    // ─── Product Endpoints ────────────────────────────────────────────────────

    public function test_get_all_products_returns_paginated_json(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'name', 'slug', 'price', 'price_formatted',
                        'stock', 'is_available',
                        'tenant' => ['id', 'name', 'slug'],
                        'category' => ['id', 'name', 'slug'],
                    ],
                ],
                'meta' => ['current_page', 'total', 'per_page'],
                'links',
            ]);

        $this->assertSame(10, $response->json('meta.total'));
    }

    public function test_get_products_search_filter(): void
    {
        $response = $this->getJson('/api/products?search=Croissant');

        $response->assertOk();
        $products = $response->json('data');
        $this->assertCount(1, $products);
        $this->assertStringContainsStringIgnoringCase('Croissant', $products[0]['name']);
    }

    public function test_get_products_by_category_filter(): void
    {
        $response = $this->getJson('/api/products?category=bakery-pastry');

        $response->assertOk();
        foreach ($response->json('data') as $product) {
            $this->assertSame('bakery-pastry', $product['category']['slug']);
        }
    }

    public function test_get_products_by_tenant_filter(): void
    {
        $response = $this->getJson('/api/products?tenant=tefa-bakery-pastry');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(5, $data);
        foreach ($data as $product) {
            $this->assertSame('tefa-bakery-pastry', $product['tenant']['slug']);
        }
    }

    public function test_get_products_by_farm_tenant_returns_correct_count(): void
    {
        $response = $this->getJson('/api/products?tenant=tefa-smart-hydroponics');

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
    }

    public function test_get_single_product_by_slug(): void
    {
        $product = Product::withoutGlobalScopes()->with(['tenant', 'category'])->first();

        $response = $this->getJson("/api/products/{$product->slug}");

        $response->assertOk()
            ->assertJsonPath('data.slug', $product->slug)
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_get_product_with_unknown_slug_returns_404(): void
    {
        $this->getJson('/api/products/produk-tidak-ada')->assertNotFound();
    }

    public function test_price_formatted_field_is_in_rupiah(): void
    {
        $response = $this->getJson('/api/products');

        $firstProduct = $response->json('data.0');
        $this->assertStringStartsWith('Rp ', $firstProduct['price_formatted']);
    }
}
