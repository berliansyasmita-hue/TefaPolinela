<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Super Admin
        User::create([
            'tenant_id' => null,
            'name' => 'Super Admin Polinela',
            'email' => 'superadmin@polinela.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::SuperAdmin,
        ]);

        // 2. Tenants (2 Tenants)
        $tenantBakery = Tenant::create([
            'name' => 'TEFA Bakery & Pastry',
            'slug' => 'tefa-bakery-pastry',
            'description' => 'Teaching Factory Program Studi Teknologi Pangan Polinela memproduksi aneka olahan roti, croissant, dan pastry higienis bermutu tinggi.',
            'logo_url' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&q=80',
            'whatsapp_number' => '6281234567801',
            'wa_message_template' => "Halo Admin TEFA Bakery Polinela,\nSaya ingin memesan produk berikut:\n{items}\nTotal Pembelian: Rp {total}\nNama: {customer_name}\nAlamat/Catatan: {notes}",
        ]);

        $tenantFarm = Tenant::create([
            'name' => 'TEFA Smart Hydroponics & Farm',
            'slug' => 'tefa-smart-hydroponics',
            'description' => 'Teaching Factory Pertanian Presisi Polinela menghasilkan sayuran hidroponik bebas pestisida, melon golden manis, dan sarana pertanian.',
            'logo_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=400&q=80',
            'whatsapp_number' => '6281234567802',
            'wa_message_template' => "Halo Admin TEFA Farm Polinela,\nSaya ingin memesan produk segar berikut:\n{items}\nTotal Pembelian: Rp {total}\nNama: {customer_name}\nAlamat/Catatan: {notes}",
        ]);

        // 3. Tenant Admins (2 Tenant Admins)
        User::create([
            'tenant_id' => $tenantBakery->id,
            'name' => 'Admin TEFA Bakery',
            'email' => 'admin.bakery@polinela.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::TenantAdmin,
        ]);

        User::create([
            'tenant_id' => $tenantFarm->id,
            'name' => 'Admin TEFA Farm',
            'email' => 'admin.farm@polinela.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::TenantAdmin,
        ]);

        // Categories
        $catBakery = Category::create([
            'name' => 'Bakery & Pastry',
            'slug' => 'bakery-pastry',
            'image_url' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=400&q=80',
        ]);

        $catVegetable = Category::create([
            'name' => 'Sayuran Hidroponik',
            'slug' => 'sayuran-hidroponik',
            'image_url' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=400&q=80',
        ]);

        $catFruit = Category::create([
            'name' => 'Buah Segar',
            'slug' => 'buah-segar',
            'image_url' => 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=400&q=80',
        ]);

        $catAgriKit = Category::create([
            'name' => 'Sarana & Nutrisi Tani',
            'slug' => 'sarana-nutrisi-tani',
            'image_url' => 'https://images.unsplash.com/photo-1585320806297-9794b3e4eeae?w=400&q=80',
        ]);

        // 4. Products (10 Products total: 5 for Bakery, 5 for Farm)
        // Tenant 1 Products:
        Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $catBakery->id,
            'name' => 'Roti Sobek Coklat Keju Polinela',
            'slug' => 'roti-sobek-coklat-keju-polinela',
            'description' => 'Roti sobek empuk dengan isian coklat lumer dan parutan keju cheddar premium.',
            'price' => 18000.00,
            'stock' => 35,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $catBakery->id,
            'name' => 'Croissant Butter Artisan',
            'slug' => 'croissant-butter-artisan',
            'description' => 'Croissant renyah berlapis dengan aroma butter wangi khas Prancis.',
            'price' => 15000.00,
            'stock' => 25,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $catBakery->id,
            'name' => 'Donat Glaze Box (Isi 6 pcs)',
            'slug' => 'donat-glaze-box-isi-6',
            'description' => 'Paket 6 donat kentang lembut dengan aneka glaze: coklat, tiramisu, matcha, dan almond.',
            'price' => 30000.00,
            'stock' => 20,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1527515862127-a4fc05baf7a5?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $catBakery->id,
            'name' => 'Fudgy Brownies Panggang Almond',
            'slug' => 'fudgy-brownies-panggang-almond',
            'description' => 'Brownies coklat leleh dengan tekstur fudgy dan topping kacang almond panggang renyah.',
            'price' => 45000.00,
            'stock' => 15,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantBakery->id,
            'category_id' => $catBakery->id,
            'name' => 'Roti Tawar Gandum Sehat',
            'slug' => 'roti-tawar-gandum-sehat',
            'description' => 'Roti tawar berbahan biji gandum murni kaya serat tanpa bahan pengawet sintetik.',
            'price' => 22000.00,
            'stock' => 18,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80',
        ]);

        // Tenant 2 Products:
        Product::create([
            'tenant_id' => $tenantFarm->id,
            'category_id' => $catVegetable->id,
            'name' => 'Selada Romaine Hidroponik (250g)',
            'slug' => 'selada-romaine-hidroponik-250g',
            'description' => 'Selada segar renyah dipanen langsung dari instalasi hidroponik TEFA Polinela, siap santap.',
            'price' => 12000.00,
            'stock' => 50,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1622206151226-18ca2c9ab4a1?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantFarm->id,
            'category_id' => $catVegetable->id,
            'name' => 'Pakcoy Mini Hidroponik (250g)',
            'slug' => 'pakcoy-mini-hidroponik-250g',
            'description' => 'Sayur pakcoy mini hijau segar dan renyah, sangat cocok untuk tumisan keluarga sehat.',
            'price' => 10000.00,
            'stock' => 45,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantFarm->id,
            'category_id' => $catFruit->id,
            'name' => 'Melon Golden Inthanon Polinela (1 kg)',
            'slug' => 'melon-golden-inthanon-polinela-1kg',
            'description' => 'Melon hidroponik varietas Golden Inthanon berkulit kuning mulus dengan rasa super manis dan harum.',
            'price' => 38000.00,
            'stock' => 12,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantFarm->id,
            'category_id' => $catVegetable->id,
            'name' => 'Kangkung Hidroponik Segar (250g)',
            'slug' => 'kangkung-hidroponik-segar-250g',
            'description' => 'Kangkung air hidroponik bersih tanpa lumpur dengan daun hijau pekat dan batang lembut.',
            'price' => 8000.00,
            'stock' => 40,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=600&q=80',
        ]);

        Product::create([
            'tenant_id' => $tenantFarm->id,
            'category_id' => $catAgriKit->id,
            'name' => 'Nutrisi AB Mix Sayuran Daun (1 Liter)',
            'slug' => 'nutrisi-ab-mix-sayuran-daun-1l',
            'description' => 'Formula nutrisi hidroponik pekatan A dan B racikan dosen ahli hortikultura Polinela.',
            'price' => 25000.00,
            'stock' => 30,
            'is_available' => true,
            'image_url' => 'https://images.unsplash.com/photo-1585320806297-9794b3e4eeae?w=600&q=80',
        ]);
    }
}
