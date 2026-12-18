@php
    $user = auth()->user();
@endphp

@if($user && $user->role === \App\Enums\UserRole::TenantAdmin)
    @php
        $superAdminWa = (string) config('admin.super_admin_whatsapp', '6281234567899');
        $cleanPhone = preg_replace('/[^0-9]/', '', $superAdminWa);
        $formattedPhone = str_starts_with($cleanPhone, '0') ? '62' . substr($cleanPhone, 1) : $cleanPhone;
        
        $adminName = $user->name ?? 'Admin Prodi';
        $tenantName = $user->tenant?->name ?? 'Unit Prodi TEFA';
        
        $waMessage = "Halo Major (Super Admin TEFA Polinela),\n\n"
            . "Saya *{$adminName}* dari unit *{$tenantName}*.\n"
            . "Kami mengalami kendala teknis / operasional pada pengelolaan katalog produk TEFA.\n"
            . "Mohon bantuan dan arahannya. Terima kasih! 🙏";
            
        $waUrl = "https://wa.me/{$formattedPhone}?text=" . rawurlencode($waMessage);
    @endphp

    <div class="w-full flex justify-center items-center py-2.5 px-4 mb-4">
        <a 
            href="{{ $waUrl }}" 
            target="_blank" 
            rel="noopener noreferrer"
            class="group relative inline-flex items-center justify-center gap-3 px-6 py-2.5 rounded-full text-white font-extrabold text-xs sm:text-sm tracking-wide shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105 active:scale-95 cursor-pointer select-none"
            style="background: linear-gradient(135deg, #25D366 0%, #128C7E 100%); box-shadow: 0 4px 15px -1px rgba(37, 211, 102, 0.4), 0 2px 6px -1px rgba(18, 140, 126, 0.3); text-decoration: none;"
            title="Klik untuk langsung terhubung dengan Major (Super Admin) via WhatsApp"
        >
            {{-- Pulsing Ring Effect --}}
            <span class="relative flex h-3 w-3 shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
            </span>

            {{-- WhatsApp Icon --}}
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white fill-current shrink-0 filter drop-shadow-sm" viewBox="0 0 24 24">
                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
            </svg>

            {{-- Text Content --}}
            <span style="letter-spacing: 0.015em; font-weight: 800;">
                Hubungi Major jika terdapat Kendala!
            </span>

            {{-- Arrow Indicator --}}
            <span class="inline-block transform group-hover:translate-x-1 transition-transform text-white/90 font-bold">
                →
            </span>
        </a>
    </div>
@endif
