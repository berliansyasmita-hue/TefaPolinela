<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\SlugLookupRequest;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TenantController extends Controller
{
    /**
     * Return a list of all tenants.
     */
    public function index(): AnonymousResourceCollection
    {
        $tenants = Tenant::orderBy('name')->get();

        return TenantResource::collection($tenants);
    }

    /**
     * Return a single tenant by slug.
     */
    public function show(SlugLookupRequest $request, string $slug): TenantResource|JsonResponse
    {
        $tenant = Tenant::where('slug', $slug)->first();

        if (! $tenant) {
            return response()->json(['message' => 'Tenant tidak ditemukan.'], 404);
        }

        return new TenantResource($tenant);
    }
}
