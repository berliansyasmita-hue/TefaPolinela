<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('is_approved')->default(true)->after('image_url');
            $table->foreignId('requested_by_tenant_id')->nullable()->after('is_approved')->constrained('tenants')->nullOnDelete();
            $table->text('request_notes')->nullable()->after('requested_by_tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropForeign(['requested_by_tenant_id']);
            $table->dropColumn(['is_approved', 'requested_by_tenant_id', 'request_notes']);
        });
    }
};
