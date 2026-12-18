<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\SlugLookupRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Return a list of all categories.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::orderBy('name')->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Return a single category by slug.
     */
    public function show(SlugLookupRequest $request, string $slug): CategoryResource|JsonResponse
    {
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            return response()->json(['message' => 'Kategori tidak ditemukan.'], 404);
        }

        return new CategoryResource($category);
    }
}
