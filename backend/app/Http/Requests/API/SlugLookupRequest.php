<?php

declare(strict_types=1);

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class SlugLookupRequest extends FormRequest
{
    /**
     * Anyone can make this request — no auth required.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for slug route parameters.
     * Used by TenantController::show() and CategoryController::show().
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9\-]+$/'],
        ];
    }

    /**
     * Prepare the data for validation — pull the route slug into the request data.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->route('slug'),
        ]);
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'slug.max' => 'Slug tidak boleh lebih dari 100 karakter.',
        ];
    }
}
