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

class CategoryApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_category_proposed_by_tenant_admin_is_pending_until_super_admin_approves_and_then_available_for_new_products(): void
    {
        $tenantBakery = Tenant::where('slug', 'tefa-bakery-pastry')->firstOrFail();
        $adminBakery = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();
        $superAdmin = User::where('role', 'super_admin')->firstOrFail();

        // 1. Admin Prodi proposes a new category
        $newCategory = Category::create([
            'name' => 'Madu & Olahan Lebah TEFA',
            'slug' => 'madu-olahan-lebah',
            'is_approved' => false,
            'requested_by_tenant_id' => $tenantBakery->id,
            'request_notes' => 'Dibutuhkan untuk produk madu trigona dan propolis.',
        ]);

        $this->assertFalse($newCategory->is_approved);
        $this->assertSame($tenantBakery->id, $newCategory->requested_by_tenant_id);

        // 2. Verified: Pending category is NOT in the active category dropdown query
        $activeCategoriesBeforeApproval = Category::where('is_approved', true)->pluck('id')->toArray();
        $this->assertNotContains($newCategory->id, $activeCategoriesBeforeApproval);

        // 3. Super Admin validates / approves the category
        $this->actingAs($superAdmin);
        $newCategory->update(['is_approved' => true]);
        $this->assertTrue($newCategory->fresh()->is_approved);

        // 4. Verified: Now category IS available in active categories
        $activeCategoriesAfterApproval = Category::where('is_approved', true)->pluck('id')->toArray();
        $this->assertContains($newCategory->id, $activeCategoriesAfterApproval);

        // 5. Admin Prodi can now create a product using this newly approved category
        $this->actingAs($adminBakery);
        $newProduct = Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $newCategory->id,
            'name' => 'Madu Trigona Klanceng Murni 250ml',
            'slug' => 'madu-trigona-klanceng-250ml',
            'description' => 'Madu murni kaya propolis hasil ternak lebah trigona TEFA Polinela.',
            'price' => 75000,
            'stock' => 15,
            'is_available' => true,
        ]);

        $this->assertNotNull($newProduct);
        $this->assertSame($newCategory->id, $newProduct->category_id);
        $this->assertSame('Madu & Olahan Lebah TEFA', $newProduct->category->name);
    }
}
