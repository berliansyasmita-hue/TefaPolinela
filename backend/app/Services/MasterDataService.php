<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\MasterDataVersion;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Support\Str;

class MasterDataService
{
    /**
     * Bulk import products from CSV content with per-row validation (F33).
     *
     * @return array{imported: int, failed: int, errors: array<int, array{row: int, message: string}>}
     */
    public function importProductsCsv(string $csvContent, ?int $scopedTenantId = null): array
    {
        $lines = array_values(array_filter(preg_split("/\r\n|\n|\r/", trim($csvContent)) ?: []));
        if (count($lines) < 2) {
            return [
                'imported' => 0,
                'failed' => 1,
                'errors' => [['row' => 1, 'message' => 'Berkas CSV kosong atau tidak memiliki baris data.']],
            ];
        }

        $headers = array_map(static fn (string $h): string => trim(strtolower($h)), str_getcsv($lines[0]));
        $imported = 0;
        $errors = [];

        foreach (array_slice($lines, 1) as $index => $line) {
            $rowNumber = $index + 2;
            $values = str_getcsv($line);
            if (count($values) !== count($headers)) {
                $errors[] = ['row' => $rowNumber, 'message' => 'Jumlah kolom tidak sesuai header.'];

                continue;
            }

            $row = array_combine($headers, $values);
            $name = trim((string) ($row['name'] ?? ''));
            $price = (float) ($row['price'] ?? -1);
            $stock = (int) ($row['stock'] ?? -1);
            $tenantSlug = trim((string) ($row['tenant_slug'] ?? ''));
            $categorySlug = trim((string) ($row['category_slug'] ?? ''));

            if ($name === '' || $price < 0 || $stock < 0) {
                $errors[] = ['row' => $rowNumber, 'message' => 'Nama wajib diisi, harga & stok tidak boleh negatif.'];

                continue;
            }

            $tenant = $scopedTenantId
                ? Tenant::find($scopedTenantId)
                : Tenant::where('slug', $tenantSlug)->first();

            if (! $tenant) {
                $errors[] = ['row' => $rowNumber, 'message' => "Tenant '{$tenantSlug}' tidak ditemukan."];

                continue;
            }

            $category = Category::where('slug', $categorySlug)->first();
            if (! $category) {
                $errors[] = ['row' => $rowNumber, 'message' => "Kategori '{$categorySlug}' tidak ditemukan."];

                continue;
            }

            Product::create([
                'tenant_id' => $tenant->id,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
                'description' => trim((string) ($row['description'] ?? '')),
                'price' => $price,
                'stock' => $stock,
                'is_available' => $stock > 0,
            ]);
            $imported++;
        }

        return [
            'imported' => $imported,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Export products to CSV string (F96).
     */
    public function exportProductsCsv(): string
    {
        $products = Product::withoutGlobalScopes()->with(['tenant', 'category'])->orderBy('id')->get();
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['id', 'name', 'slug', 'tenant', 'category', 'price', 'stock', 'is_available']);

        foreach ($products as $product) {
            fputcsv($handle, [
                $product->id,
                $product->name,
                $product->slug,
                $product->tenant?->name,
                $product->category?->name,
                $product->price,
                $product->stock,
                $product->is_available ? '1' : '0',
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Restore a soft-deleted product (F31).
     */
    public function restoreProduct(int $productId): Product
    {
        $product = Product::withoutGlobalScopes()->withTrashed()->findOrFail($productId);
        $product->restore();

        return $product;
    }

    /**
     * Rollback a product to a previous recorded version (F32).
     */
    public function rollbackProductVersion(int $productId, int $versionNumber, ?int $userId = null): Product
    {
        $version = MasterDataVersion::where('entity_type', Product::class)
            ->where('entity_id', $productId)
            ->where('version', $versionNumber)
            ->firstOrFail();

        $product = Product::withoutGlobalScopes()->findOrFail($productId);
        $data = $version->data;
        $product->fill([
            'name' => $data['name'] ?? $product->name,
            'description' => $data['description'] ?? $product->description,
            'price' => $data['price'] ?? $product->price,
            'stock' => $data['stock'] ?? $product->stock,
            'is_available' => $data['is_available'] ?? $product->is_available,
        ]);
        $product->save();

        MasterDataVersion::record($product, $userId, "Rollback ke versi {$versionNumber}");

        return $product;
    }
}
