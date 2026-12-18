<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Category;
use Filament\Pages\Page;

class KonfirmasiKategori extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $title = 'Konfirmasi & Konsultasi Kategori Baru';

    protected static string $view = 'filament.pages.konfirmasi-kategori';

    protected static string $routePath = '/pengajuan-kategori/{record}/konfirmasi';

    public Category $category;
    public string $superAdminWa;
    public string $waMessage;
    public string $waUrl;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount($record = null): void
    {
        $recordId = $record ?? request()->route('record') ?? request()->query('record');
        $this->category = Category::with('requestedByTenant')->findOrFail($recordId);

        $this->superAdminWa = (string) config('admin.super_admin_whatsapp', '6281234567899');
        $user = auth()->user();
        $adminName = $user?->name ?? 'Admin Prodi';
        $tenantName = $this->category->requestedByTenant?->name ?? ($user?->tenant?->name ?? 'Unit Prodi');
        $categoryName = $this->category->name;
        $notes = $this->category->request_notes ?? '-';
        $currentTime = now()->translatedFormat('d F Y, H:i') . ' WIB';

        $this->waMessage = "Halo Super Admin TEFA Polinela,\n\n"
            . "Saya *{$adminName}* dari unit *{$tenantName}* telah mengajukan kategori produk baru:\n\n"
            . "🏷️ *Kategori yang Diajukan:* {$categoryName}\n"
            . "📝 *Catatan & Konsultasi Produk:* {$notes}\n"
            . "🕒 *Waktu Pengajuan:* {$currentTime}\n\n"
            . "Mohon konfirmasi dan konsultasi lanjutan agar kategori ini dapat disetujui dan aktif di sistem. Terima kasih! 🙏";

        $this->waUrl = 'https://wa.me/' . $this->superAdminWa . '?text=' . rawurlencode($this->waMessage);
    }
}
