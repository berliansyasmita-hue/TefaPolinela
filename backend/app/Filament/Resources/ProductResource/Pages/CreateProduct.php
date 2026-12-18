<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Mutate form data before creating the product record.
     * Injects the logged-in user's tenant_id if they are a tenant_admin.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        if ($user && $user->role === UserRole::TenantAdmin && $user->tenant_id !== null) {
            $data['tenant_id'] = $user->tenant_id;
        }

        return $data;
    }

    /**
     * Redirect to product index page after product is created.
     */
    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('index');
    }
}
