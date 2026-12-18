<?php

declare(strict_types=1);

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    /**
     * Anyone can make this request — no auth required.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for GET /api/products query parameters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'string', 'max:100', 'regex:/^[a-z0-9\-]+$/'],
            'tenant' => ['sometimes', 'string', 'max:100', 'regex:/^[a-z0-9\-]+$/'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata pencarian tidak boleh lebih dari 100 karakter.',
            'category.regex' => 'Slug kategori hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'tenant.regex' => 'Slug tenant hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'page.max' => 'Nomor halaman tidak boleh lebih dari 1000.',
        ];
    }
}
