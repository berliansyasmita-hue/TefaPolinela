<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'products.view', 'name' => 'Lihat Produk', 'module' => 'Data Induk'],
            ['slug' => 'products.manage', 'name' => 'Kelola Produk', 'module' => 'Data Induk'],
            ['slug' => 'categories.approve', 'name' => 'Setujui Kategori', 'module' => 'Data Induk'],
            ['slug' => 'orders.create', 'name' => 'Buat Pesanan', 'module' => 'Transaksi'],
            ['slug' => 'orders.approve', 'name' => 'Setujui Pesanan', 'module' => 'Transaksi'],
            ['slug' => 'reports.view', 'name' => 'Lihat Laporan', 'module' => 'Laporan'],
            ['slug' => 'audit.view', 'name' => 'Lihat Audit Log', 'module' => 'Audit'],
            ['slug' => 'rbac.view', 'name' => 'Lihat Matriks Hak Akses', 'module' => 'Hak Akses'],
            ['slug' => 'rbac.manage', 'name' => 'Ajukan Perubahan Hak Akses', 'module' => 'Hak Akses'],
            ['slug' => 'rbac.approve', 'name' => 'Setujui Perubahan Hak Akses', 'module' => 'Hak Akses'],
            ['slug' => 'users.manage', 'name' => 'Kelola Status Pengguna', 'module' => 'Login'],
        ];

        $permIds = [];
        foreach ($permissions as $perm) {
            $record = Permission::firstOrCreate(['slug' => $perm['slug']], $perm);
            $permIds[$perm['slug']] = $record->id;
        }

        $customer = Role::firstOrCreate(['slug' => 'customer'], [
            'name' => 'Pembeli / Pelanggan',
            'description' => 'Pembeli yang dapat melihat katalog dan membuat pesanan.',
        ]);
        $customer->permissions()->syncWithoutDetaching([$permIds['products.view'], $permIds['orders.create']]);

        $tenantAdmin = Role::firstOrCreate(['slug' => 'tenant_admin'], [
            'name' => 'Admin Unit TEFA',
            'parent_role_id' => $customer->id,
            'description' => 'Pengelola produk, stok, dan pesanan unit TEFA Prodi.',
        ]);
        $tenantAdmin->permissions()->syncWithoutDetaching([
            $permIds['products.manage'],
            $permIds['orders.approve'],
            $permIds['reports.view'],
        ]);

        $superAdmin = Role::firstOrCreate(['slug' => 'super_admin'], [
            'name' => 'Super Admin Polinela',
            'parent_role_id' => $tenantAdmin->id,
            'description' => 'Pengelola seluruh unit TEFA, kategori, RBAC, dan audit.',
        ]);
        $superAdmin->permissions()->syncWithoutDetaching(array_values($permIds));
    }
}
