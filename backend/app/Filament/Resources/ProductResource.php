<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function canCreate(): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin || auth()->user()?->role === UserRole::SuperAdmin;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload()
                    ->required(fn (): bool => auth()->user()?->role === UserRole::SuperAdmin)
                    ->hidden(fn (): bool => auth()->user()?->role === UserRole::TenantAdmin)
                    ->default(fn () => auth()->user()?->tenant_id),
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name', modifyQueryUsing: fn ($query) => $query->where('is_approved', true))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText(fn (): ?\Illuminate\Support\HtmlString => auth()->user()?->role === UserRole::TenantAdmin
                        ? new \Illuminate\Support\HtmlString('Kategori belum ada? Buka menu <a href="/admin/pengajuan-kategori" class="font-bold underline text-emerald-600">Ajukan Kategori</a> untuk konsultasi dengan Super Admin.')
                        : null
                    )
                    ->suffixAction(
                        Forms\Components\Actions\Action::make('request_category')
                            ->label('Ajukan Kategori Baru')
                            ->icon('heroicon-m-plus-circle')
                            ->color('success')
                            ->tooltip('Ajukan Kategori Baru ke Super Admin via WhatsApp')
                            ->form([
                                Forms\Components\TextInput::make('category_name')
                                    ->label('Nama Kategori yang Diajukan')
                                    ->required()
                                    ->placeholder('Contoh: Minuman Herbal, Olahan Kopi, dll.'),
                                Forms\Components\Textarea::make('description')
                                    ->label('Alasan / Rencana Produk')
                                    ->rows(3)
                                    ->placeholder('Kategori ini dibutuhkan untuk produk...'),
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

                                \Filament\Notifications\Notification::make()
                                    ->title('Pengajuan Kategori Siap!')
                                    .body("Kategori '{$catName}' telah disiapkan. Klik tautan untuk mengirim ke WhatsApp Super Admin.")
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
                            })
                    ),
                Forms\Components\TextInput::make('name')
                    ->label('Nama Produk')
                    ->placeholder('Contoh: Croissant Butter Artisan, Melon Golden Inthanon')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->label('Slug URL')
                    ->placeholder('croissant-butter-artisan')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->label('Deskripsi Lengkap Produk')
                    ->placeholder('Jelaskan keunggulan, spesifikasi, dan proses produksi TEFA...')
                    ->rows(4)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('price')
                    ->label('Harga Satuan')
                    ->required()
                    ->numeric()
                    ->prefix('Rp')
                    ->placeholder('15000'),
                Forms\Components\TextInput::make('stock')
                    ->label('Jumlah Stok')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->placeholder('25'),
                Forms\Components\Toggle::make('is_available')
                    ->label('Status Tersedia / Siap Jual di Katalog')
                    ->helperText('Jika nonaktif, produk ditandai Stok Habis dan tombol pesanan dinonaktifkan.')
                    ->required()
                    ->default(true),
                Forms\Components\FileUpload::make('image_url')
                    ->label('Foto Produk Unggulan')
                    ->image()
                    ->disk('public')
                    ->directory('products'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Foto Produk')
                    ->circular(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Unit Prodi (Tenant)')
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-m-building-storefront')
                    ->visible(fn (): bool => auth()->user()?->role === UserRole::SuperAdmin)
                    ->sortable()
                    ->tooltip('Klik untuk menampilkan seluruh produk dari unit prodi ini')
                    ->url(fn (Product $record): string => \App\Filament\Resources\ProductResource::getUrl('index', ['activeTab' => 'tenant_' . $record->tenant_id])),
                Tables\Columns\TextColumn::make('price')
                    ->label('Harga Satuan')
                    ->formatStateUsing(fn ($state): string => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->color(fn (Product $record): string => $record->stock <= 5 ? 'danger' : 'success')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_available')
                    ->label('Tersedia')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->groups([
                Tables\Grouping\Group::make('tenant.name')
                    ->label('Pengelompokan Unit Prodi')
                    ->collapsible(),
                Tables\Grouping\Group::make('category.name')
                    ->label('Pengelompokan Kategori'),
            ])
            ->defaultGroup(fn () => auth()->user()?->role === UserRole::SuperAdmin ? 'tenant.name' : null)
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Filter Kategori')
                    ->relationship('category', 'name', fn ($query) => $query->where('is_approved', true)),
                Tables\Filters\SelectFilter::make('tenant')
                    ->label('Filter Unit Prodi')
                    ->relationship('tenant', 'name')
                    ->visible(fn (): bool => auth()->user()?->role === UserRole::SuperAdmin),
                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('Status Ketersediaan')
                    ->trueLabel('Tersedia')
                    ->falseLabel('Tidak Tersedia / Habis'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'confirmation' => Pages\ProductConfirmation::route('/{record}/konfirmasi-whatsapp'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
