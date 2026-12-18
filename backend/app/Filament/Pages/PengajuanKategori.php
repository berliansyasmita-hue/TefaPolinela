<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

class PengajuanKategori extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-folder-plus';

    protected static ?string $navigationLabel = 'Ajukan Kategori';

    protected static ?string $title = 'Pengajuan Kategori Baru';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.pengajuan-kategori';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === UserRole::TenantAdmin;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Nama Kategori yang Diajukan')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state)))
                    ->placeholder('Contoh: Minuman Herbal, Olahan Kopi, Kerajinan'),
                TextInput::make('slug')
                    ->label('Slug URL')
                    ->required()
                    ->unique('categories', 'slug')
                    ->maxLength(255),
                Textarea::make('request_notes')
                    ->label('Alasan & Konsultasi Kebutuhan Produk')
                    ->helperText('Jelaskan rencana produk apa saja yang akan dimasukkan ke kategori ini agar dapat dikonfirmasi oleh Super Admin.')
                    ->required()
                    ->rows(4)
                    ->placeholder('Kategori ini kami butuhkan untuk menampung olahan herbal dari laboratorium pangan...'),
                FileUpload::make('image_url')
                    ->label('Foto / Ikon Kategori (Opsional)')
                    ->image()
                    ->disk('public')
                    ->directory('categories'),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        $formData = $this->form->getState();
        $user = auth()->user();

        $category = Category::create([
            'name' => $formData['name'],
            'slug' => $formData['slug'],
            'image_url' => $formData['image_url'] ?? null,
            'is_approved' => false,
            'requested_by_tenant_id' => $user?->tenant_id,
            'request_notes' => $formData['request_notes'],
        ]);

        Notification::make()
            ->title('Pengajuan Kategori Berhasil Dikirim')
            ->body('Silakan lanjutkan konfirmasi dan konsultasi melalui WhatsApp ke Super Admin.')
            ->success()
            ->send();

        $this->redirect(KonfirmasiKategori::getUrl(['record' => $category->id]));
    }

    protected function getViewData(): array
    {
        $tenantId = auth()->user()?->tenant_id;

        return [
            'myCategories' => Category::where('requested_by_tenant_id', $tenantId)
                ->latest()
                ->get(),
            'superAdminWa' => (string) config('admin.super_admin_whatsapp', '6281234567899'),
        ];
    }
}
