<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use App\Models\Category;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('+ Tambah Master Kategori'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Kategori')
                ->badge(Category::count()),
            'pending' => Tab::make('Menunggu Validasi')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_approved', false))
                ->badge(Category::where('is_approved', false)->count())
                ->badgeColor('warning'),
            'approved' => Tab::make('Telah Disetujui')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_approved', true))
                ->badge(Category::where('is_approved', true)->count())
                ->badgeColor('success'),
        ];
    }
}
