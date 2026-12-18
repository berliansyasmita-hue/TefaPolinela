<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_database_has_seeded_super_admin(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();

        $this->assertNotNull($superAdmin);
        $this->assertNull($superAdmin->tenant_id);
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isTenantAdmin());
        $this->assertSame('superadmin@polinela.ac.id', $superAdmin->email);
    }

    public function test_database_has_seeded_tenants_and_tenant_admins(): void
    {
        $tenants = Tenant::all();
        $this->assertCount(2, $tenants);

        $tenantAdmins = User::where('role', 'tenant_admin')->get();
        $this->assertCount(2, $tenantAdmins);

        foreach ($tenantAdmins as $admin) {
            $this->assertNotNull($admin->tenant_id);
            $this->assertTrue($admin->isTenantAdmin());
            $this->assertFalse($admin->isSuperAdmin());
            $this->assertInstanceOf(Tenant::class, $admin->tenant);
        }
    }

    public function test_database_has_seeded_categories_and_ten_products(): void
    {
        $this->assertGreaterThanOrEqual(4, Category::count());
        $this->assertSame(10, Product::count());
    }

    public function test_tenant_scope_filters_products_for_tenant_admin(): void
    {
        $tenantBakery = Tenant::where('slug', 'tefa-bakery-pastry')->firstOrFail();
        $adminBakery = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();

        // 1. Unauthenticated sees all 10 products
        $this->assertSame(10, Product::count());

        // 2. Super Admin sees all 10 products
        $superAdmin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);
        $this->assertSame(10, Product::count());

        // 3. Tenant Admin Bakery only sees their 5 products
        $this->actingAs($adminBakery);
        $this->assertSame(5, Product::count());
        foreach (Product::all() as $product) {
            $this->assertSame($tenantBakery->id, $product->tenant_id);
        }

        // 4. Tenant Admin Farm only sees their 5 products
        $tenantFarm = Tenant::where('slug', 'tefa-smart-hydroponics')->firstOrFail();
        $adminFarm = User::where('email', 'admin.farm@polinela.ac.id')->firstOrFail();
        $this->actingAs($adminFarm);
        $this->assertSame(5, Product::count());
        foreach (Product::all() as $product) {
            $this->assertSame($tenantFarm->id, $product->tenant_id);
        }
    }

    public function test_model_relationships(): void
    {
        $bakery = Tenant::where('slug', 'tefa-bakery-pastry')->firstOrFail();
        $this->assertCount(5, $bakery->products);
        $this->assertCount(1, $bakery->users);

        $product = $bakery->products->first();
        $this->assertInstanceOf(Tenant::class, $product->tenant);
        $this->assertInstanceOf(Category::class, $product->category);
    }
}
