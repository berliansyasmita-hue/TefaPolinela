<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Models\Tenant;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public function getTabs(): array
    {
        if (auth()->user()?->role !== UserRole::SuperAdmin) {
            return [];
        }

        $tabs = [
            'all' => Tab::make('Semua Unit Prodi')
                ->badge(Product::count())
                ->badgeColor('gray'),
        ];

        $tenants = Tenant::withCount('products')->orderBy('name')->get();

        foreach ($tenants as $tenant) {
            $tabs['tenant_' . $tenant->id] = Tab::make($tenant->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('tenant_id', $tenant->id))
                ->badge($tenant->products_count)
                ->badgeColor($tenant->products_count > 0 ? 'success' : 'gray');
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn (): bool => auth()->user()?->role === UserRole::TenantAdmin),

            Actions\Action::make('request_category')
                ->label('Ajukan Kategori Baru')
                ->icon('heroicon-o-tag')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->role === UserRole::TenantAdmin)
                ->modalHeading('Pengajuan Kategori Baru ke Super Admin')
                ->modalDescription('Ajukan master kategori baru yang Anda butuhkan untuk produk unit Anda. Konfirmasi akan diteruskan melalui WhatsApp ke Super Admin.')
                ->modalSubmitActionLabel('Kirim Pengajuan')
                ->form([
                    Forms\Components\TextInput::make('category_name')
                        ->label('Nama Kategori yang Diajukan')
                        ->required()
                        ->placeholder('Contoh: Minuman Herbal, Olahan Kopi, Kerajinan Tani'),
                    Forms\Components\Textarea::make('description')
                        ->label('Alasan / Rencana Produk')
                        ->rows(3)
                        ->placeholder('Kategori ini akan digunakan untuk produk baru unit kami...'),
                ])
                ->action(function (array $data): void {
                    $superAdminWa = (string) config('admin.super_admin_whatsapp', '6281234567899');
                    $user = auth()->user();
                    $adminName = $user?->name ?? 'Admin Prodi';
                    $tenantName = $user?->tenant?->name ?? 'Unit Prodi';
                    $catName = $data['category_name'];
                    $desc = $data['description'] ?? '-';

                    $msg = "Halo Super Admin TEFA Polinela,\n\n"
                        . "Saya *{$adminName}* dari unit *{$tenantName}* ingin mengajukan penambahan master kategori baru di sistem:\n\n"
                        . "🏷️ *Nama Kategori:* {$catName}\n"
                        . "📝 *Deskripsi / Kebutuhan:* {$desc}\n\n"
                        . "Mohon untuk ditinjau dan ditambahkan pada master kategori agar dapat kami pilih saat input produk. Terima kasih! 🙏";

                    $waUrl = 'https://wa.me/' . $superAdminWa . '?text=' . rawurlencode($msg);

                    Notification::make()
                        ->title('Pengajuan Kategori Siap Dikirim!')
                        ->body("Kategori '{$catName}' telah disiapkan. Klik tautan untuk konfirmasi ke WhatsApp Super Admin.")
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('send_wa')
                                ->label('Kirim via WhatsApp')
                                ->button()
                                ->color('success')
                                ->url($waUrl, shouldOpenInNewTab: true),
                        ])
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }
}
