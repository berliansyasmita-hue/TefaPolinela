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
        Schema::table('tenants', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained('categories')
                ->nullOnDelete();
            $table->softDeletes();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('role')->default('tenant_admin')->change();
            $table->boolean('is_active')->default(true)->after('role');
            $table->unsignedInteger('failed_login_attempts')->default(0)->after('is_active');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->boolean('two_factor_enabled')->default(false)->after('locked_until');
            $table->timestamp('privacy_accepted_at')->nullable()->after('two_factor_enabled');
            $table->timestamp('anonymized_at')->nullable()->after('privacy_accepted_at');
        });

        Schema::create('master_data_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->unsignedInteger('version');
            $table->json('data');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_data_versions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'username',
                'is_active',
                'failed_login_attempts',
                'locked_until',
                'two_factor_enabled',
                'privacy_accepted_at',
                'anonymized_at',
            ]);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropSoftDeletes();
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
