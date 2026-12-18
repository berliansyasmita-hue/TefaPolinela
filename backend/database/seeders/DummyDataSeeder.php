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
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds for rich manual testing.
     */
    public function run(): void
    {
        // 1. Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@polinela.ac.id'],
            [
                'tenant_id' => null,
                'name' => 'Super Admin Polinela',
                'password' => Hash::make('password'),
                'role' => UserRole::SuperAdmin,
            ]
        );

        // 2. Tenants (5 Unit Prodi TEFA)
        $tenantsData = [
            [
                'name' => 'TEFA Bakery & Pastry',
                'slug' => 'tefa-bakery-pastry',
                'description' => 'Teaching Factory Program Studi Teknologi Pangan Polinela memproduksi aneka olahan roti, croissant, dan pastry higienis bermutu tinggi.',
                'logo_url' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&q=80',
                'whatsapp_number' => '6281234567801',
                'admin_email' => 'admin.bakery@polinela.ac.id',
                'admin_name' => 'Admin TEFA Bakery',
            ],
            [
                'name' => 'TEFA Smart Hydroponics & Farm',
                'slug' => 'tefa-smart-hydroponics',
                'description' => 'Teaching Factory Pertanian Presisi Polinela menghasilkan sayuran hidroponik bebas pestisida, melon golden manis, dan sarana pertanian.',
                'logo_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=400&q=80',
                'whatsapp_number' => '6281234567802',
                'admin_email' => 'admin.farm@polinela.ac.id',
                'admin_name' => 'Admin TEFA Farm',
            ],
            [
                'name' => 'TEFA Animal Science & Livestock',
                'slug' => 'tefa-livestock',
                'description' => 'Unit Teaching Factory Peternakan Polinela memproduksi susu segar pasteurisasi, telur ayam omega-3 organik, dan karkas ayam higienis.',
                'logo_url' => 'https://images.unsplash.com/photo-1527153857715-3908f2bae5e8?w=400&q=80',
                'whatsapp_number' => '6281234567803',
                'admin_email' => 'admin.ternak@polinela.ac.id',
                'admin_name' => 'Admin TEFA Peternakan',
            ],
            [
                'name' => 'TEFA Polinela Coffee Roastery',
                'slug' => 'tefa-coffee-roastery',
                'description' => 'Teaching Factory Pengolahan Kopi dan Perkebunan Polinela menghadirkan biji kopi robusta petik merah pilihan dan kemasan siap saji.',
                'logo_url' => 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=400&q=80',
                'whatsapp_number' => '6281234567804',
                'admin_email' => 'admin.kopi@polinela.ac.id',
                'admin_name' => 'Admin TEFA Roastery',
            ],
            [
                'name' => 'TEFA Fishery & Biofloc Aquaculture',
                'slug' => 'tefa-fishery',
                'description' => 'Unit Budidaya Perikanan Darat TEFA Polinela dengan teknologi bioflok modern, menyediakan ikan konsumsi segar dan bibit berkualitas.',
                'logo_url' => 'https://images.unsplash.com/photo-1524704654690-b56c05c78a00?w=400&q=80',
                'whatsapp_number' => '6281234567805',
                'admin_email' => 'admin.perikanan@polinela.ac.id',
                'admin_name' => 'Admin TEFA Perikanan',
            ],
        ];

        $tenants = [];
        foreach ($tenantsData as $t) {
            $tenant = Tenant::updateOrCreate(
                ['slug' => $t['slug']],
                [
                    'name' => $t['name'],
                    'description' => $t['description'],
                    'logo_url' => $t['logo_url'],
                    'whatsapp_number' => $t['whatsapp_number'],
                    'wa_message_template' => "Halo Admin {$t['name']},\nSaya ingin memesan produk:\n{items}\nTotal Pembelian: Rp {total}\nNama: {customer_name}\nAlamat/Catatan: {notes}",
                ]
            );

            // Create or update admin prodi user
            User::updateOrCreate(
                ['email' => $t['admin_email']],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $t['admin_name'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::TenantAdmin,
                ]
            );

            $tenants[$t['slug']] = $tenant;
        }

        // 3. Kategori Produk
        $categoriesData = [
            ['name' => 'Bakery & Pastry', 'slug' => 'bakery-pastry', 'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=400&q=80'],
            ['name' => 'Sayuran Hidroponik', 'slug' => 'sayuran-hidroponik', 'image' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=400&q=80'],
            ['name' => 'Buah Segar', 'slug' => 'buah-segar', 'image' => 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=400&q=80'],
            ['name' => 'Sarana & Nutrisi Tani', 'slug' => 'sarana-nutrisi-tani', 'image' => 'https://images.unsplash.com/photo-1585320806297-9794b3e4eeae?w=400&q=80'],
            ['name' => 'Peternakan & Olahan Susu', 'slug' => 'peternakan-susu', 'image' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=400&q=80'],
            ['name' => 'Kopi & Minuman Olahan', 'slug' => 'kopi-minuman', 'image' => 'https://images.unsplash.com/photo-1447933601403-0c6688de566e?w=400&q=80'],
            ['name' => 'Perikanan & Bioflok', 'slug' => 'perikanan-bioflok', 'image' => 'https://images.unsplash.com/photo-1534482421-64566f976cfa?w=400&q=80'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'image_url' => $cat['image'],
                    'is_approved' => true,
                ]
            );
        }

        // 4. Koleksi Produk Dummy Lengkap
        $productsData = [
            // TEFA Bakery
            [
                'tenant_slug' => 'tefa-bakery-pastry',
                'cat_slug' => 'bakery-pastry',
                'name' => 'Croissant Butter Artisan',
                'slug' => 'croissant-butter-artisan',
                'description' => 'Croissant renyah berlapis dengan aroma butter wangi khas Prancis buatan mahasiswa TPHP Polinela.',
                'price' => 15000,
                'stock' => 25,
                'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-bakery-pastry',
                'cat_slug' => 'bakery-pastry',
                'name' => 'Roti Sobek Coklat Keju Polinela',
                'slug' => 'roti-sobek-coklat-keju-polinela',
                'description' => 'Roti sobek empuk dengan isian coklat lumer dan parutan keju cheddar premium.',
                'price' => 18000,
                'stock' => 35,
                'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-bakery-pastry',
                'cat_slug' => 'bakery-pastry',
                'name' => 'Donat Glaze Box (Isi 6 pcs)',
                'slug' => 'donat-glaze-box-isi-6',
                'description' => 'Paket 6 donat kentang lembut dengan aneka glaze: coklat, tiramisu, matcha, dan almond panggang.',
                'price' => 30000,
                'stock' => 20,
                'image' => 'https://images.unsplash.com/photo-1527515862127-a4fc05baf7a5?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-bakery-pastry',
                'cat_slug' => 'bakery-pastry',
                'name' => 'Fudgy Brownies Panggang Almond',
                'slug' => 'fudgy-brownies-panggang-almond',
                'description' => 'Brownies coklat leleh dengan tekstur fudgy dan topping kacang almond panggang renyah.',
                'price' => 45000,
                'stock' => 15,
                'image' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-bakery-pastry',
                'cat_slug' => 'bakery-pastry',
                'name' => 'Roti Tawar Gandum Sehat',
                'slug' => 'roti-tawar-gandum-sehat',
                'description' => 'Roti tawar berbahan biji gandum murni kaya serat tanpa bahan pengawet sintetik.',
                'price' => 22000,
                'stock' => 18,
                'image' => 'https://images.unsplash.com/photo-1549931319-a545dcf3bc73?w=600&q=80',
            ],

            // TEFA Farm & Hydroponics
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'buah-segar',
                'name' => 'Melon Golden Inthanon Polinela (1 kg)',
                'slug' => 'melon-golden-inthanon-polinela-1kg',
                'description' => 'Melon hidroponik varietas Golden Inthanon berkulit kuning mulus dengan rasa super manis (Brix 14+) dan harum.',
                'price' => 38000,
                'stock' => 12,
                'image' => 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'sayuran-hidroponik',
                'name' => 'Selada Romaine Hidroponik (250g)',
                'slug' => 'selada-romaine-hidroponik-250g',
                'description' => 'Selada segar renyah dipanen langsung dari instalasi hidroponik TEFA Polinela, siap santap.',
                'price' => 12000,
                'stock' => 50,
                'image' => 'https://images.unsplash.com/photo-1622206151226-18ca2c9ab4a1?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'sayuran-hidroponik',
                'name' => 'Pakcoy Mini Hidroponik (250g)',
                'slug' => 'pakcoy-mini-hidroponik-250g',
                'description' => 'Sayur pakcoy mini hijau segar dan renyah, sangat cocok untuk tumisan keluarga sehat.',
                'price' => 10000,
                'stock' => 45,
                'image' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'sayuran-hidroponik',
                'name' => 'Kangkung Hidroponik Segar (250g)',
                'slug' => 'kangkung-hidroponik-segar-250g',
                'description' => 'Kangkung air hidroponik bersih tanpa lumpur dengan daun hijau pekat dan batang lembut renyah.',
                'price' => 8000,
                'stock' => 40,
                'image' => 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'buah-segar',
                'name' => 'Tomat Cherry Sweet Ruby (250g)',
                'slug' => 'tomat-cherry-sweet-ruby-250g',
                'description' => 'Tomat cherry mini manis kaya antioksidan lycopene hasil budidaya greenhouse Polinela.',
                'price' => 15000,
                'stock' => 20,
                'image' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-smart-hydroponics',
                'cat_slug' => 'sarana-nutrisi-tani',
                'name' => 'Nutrisi AB Mix Sayuran Daun (1 Liter)',
                'slug' => 'nutrisi-ab-mix-sayuran-daun-1l',
                'description' => 'Formula nutrisi hidroponik pekatan A dan B racikan dosen ahli hortikultura Polinela, siap larut.',
                'price' => 25000,
                'stock' => 30,
                'image' => 'https://images.unsplash.com/photo-1585320806297-9794b3e4eeae?w=600&q=80',
            ],

            // TEFA Livestock
            [
                'tenant_slug' => 'tefa-livestock',
                'cat_slug' => 'peternakan-susu',
                'name' => 'Susu Pasteurisasi Segar Coklat 500ml',
                'slug' => 'susu-pasteurisasi-segar-coklat-500ml',
                'description' => 'Susu sapi murni segar hasil perahan harian kandang TEFA Peternakan Polinela dengan rasa coklat nikmat.',
                'price' => 16000,
                'stock' => 35,
                'image' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-livestock',
                'cat_slug' => 'peternakan-susu',
                'name' => 'Telur Ayam Omega-3 Organik (Tray 30 Butir)',
                'slug' => 'telur-ayam-omega3-organik-tray',
                'description' => 'Telur ayam ras segar dengan pakan herbal fermentasi kaya nutrisi Omega-3 dan bebas residu antibiotik.',
                'price' => 58000,
                'stock' => 20,
                'image' => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-livestock',
                'cat_slug' => 'peternakan-susu',
                'name' => 'Daging Ayam Karkas Probiotik (1 Ekor / 1.1kg)',
                'slug' => 'daging-ayam-karkas-probiotik-1ekor',
                'description' => 'Daging ayam segar pemeliharaan probiotik higienis bersertifikat Halal dengan tekstur padat dan gurih.',
                'price' => 38000,
                'stock' => 25,
                'image' => 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=600&q=80',
            ],

            // TEFA Roastery
            [
                'tenant_slug' => 'tefa-coffee-roastery',
                'cat_slug' => 'kopi-minuman',
                'name' => 'Kopi Robusta Lampung Winey Process 250g',
                'slug' => 'kopi-robusta-lampung-winey-250g',
                'description' => 'Biji kopi pilihan petik merah dengan fermentasi semi-anaerobik (winey process) menghadirkan aroma buah eksotis.',
                'price' => 55000,
                'stock' => 30,
                'image' => 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-coffee-roastery',
                'cat_slug' => 'kopi-minuman',
                'name' => 'Cold Brew Artisan Botol Kaca 250ml',
                'slug' => 'cold-brew-artisan-botol-250ml',
                'description' => 'Ekstrak seduh dingin 18 jam kopi robusta Polinela dengan rasa manis alami rendah keasaman.',
                'price' => 18000,
                'stock' => 40,
                'image' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?w=600&q=80',
            ],

            // TEFA Fishery
            [
                'tenant_slug' => 'tefa-fishery',
                'cat_slug' => 'perikanan-bioflok',
                'name' => 'Ikan Gurame Segar Kolam Bioflok (1 kg)',
                'slug' => 'ikan-gurame-segar-bioflok-1kg',
                'description' => 'Ikan gurame segar hidup hasil budidaya air tawar bioflok TEFA Perikanan, daging manis tidak berbau lumpur.',
                'price' => 45000,
                'stock' => 15,
                'image' => 'https://images.unsplash.com/photo-1534482421-64566f976cfa?w=600&q=80',
            ],
            [
                'tenant_slug' => 'tefa-fishery',
                'cat_slug' => 'perikanan-bioflok',
                'name' => 'Benih Ikan Nila Merah Unggul (Isi 100 Ekor)',
                'slug' => 'benih-ikan-nila-merah-100-ekor',
                'description' => 'Benih bibit nila merah ukuran 5-7 cm sehat, aktif, dan bersertifikasi tahan penyakit untuk pembudidaya.',
                'price' => 35000,
                'stock' => 50,
                'image' => 'https://images.unsplash.com/photo-1524704654690-b56c05c78a00?w=600&q=80',
            ],
        ];

        foreach ($productsData as $item) {
            Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'tenant_id' => $tenants[$item['tenant_slug']]->id,
                    'category_id' => $categories[$item['cat_slug']]->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'is_available' => true,
                    'image_url' => $item['image'],
                ]
            );
        }
    }
}
