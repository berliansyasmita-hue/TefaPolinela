<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === UserRole::SuperAdmin;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === UserRole::SuperAdmin;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Kategori')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_approved')
                    ->label('Disetujui / Aktif di Katalog')
                    ->default(true)
                    ->required(),
                Forms\Components\Select::make('requested_by_tenant_id')
                    ->relationship('requestedByTenant', 'name')
                    ->label('Diajukan Oleh Unit')
                    ->disabled(),
                Forms\Components\Textarea::make('request_notes')
                    ->label('Catatan Pengajuan / Kebutuhan')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('image_url')
                    ->label('Gambar Kategori')
                    ->image()
                    ->disk('public')
                    ->directory('categories')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Ikon / Foto')
                    ->circular(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Kategori')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('slug')
                    ->searchable()
                    ->color('gray')
                    ->size('xs'),
                Tables\Columns\IconColumn::make('is_approved')
                    ->label('Status Validasi')
                    ->boolean()
                    ->trueIcon('heroicon-s-check-circle')
                    ->falseIcon('heroicon-s-clock')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('requestedByTenant.name')
                    ->label('Diajukan Oleh')
                    ->badge()
                    ->color(fn (Category $record): string => $record->requested_by_tenant_id ? 'info' : 'gray')
                    ->placeholder('Pusat (Super Admin)')
                    ->sortable(),
                Tables\Columns\TextColumn::make('request_notes')
                    ->label('Catatan / Kebutuhan Varian')
                    ->limit(40)
                    ->tooltip(fn (Category $record): ?string => $record->request_notes)
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Jml Produk')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Diajukan')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_approved')
                    ->label('Status Persetujuan')
                    ->trueLabel('Disetujui / Aktif')
                    ->falseLabel('Menunggu Validasi (Pending)'),
                Tables\Filters\SelectFilter::make('requested_by_tenant_id')
                    ->relationship('requestedByTenant', 'name')
                    ->label('Filter Berdasarkan Unit Pengaju'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Validasi & Setujui')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->visible(fn (Category $record): bool => ! $record->is_approved)
                    ->requiresConfirmation()
                    ->modalHeading('Validasi dan Setujui Kategori Baru')
                    ->modalDescription(fn (Category $record): string => "Apakah Anda menyetujui kategori '{$record->name}' yang diajukan oleh unit {$record->requestedByTenant?->name}? Setelah divalidasi, kategori ini langsung muncul di pilihan kategori saat admin prodi menambahkan produk baru.")
                    ->action(function (Category $record): void {
                        $record->update(['is_approved' => true]);

                        Notification::make()
                            ->title('Kategori Berhasil Divalidasi!')
                            ->body("Kategori '{$record->name}' telah disetujui. Admin prodi kini dapat langsung memilih kategori ini saat menambahkan produk baru.")
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
