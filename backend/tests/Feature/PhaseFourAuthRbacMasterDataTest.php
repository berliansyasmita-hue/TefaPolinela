<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourAuthRbacMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_register_verify_email_and_login_with_lockout_and_sessions(): void
    {
        $reg = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'username' => 'budisantoso',
            'email' => 'budi@polinela.ac.id',
            'password' => 'Rahasia123',
            'accept_privacy' => true,
        ]);
        $reg->assertStatus(201);
        $token = $reg->json('verification_token');

        $this->postJson('/api/auth/verify-email', [
            'email' => 'budi@polinela.ac.id',
            'token' => $token,
        ])->assertOk();

        // Wrong password 5 times triggers temporary lockout
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'identifier' => 'budisantoso',
                'password' => 'Salah123',
            ])->assertStatus(422);
        }

        $locked = $this->postJson('/api/auth/login', [
            'identifier' => 'budisantoso',
            'password' => 'Rahasia123',
        ]);
        $locked->assertStatus(422);

        // Unlock & login with username
        User::where('email', 'budi@polinela.ac.id')->update([
            'locked_until' => null,
            'failed_login_attempts' => 0,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'budisantoso',
            'password' => 'Rahasia123',
        ]);
        $login->assertOk()->assertJsonPath('requires_2fa', false);

        $bearer = $login->json('token');
        $this->withToken($bearer)->getJson('/api/auth/login-history')->assertOk()->assertJsonCount(7, 'logs');
        $this->withToken($bearer)->postJson('/api/auth/logout-all')->assertOk();
    }

    public function test_2fa_magic_link_google_oauth_and_password_reset(): void
    {
        $user = User::create([
            'name' => 'Siti Aminah',
            'username' => 'sitiaminah',
            'email' => 'siti@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::Customer,
            'is_active' => true,
            'two_factor_enabled' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'siti@polinela.ac.id',
            'password' => 'Kuat12345',
        ])->assertOk()->assertJsonPath('requires_2fa', true);

        $this->postJson('/api/auth/verify-2fa', [
            'user_id' => $user->id,
            'code' => $login->json('otp_preview'),
        ])->assertOk()->assertJsonStructure(['token']);

        $magic = $this->postJson('/api/auth/magic-link', ['email' => 'siti@polinela.ac.id'])->assertOk();
        $this->postJson('/api/auth/magic-link/verify', [
            'email' => 'siti@polinela.ac.id',
            'token' => $magic->json('magic_token'),
        ])->assertOk()->assertJsonStructure(['token']);

        $this->postJson('/api/auth/oauth/google', [
            'provider_user_id' => 'google-uid-999',
            'email' => 'googleuser@polinela.ac.id',
            'name' => 'Google User',
        ])->assertOk()->assertJsonStructure(['token']);

        $forgot = $this->postJson('/api/auth/forgot-password', ['email' => 'siti@polinela.ac.id'])->assertOk();
        $this->postJson('/api/auth/reset-password', [
            'email' => 'siti@polinela.ac.id',
            'token' => $forgot->json('reset_token'),
            'password' => 'BaruKuat99',
        ])->assertOk();
    }

    public function test_rbac_hierarchical_inheritance_and_two_person_approval(): void
    {
        $requester = User::create([
            'name' => 'Super Admin',
            'email' => 'super@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::SuperAdmin,
        ]);

        $approver = User::create([
            'name' => 'Approver Admin',
            'email' => 'approver@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::TenantAdmin,
        ]);
        $superRole = Role::where('slug', 'super_admin')->firstOrFail();
        $approver->roles()->syncWithoutDetaching([$superRole->id]);

        $target = User::create([
            'name' => 'Target User',
            'email' => 'target@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::Customer,
        ]);

        $tenantAdminRole = Role::where('slug', 'tenant_admin')->firstOrFail();
        // Hierarchical inheritance: tenant_admin inherits customer's products.view
        $this->assertTrue($tenantAdminRole->inheritedPermissionSlugs()->contains('products.view'));

        $req = $this->actingAs($requester, 'sanctum')->postJson('/api/rbac/role-changes', [
            'target_user_id' => $target->id,
            'role_id' => $tenantAdminRole->id,
            'action' => 'assign',
            'reason' => 'Promosi pengelola unit TEFA',
        ])->assertStatus(201);

        $requestId = $req->json('request.id');

        // Self-approval must fail (separation of duties)
        $this->actingAs($requester, 'sanctum')
            ->postJson("/api/rbac/role-changes/{$requestId}/approve")
            ->assertStatus(422);

        // Second person approval succeeds
        $this->actingAs($approver, 'sanctum')
            ->postJson("/api/rbac/role-changes/{$requestId}/approve")
            ->assertOk();

        $this->assertTrue($target->fresh()->hasPermission('products.view'));
        $this->assertTrue($target->fresh()->hasPermission('products.manage'));
    }

    public function test_master_data_import_export_soft_delete_versioning_and_recursive_tree(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::SuperAdmin,
        ]);
        $tenant = Tenant::create([
            'name' => 'TEFA Bakery',
            'slug' => 'tefa-bakery',
            'whatsapp_number' => '6281234567890',
        ]);
        $parentCat = Category::create([
            'name' => 'Pangan',
            'slug' => 'pangan',
            'is_approved' => true,
        ]);
        Category::create([
            'parent_id' => $parentCat->id,
            'name' => 'Roti',
            'slug' => 'roti',
            'is_approved' => true,
        ]);

        $this->getJson('/api/categories-tree')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $csv = "name,tenant_slug,category_slug,price,stock,description\nCroissant Butter,tefa-bakery,roti,15000,20,Enak\nInvalid Row,tefa-bakery,roti,-5,10,Salah";
        $import = $this->actingAs($admin, 'sanctum')->postJson('/api/master-data/products/import', ['csv' => $csv]);
        $import->assertOk()
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('failed', 1);

        $product = Product::withoutGlobalScopes()->firstOrFail();
        $product->update(['price' => 18000]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/master-data/products/{$product->id}/versions")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/master-data/products/{$product->id}/rollback/1")
            ->assertOk();

        $product->delete();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/master-data/products/{$product->id}/restore")
            ->assertOk();

        $this->get('/api/master-data/products/export?format=csv')->assertOk();
    }
}
