<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\KonfirmasiKategori;
use App\Filament\Pages\PengajuanKategori;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\TenantResource;
use App\Filament\Resources\UserResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_access_admin_panel(): void
    {
        $superAdmin = User::where('role', 'super_admin')->firstOrFail();

        $panel = Filament::getPanel('admin');
        $this->assertTrue($superAdmin->canAccessPanel($panel));

        $response = $this->actingAs($superAdmin)->get('/admin');
        $response->assertOk();
    }

    public function test_tenant_admin_can_access_admin_panel(): void
    {
        $tenantAdmin = User::where('role', 'tenant_admin')->firstOrFail();

        $panel = Filament::getPanel('admin');
        $this->assertTrue($tenantAdmin->canAccessPanel($panel));

        $response = $this->actingAs($tenantAdmin)->get('/admin');
        $response->assertOk();
    }

    public function test_super_admin_can_view_all_resources(): void
    {
        $superAdmin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->assertTrue(CategoryResource::canViewAny());
        $this->assertTrue(CategoryResource::shouldRegisterNavigation());

        $this->assertTrue(TenantResource::canViewAny());
        $this->assertTrue(TenantResource::shouldRegisterNavigation());

        $this->assertTrue(UserResource::canViewAny());
        $this->assertTrue(UserResource::shouldRegisterNavigation());

        $this->assertTrue(ProductResource::canViewAny());
        $this->assertTrue(ProductResource::shouldRegisterNavigation());
    }

    public function test_tenant_admin_menu_is_restricted_from_category_tenant_and_user(): void
    {
        $tenantAdmin = User::where('role', 'tenant_admin')->firstOrFail();
        $this->actingAs($tenantAdmin);

        // Category, Tenant, and User MUST NOT be visible or accessible to Tenant Admin
        $this->assertFalse(CategoryResource::canViewAny());
        $this->assertFalse(CategoryResource::shouldRegisterNavigation());

        $this->assertFalse(TenantResource::canViewAny());
        $this->assertFalse(TenantResource::shouldRegisterNavigation());

        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(UserResource::shouldRegisterNavigation());

        // But ProductResource MUST be accessible to Tenant Admin
        $this->assertTrue(ProductResource::canViewAny());
        $this->assertTrue(ProductResource::shouldRegisterNavigation());
    }

    public function test_create_product_mutates_form_data_with_tenant_id_for_tenant_admin(): void
    {
        $tenant = Tenant::where('slug', 'tefa-bakery-pastry')->firstOrFail();
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();
        $category = Category::firstOrFail();

        $this->actingAs($tenantAdmin);

        $createPage = new class extends CreateProduct
        {
            public function callMutate(array $data): array
            {
                return $this->mutateFormDataBeforeCreate($data);
            }
        };

        $formData = [
            'name' => 'Roti Unyil Polinela',
            'slug' => 'roti-unyil-polinela',
            'category_id' => $category->id,
            'price' => 5000,
            'stock' => 50,
            'is_available' => true,
        ];

        $mutated = $createPage->callMutate($formData);

        $this->assertArrayHasKey('tenant_id', $mutated);
        $this->assertSame($tenant->id, $mutated['tenant_id']);
    }

    public function test_tenant_whatsapp_number_regex_rule(): void
    {
        $regex = '/^62[0-9]+$/';

        $this->assertSame(1, preg_match($regex, '6281234567890'));
        $this->assertSame(0, preg_match($regex, '081234567890'));
        $this->assertSame(0, preg_match($regex, '+6281234567890'));
        $this->assertSame(0, preg_match($regex, '62812-3456-7890'));
        $this->assertSame(0, preg_match($regex, 'whatsapp62812'));
    }

    public function test_cannot_create_second_super_admin(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Hanya boleh ada 1 akun Super Admin di sistem.');

        User::create([
            'name' => 'Imposter Super Admin',
            'email' => 'hacker@polinela.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::SuperAdmin,
        ]);
    }

    public function test_cannot_delete_super_admin(): void
    {
        $superAdmin = User::where('role', UserRole::SuperAdmin)->firstOrFail();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Akun Super Admin utama tidak dapat dihapus demi keamanan sistem.');

        $superAdmin->delete();
    }

    public function test_can_create_additional_tenant_admin(): void
    {
        $tenant = Tenant::firstOrFail();

        $newAdmin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Baru',
            'email' => 'admin.baru@polinela.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::TenantAdmin,
        ]);

        $this->assertNotNull($newAdmin->id);
        $this->assertSame(UserRole::TenantAdmin, $newAdmin->role);
    }

    public function test_only_tenant_admin_can_create_and_edit_products(): void
    {
        $superAdmin = User::where('role', UserRole::SuperAdmin)->firstOrFail();
        $tenantAdmin = User::where('role', UserRole::TenantAdmin)->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($superAdmin);
        $this->assertFalse(ProductResource::canCreate());
        $this->assertFalse(ProductResource::canEdit($product));

        $this->actingAs($tenantAdmin);
        $this->assertTrue(ProductResource::canCreate());
        $this->assertTrue(ProductResource::canEdit($product));
    }

    public function test_product_confirmation_page_is_accessible_to_tenant_admin(): void
    {
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();
        $product = Product::where('tenant_id', $tenantAdmin->tenant_id)->firstOrFail();

        $response = $this->actingAs($tenantAdmin)->get(
            ProductResource::getUrl('confirmation', ['record' => $product])
        );

        $response->assertOk();
        $response->assertSee($product->name);
    }

    public function test_tenant_admin_can_access_category_proposal_page(): void
    {
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();

        $this->actingAs($tenantAdmin);
        $this->assertTrue(PengajuanKategori::canAccess());
        $this->assertTrue(PengajuanKategori::shouldRegisterNavigation());

        $response = $this->get(PengajuanKategori::getUrl());
        $response->assertOk();
        $response->assertSee('Pengajuan Kategori Baru');
    }

    public function test_category_proposal_is_created_with_pending_approval(): void
    {
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();

        $category = Category::create([
            'name' => 'Minuman Herbal Olahan',
            'slug' => 'minuman-herbal-olahan',
            'is_approved' => false,
            'requested_by_tenant_id' => $tenantAdmin->tenant_id,
            'request_notes' => 'Dibutuhkan untuk produk jamu inovatif.',
        ]);

        $this->assertFalse($category->is_approved);
        $this->assertSame($tenantAdmin->tenant_id, $category->requested_by_tenant_id);

        // Ensure category does not appear in approved scope
        $this->assertFalse(Category::approved()->where('id', $category->id)->exists());
    }

    public function test_tenant_admin_can_access_category_confirmation_page(): void
    {
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();

        $category = Category::create([
            'name' => 'Kopi Robusta Robusta',
            'slug' => 'kopi-robusta-robusta',
            'is_approved' => false,
            'requested_by_tenant_id' => $tenantAdmin->tenant_id,
            'request_notes' => 'Kopi hasil kebun Polinela',
        ]);

        $response = $this->actingAs($tenantAdmin)->get(
            KonfirmasiKategori::getUrl(['record' => $category->id])
        );

        $response->assertOk();
        $response->assertSee('Kopi Robusta Robusta');
        $response->assertSee('Hubungi Super Admin via WhatsApp');
    }

    public function test_tenant_admin_can_delete_their_own_product(): void
    {
        $tenantAdmin = User::where('email', 'admin.bakery@polinela.ac.id')->firstOrFail();
        $product = Product::where('tenant_id', $tenantAdmin->tenant_id)->firstOrFail();

        $this->actingAs($tenantAdmin);
        $this->assertTrue(ProductResource::canDelete($product));
    }
}



