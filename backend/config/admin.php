<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Panel Security Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi keamanan untuk panel admin Filament.
    | Atur nilai ini melalui file .env
    |
    */

    /*
    | URL path untuk panel admin.
    | UBAH dari 'admin' ke path yang tidak mudah ditebak di production.
    | Contoh: 'manajemen-polinela', 'cp-tefa', 'dashboard-internal'
    */
    'panel_path' => env('ADMIN_PANEL_PATH', 'admin'),

    /*
    | Aktifkan IP whitelist untuk membatasi akses panel admin.
    | Set ADMIN_IP_WHITELIST_ENABLED=true dan isi ADMIN_ALLOWED_IPS di .env
    */
    'ip_whitelist_enabled' => env('ADMIN_IP_WHITELIST_ENABLED', false),

    /*
    | Daftar IP yang diizinkan mengakses panel admin (pisahkan dengan koma di .env).
    | Contoh .env: ADMIN_ALLOWED_IPS=192.168.1.1,103.150.100.5
    */
    'allowed_ips' => array_filter(
        explode(',', env('ADMIN_ALLOWED_IPS', ''))
    ),

    /*
    | Jumlah maksimal percobaan login sebelum IP diblokir sementara.
    */
    'max_login_attempts' => env('ADMIN_MAX_LOGIN_ATTEMPTS', 5),

    /*
    | Durasi blokir IP (dalam menit) setelah melebihi batas percobaan login.
    */
    'lockout_duration' => env('ADMIN_LOCKOUT_DURATION', 15),

    /*
    | Aktifkan logging detail untuk semua aktivitas login admin.
    */
    'log_login_activity' => env('ADMIN_LOG_ACTIVITY', true),

    /*
    | Nomor WhatsApp Super Admin untuk menerima konfirmasi produk & pengajuan kategori dari admin prodi.
    */
    'super_admin_whatsapp' => env('SUPER_ADMIN_WHATSAPP', '6281234567899'),
];
