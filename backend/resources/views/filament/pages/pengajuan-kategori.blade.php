<x-filament-panels::page>
    <div class="max-w-4xl mx-auto space-y-8">

        {{-- Info Banner & Step Workflow with solid inline styles for 100% theme compatibility --}}
        <div style="background: linear-gradient(135deg, #065f46 0%, #047857 50%, #0f766e 100%); color: #ffffff; border-radius: 1.5rem; padding: 1.75rem; box-shadow: 0 10px 25px -5px rgba(4, 120, 87, 0.3);">
            <div style="display: flex; align-items: flex-start; gap: 1rem;">
                <div style="width: 3.25rem; height: 3.25rem; border-radius: 1rem; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.75rem;">
                    🏷️
                </div>
                <div style="flex: 1;">
                    <h2 style="font-size: 1.35rem; font-weight: 800; letter-spacing: -0.025em; margin: 0 0 0.35rem 0; color: #ffffff;">
                        Pengajuan & Sinkronisasi Kategori Baru
                    </h2>
                    <p style="font-size: 0.875rem; line-height: 1.5; margin: 0; color: #d1fae5;">
                        Master kategori produk dikelola terpusat oleh Super Admin untuk menjaga standarisasi katalog TEFA Polinela.
                        Setelah Anda mengajukan dan Super Admin melakukan <strong>validasi / persetujuan</strong>, kategori tersebut akan <strong>otomatis langsung muncul</strong> pada daftar pilihan kategori saat Anda menambahkan produk baru.
                    </p>
                </div>
            </div>

            {{-- 4-Step Visual Workflow --}}
            <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.25); display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                <div style="background: rgba(255, 255, 255, 0.12); border-radius: 0.75rem; padding: 0.75rem; border: 1px solid rgba(255, 255, 255, 0.15);">
                    <span style="font-weight: 800; font-size: 0.75rem; color: #a7f3d0; display: block; margin-bottom: 0.2rem;">Langkah 1</span>
                    <span style="font-weight: 700; font-size: 0.8rem; color: #ffffff;">Ajukan Nama & Rencana Varian</span>
                </div>
                <div style="background: rgba(255, 255, 255, 0.12); border-radius: 0.75rem; padding: 0.75rem; border: 1px solid rgba(255, 255, 255, 0.15);">
                    <span style="font-weight: 800; font-size: 0.75rem; color: #a7f3d0; display: block; margin-bottom: 0.2rem;">Langkah 2</span>
                    <span style="font-weight: 700; font-size: 0.8rem; color: #ffffff;">Konfirmasi via WhatsApp Super Admin</span>
                </div>
                <div style="background: rgba(255, 255, 255, 0.12); border-radius: 0.75rem; padding: 0.75rem; border: 1px solid rgba(255, 255, 255, 0.15);">
                    <span style="font-weight: 800; font-size: 0.75rem; color: #a7f3d0; display: block; margin-bottom: 0.2rem;">Langkah 3</span>
                    <span style="font-weight: 700; font-size: 0.8rem; color: #ffffff;">Super Admin Validasi Kategori</span>
                </div>
                <div style="background: rgba(254, 243, 199, 0.2); border-radius: 0.75rem; padding: 0.75rem; border: 1px solid rgba(253, 230, 138, 0.4);">
                    <span style="font-weight: 800; font-size: 0.75rem; color: #fde68a; display: block; margin-bottom: 0.2rem;">Langkah 4 ✓</span>
                    <span style="font-weight: 700; font-size: 0.8rem; color: #ffffff;">Kategori Muncul di Form Tambah Produk</span>
                </div>
            </div>
        </div>

        {{-- Form Box --}}
        <div class="bg-white dark:bg-gray-900 rounded-3xl p-6 sm:p-8 border border-gray-100 dark:border-gray-800 shadow-sm space-y-6">
            <div class="border-b border-gray-100 dark:border-gray-800 pb-4">
                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">
                    Formulir Usulan Kategori Baru
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Isi nama kategori serta rencana varian produk yang akan dibuat oleh prodi Anda.
                </p>
            </div>

            <form wire:submit="submit" class="space-y-6">
                {{ $this->form }}

                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <a href="{{ \App\Filament\Resources\ProductResource::getUrl('index') }}" 
                       class="text-xs font-semibold text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        ← Kembali ke Daftar Produk
                    </a>

                    <x-filament::button type="submit" size="lg" color="success" icon="heroicon-m-paper-airplane">
                        Kirim & Buka Konfirmasi WhatsApp
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Riwayat Status Pengajuan Kategori oleh Prodi Ini --}}
        <div class="bg-white dark:bg-gray-900 rounded-3xl p-6 sm:p-8 border border-gray-100 dark:border-gray-800 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>📋</span> Status Pengajuan Kategori Unit Anda
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Pantau status validasi Super Admin untuk kategori yang diajukan oleh unit {{ auth()->user()?->tenant?->name ?? 'Prodi' }}.
                    </p>
                </div>
                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                    {{ count($myCategories) }} Kategori Diajukan
                </span>
            </div>

            @if(count($myCategories) > 0)
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($myCategories as $cat)
                        <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-extrabold text-sm sm:text-base text-gray-900 dark:text-white">
                                        {{ $cat->name }}
                                    </span>
                                    <span class="text-xs text-gray-400 font-mono">
                                        ({{ $cat->slug }})
                                    </span>

                                    @if($cat->is_approved)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            ✓ Sudah Disetujui Super Admin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            ⏳ Menunggu Validasi Super Admin
                                        </span>
                                    @endif
                                </div>

                                @if($cat->request_notes)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <span class="font-medium text-gray-700 dark:text-gray-300">Rencana Produk:</span> {{ $cat->request_notes }}
                                    </p>
                                @endif

                                <span class="text-[11px] text-gray-400 block">
                                    Diajukan: {{ $cat->created_at->translatedFormat('d F Y, H:i') }} WIB
                                </span>
                            </div>

                            <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                                @if($cat->is_approved)
                                    <a href="{{ \App\Filament\Resources\ProductResource::getUrl('create') }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition-colors shadow-xs">
                                        <span>+ Tambah Produk Baru</span>
                                    </a>
                                @else
                                    <a href="{{ \App\Filament\Pages\KonfirmasiKategori::getUrl(['record' => $cat->id]) }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-500 text-white hover:bg-amber-600 transition-colors shadow-xs">
                                        <span>💬 Hubungi Super Admin</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-400 space-y-1">
                    <p class="text-sm font-medium">Belum ada kategori khusus yang diajukan oleh unit ini.</p>
                    <p class="text-xs">Gunakan formulir di atas jika Anda ingin mengajukan kelompok kategori baru.</p>
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
