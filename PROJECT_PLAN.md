# 🚀 ANTIGRAVITY PROJECT PLAN: E-Commerce TEFA Polinela

## 🤖 AI AGENT DIRECTIVES (CRITICAL RULES)
1. **No Placeholders:** Tulis kode secara penuh. JANGAN gunakan komentar seperti `// add logic here` atau `// ...`.
2. **Self-Correction:** Setelah membuat fitur/file, jalankan perintah terminal untuk memverifikasi (contoh: `php artisan test` atau pastikan tidak ada error linting).
3. **Strict Typing:** Gunakan strict typing di PHP (Laravel) dan TypeScript (Next.js) sedapat mungkin.
4. **Step-by-Step Execution:** Kerjakan HANYA satu fase dalam satu waktu. Jangan melompat ke fase berikutnya sebelum fase saat ini tervalidasi.

## 📖 PROJECT CONTEXT
Platform E-Commerce Multi-Tenancy (WhatsApp Commerce) untuk Prodi Politeknik Negeri Lampung.
- **TIDAK ADA Payment Gateway**. Transaksi murni dialihkan ke WhatsApp Admin Prodi.
- **Fitur Utama:** Multi-Tenancy (Row-Level Security), Split Cart (Keranjang belanja dipisah per Tenant), dan Auto-generate WA Message.

## 🛠 TECH STACK CONSTRAINTS
- **Backend:** Laravel 11.x, Filament PHP v3, Supabase (PostgreSQL). (Gunakan PHP 8.2+)
- **Frontend:** Next.js (App Router), Tailwind CSS, Zustand, Axios/Fetch.
- **API:** RESTful API stateless.

## 🗄 DATABASE SCHEMA (ERD)
- `tenants`: id, name, slug, description, logo_url, whatsapp_number (string, awalan 62), wa_message_template, timestamps.
- `users`: id, tenant_id (nullable, FK), name, email, password, role (enum: super_admin, tenant_admin), timestamps.
- `categories`: id, name, slug, image_url, timestamps.
- `products`: id, tenant_id (FK), category_id (FK), name, slug, description, price (decimal 15,2), stock (int), is_available (boolean), image_url, timestamps.

---

## 🗺 EXECUTION ROADMAP (PHASES)

### Phase 1: Backend Base & Database (Laravel 11)
- [x] Jalankan inisialisasi Laravel 11. Konfigurasi `.env` untuk Supabase (PostgreSQL).
- [x] Jalankan `php artisan install:api` untuk setup API routing.
- [x] Buat Migration untuk 4 tabel utama (urutan: tenants, users, categories, products). Pastikan `foreign key` cascade/set null di-setup dengan benar.
- [x] Buat Eloquent Models dengan relasi (HasMany, BelongsTo) dan proteksi `$fillable`.
- [x] Buat `TenantScope` (Global Scope) pada `Product` model: Jika `auth()->user()->role === 'tenant_admin'`, berikan filter `where('tenant_id', auth()->user()->tenant_id)`.
- [x] Buat Seeder dengan dummy data: 1 Super Admin, 2 Tenants, 2 Tenant Admins, dan 10 Products.
- **Validation:** Jalankan `php artisan migrate --seed` harus berhasil tanpa error. (Status: PASSED 5/5 Tests, 36 assertions)

### Phase 2: Filament Admin Panel (CMS)
- [x] Install Filament v3: `composer require filament/filament:"^3.2" -W` & `php artisan filament:install --panels`.
- [x] Generate Resource untuk `Category`, `Tenant`, dan `User`. 
- [x] Beri aturan navigasi: Resource di atas HANYA muncul jika `auth()->user()->role === 'super_admin'`.
- [x] Pada `TenantResource`, tambahkan regex validation untuk `whatsapp_number` agar selalu dimulai dengan "62" dan tanpa karakter khusus.
- [x] Generate `ProductResource`.
- [x] Pada `ProductResource`, override `mutateFormDataBeforeCreate` untuk menginjeksi `tenant_id` dari user yang login (jika ia `tenant_admin`).
- **Validation:** Bisa login ke `/admin` sebagai Super Admin dan Tenant Admin dengan tampilan menu yang berbeda. (Status: PASSED 7/7 Tests, 29 assertions)

### Phase 3: REST API Endpoints
- [x] Set `config/cors.php` agar menerima request dari `http://localhost:3000`.
- [x] Jalankan `php artisan storage:link`.
- [x] Buat `API/ProductController`, `API/TenantController`, `API/CategoryController`.
- [x] Buat endpoint `GET /api/products` yang mendukung query params: `search`, `category`, `tenant`. Kembalikan data menggunakan API Resources dengan relasi ter-load (`tenant`, `category`).
- **Validation:** Test hit API via `PhaseThreeApiTest`. (Status: PASSED 13/13 Tests, 217 assertions)

### Phase 4: Frontend Base (Next.js)
- [x] Inisialisasi Next.js App Router (TypeScript) + Tailwind.
- [x] Konfigurasi `next.config.ts` untuk `remotePatterns` gambar dari domain backend Laravel.
- [x] Buat Axios instance di `lib/axios.ts` dengan `baseURL` Laravel.
- [x] Setup Zustand di `store/cartStore.ts`. Struktur state menggunakan array of objects dan memiliki action `addToCart`, `removeFromCart`, `updateQuantity`, `clearCart`, `getTenantGroups`.
- **Validation:** Build produksi Next.js berhasil dengan `npm run build` tanpa error (TypeScript passed, 0 error).

### Phase 5: UI & Split Cart Logic (Antigravity Flow)
- [x] Buat `app/page.tsx` (Home): Fetch dan render list Categories, Tenants, dan Products menggunakan desain Grid Tailwind bertema Agri-Tech Professional & Neumorphic WA Button.
- [ ] Buat `app/product/[slug]/page.tsx`: Render detail produk dan tombol "Add to Cart" yang mentrigger Zustand.

- [ ] Buat halaman Cart di `app/cart/page.tsx`.
- [ ] Implementasikan **Split Cart Logic**: Group items di keranjang berdasarkan `tenant_id`. 
- [ ] Render iteratif (Map) setiap grup pesanan ke dalam UI kotak/card terpisah per Tenant.
- [ ] Implementasikan `checkoutToWhatsApp(tenantId)`: Generate string tagihan -> `encodeURIComponent` -> trigger `window.open('https://wa.me/628...?text=...', '_blank')`.
- **Validation:** User bisa menambahkan 2 produk dari prodi beda, masuk halaman Cart, dan melihat 2 tombol Checkout WA yang berbeda.