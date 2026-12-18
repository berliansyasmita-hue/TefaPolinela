<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseSixApiAiUxSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_keys_versioning_docs_ai_assistant_pii_encryption_and_security_headers(): void
    {
        $user = User::create([
            'name' => 'Pembeli Uji',
            'email' => 'pembeli@polinela.ac.id',
            'password' => 'Kuat12345',
            'role' => UserRole::Customer,
        ]);
        $tenant = Tenant::create([
            'name' => 'TEFA Kopi',
            'slug' => 'tefa-kopi',
            'whatsapp_number' => '6281234567892',
        ]);
        $category = Category::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
            'is_approved' => true,
        ]);
        Product::create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Kopi Robusta Lampung',
            'slug' => 'kopi-robusta-lampung',
            'description' => 'Kopi sangrai khas Lampung',
            'price' => 35000,
            'stock' => 25,
            'is_available' => true,
        ]);

        // Security headers + API docs + versioning
        $this->getJson('/api/docs')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson('/api/v2/products')->assertOk();

        // API Key creation (hashed in DB)
        $keyRes = $this->actingAs($user, 'sanctum')
            ->postJson('/api/api-keys', ['name' => 'Client App'])
            ->assertStatus(201);
        $plainKey = $keyRes->json('api_key');
        $this->assertDatabaseHas('api_keys', [
            'user_id' => $user->id,
            'key_hash' => hash('sha256', $plainKey),
        ]);

        // AI Assistant with PII masking & logging
        $aiRes = $this->actingAs($user, 'sanctum')
            ->postJson('/api/ai/ask', [
                'prompt' => 'Cari kopi untuk email saya budi@test.com dan NIK 1871012345678901',
            ])
            ->assertOk();

        $this->assertStringContainsString('[EMAIL_DISAMARKAN]', $aiRes->json('masked_prompt'));
        $this->assertStringContainsString('[NIK_DISAMARKAN]', $aiRes->json('masked_prompt'));
        $this->assertStringContainsString('Kopi Robusta Lampung', $aiRes->json('answer'));

        // Encrypted PII + masked display
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/ux/pii', ['nik' => '1871012345678901'])
            ->assertOk()
            ->assertJsonPath('masked_nik', '18************01');

        $rawEncrypted = DB::table('user_pii_profiles')->where('user_id', $user->id)->value('encrypted_nik');
        $this->assertNotEquals('1871012345678901', $rawEncrypted);

        // Personal data export + comment with @mention
        $this->actingAs($user, 'sanctum')->getJson('/api/ux/export-personal-data')->assertOk();
        $this->actingAs($user, 'sanctum')->postJson('/api/ux/comments', [
            'entity_type' => 'products',
            'entity_id' => 1,
            'body' => 'Mohon cek stok @admin',
            'mentioned_user_ids' => [$user->id],
        ])->assertStatus(201);
    }
}
