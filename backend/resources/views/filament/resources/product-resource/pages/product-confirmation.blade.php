<x-filament-panels::page>
    <div class="max-w-4xl mx-auto space-y-6">

        {{-- Success Banner --}}
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-2xl p-6 shadow-lg flex items-center gap-5">
            <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center shrink-0 text-3xl">
                🚀
            </div>
            <div>
                <h2 class="text-xl font-bold tracking-tight">Produk Berhasil Disimpan ke Sistem!</h2>
                <p class="text-emerald-100 text-sm mt-1">
                    Produk <strong>{{ $record->name }}</strong> telah aktif di katalog. Silakan kirim pesan WhatsApp di bawah untuk konfirmasi kepada Super Admin.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">

            {{-- Detail Produk Card --}}
            <div class="md:col-span-5 bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700 shadow-sm space-y-4">
                <h3 class="font-bold text-gray-900 dark:text-gray-100 text-base flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Ringkasan Produk Baru
                </h3>

                @if($record->image_url)
                    <div class="w-full h-44 rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                        <img src="{{ Str::startsWith($record->image_url, 'http') ? $record->image_url : asset('storage/' . $record->image_url) }}" 
                             alt="{{ $record->name }}" 
                             class="w-full h-full object-cover">
                    </div>
                @else
                    <div class="w-full h-32 rounded-xl bg-gray-50 dark:bg-gray-900 border border-dashed border-gray-300 dark:border-gray-700 flex flex-col items-center justify-center text-gray-400 text-xs">
                        <span class="text-2xl mb-1">📦</span>
                        Belum ada gambar
                    </div>
                @endif

                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-xs text-gray-400">Nama Produk</div>
                        <div class="font-semibold text-gray-900 dark:text-white">{{ $record->name }}</div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <div class="text-xs text-gray-400">Prodi / Unit</div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 mt-0.5">
                                {{ $record->tenant?->name ?? '—' }}
                            </span>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400">Kategori</div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400 border border-blue-200 dark:border-blue-800 mt-0.5">
                                {{ $record->category?->name ?? '—' }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <div>
                            <div class="text-xs text-gray-400">Harga Jual</div>
                            <div class="text-base font-bold text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format((float) $record->price, 0, ',', '.') }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400">Stok Awal</div>
                            <div class="text-base font-bold text-gray-900 dark:text-white">
                                {{ $record->stock }} <span class="text-xs font-normal text-gray-500">unit</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- WhatsApp Confirmation Section --}}
            <div class="md:col-span-7 bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center font-bold text-sm shadow">
                                💬
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-gray-100 text-base">Konfirmasi via WhatsApp</h3>
                                <p class="text-xs text-gray-500">Kirim pemberitahuan ke Super Admin Polinela</p>
                            </div>
                        </div>
                        <span class="text-xs font-mono bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-2 py-1 rounded-md">
                            +{{ $superAdminWa }}
                        </span>
                    </div>

                    {{-- WhatsApp Chat Box Mockup --}}
                    <div class="mt-4 p-4 rounded-xl bg-[#EFEAE2] dark:bg-[#111B21] border border-gray-200 dark:border-gray-700 relative">
                        <div class="text-[11px] font-medium text-gray-500 text-center mb-2">
                            Pesan Terformat Otomatis
                        </div>
                        <div class="bg-[#E7FFDB] dark:bg-[#005C4B] text-gray-900 dark:text-gray-100 p-4 rounded-xl rounded-tr-none shadow-sm text-xs leading-relaxed font-sans whitespace-pre-wrap border border-emerald-200/50 dark:border-emerald-600/30">
{{ $waMessage }}
                            <div class="text-right text-[10px] text-gray-500 dark:text-gray-300 mt-2 flex items-center justify-end gap-1">
                                <span>{{ now()->format('H:i') }}</span>
                                <span class="text-emerald-600 dark:text-emerald-300">✓✓</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="space-y-3 pt-2">
                    <a href="{{ $waUrl }}" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       class="w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-xl text-white font-bold bg-[#25D366] hover:bg-[#1EBE5D] transition-all duration-200 shadow-md hover:shadow-lg hover:scale-[1.01] active:scale-[0.99] text-sm">
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span>Kirim Konfirmasi via WhatsApp</span>
                    </a>

                    <div class="flex items-center gap-2 pt-1">
                        <a href="{{ \App\Filament\Resources\ProductResource::getUrl('create') }}" 
                           class="flex-1 text-center py-2.5 px-3 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-gray-700 dark:text-gray-300 text-xs font-semibold transition">
                            ➕ Tambah Produk Lain
                        </a>
                        <a href="{{ \App\Filament\Resources\ProductResource::getUrl('edit', ['record' => $record]) }}" 
                           class="flex-1 text-center py-2.5 px-3 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-gray-700 dark:text-gray-300 text-xs font-semibold transition">
                            ✏️ Edit Produk Ini
                        </a>
                        <a href="{{ \App\Filament\Resources\ProductResource::getUrl('index') }}" 
                           class="flex-1 text-center py-2.5 px-3 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 text-xs font-semibold transition">
                            📋 Daftar Produk
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</x-filament-panels::page>
