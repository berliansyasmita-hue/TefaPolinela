<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class ProductConfirmation extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProductResource::class;

    protected static string $view = 'filament.resources.product-resource.pages.product-confirmation';

    protected static ?string $title = 'Konfirmasi Produk Baru';

    public string $superAdminWa;
    public string $waMessage;
    public string $waUrl;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->loadMissing(['tenant', 'category']);

        $this->superAdminWa = (string) config('admin.super_admin_whatsapp', '6281234567899');
        $user = auth()->user();
        $adminName = $user?->name ?? 'Admin Prodi';
        $tenantName = $this->record->tenant?->name ?? 'Unit TEFA Polinela';
        $categoryName = $this->record->category?->name ?? '-';
        $priceFormatted = 'Rp ' . number_format((float) $this->record->price, 0, ',', '.');
        $stock = $this->record->stock;
        $productName = $this->record->name;
        $currentTime = now()->translatedFormat('d F Y, H:i') . ' WIB';

        $this->waMessage = "Halo Super Admin TEFA Polinela,\n\n"
            . "Saya *{$adminName}* dari unit *{$tenantName}* telah menambahkan produk baru ke katalog:\n\n"
            . "📦 *Nama Produk:* {$productName}\n"
            . "🏷️ *Kategori:* {$categoryName}\n"
            . "💰 *Harga:* {$priceFormatted}\n"
            . "📊 *Stok Awal:* {$stock} unit\n"
            . "🕒 *Waktu Input:* {$currentTime}\n\n"
            . "Mohon untuk memantau dan memverifikasi data produk ini pada dashboard admin. Terima kasih! 🙏";

        $this->waUrl = 'https://wa.me/' . $this->superAdminWa . '?text=' . rawurlencode($this->waMessage);
    }
}
