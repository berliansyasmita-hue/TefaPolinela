"use client";

import React, { useState, useEffect, useMemo } from "react";
import Link from "next/link";
import { Navbar } from "@/components/Navbar";
import { HeroSection } from "@/components/HeroSection";
import { CategoryFilter } from "@/components/CategoryFilter";
import { TenantFilter } from "@/components/TenantFilter";
import { ProductCard } from "@/components/ProductCard";
import { ProductDetailModal } from "@/components/ProductDetailModal";
import { Product, Category, Tenant } from "@/types";
import { MOCK_PRODUCTS, MOCK_CATEGORIES, MOCK_TENANTS } from "@/lib/mockData";
import api from "@/lib/axios";
import { useCartStore } from "@/store/cartStore";
import { formatRupiah } from "@/lib/whatsapp";
import { useIsMounted } from "@/lib/useIsMounted";

type SortOption = "default" | "price_asc" | "price_desc" | "stock_desc";

export default function CatalogPage() {
  const [products, setProducts] = useState<Product[]>(MOCK_PRODUCTS);
  const [categories, setCategories] = useState<Category[]>(MOCK_CATEGORIES);
  const [tenants, setTenants] = useState<Tenant[]>(MOCK_TENANTS);
  const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);

  const [searchQuery, setSearchQuery] = useState("");
  const [selectedCategory, setSelectedCategory] = useState("");
  const [selectedTenant, setSelectedTenant] = useState("");
  const [sortBy, setSortBy] = useState<SortOption>("default");
  const [onlyInStock, setOnlyInStock] = useState(false);
  const [loading, setLoading] = useState(true);
  const mounted = useIsMounted();

  const rawTotalItems = useCartStore((state) => state.getTotalItems());
  const rawTotalPrice = useCartStore((state) => state.getTotalPrice());

  useEffect(() => {
    Promise.resolve().then(() => {
      const params = new URLSearchParams(window.location.search);
      const q = params.get("q");
      const cat = params.get("category");
      const ten = params.get("tenant");
      if (q) setSearchQuery(q);
      if (cat) setSelectedCategory(cat);
      if (ten) setSelectedTenant(ten);
    });
  }, []);

  // Sync filter changes cleanly to URL query string
  useEffect(() => {
    if (!mounted) return;
    const params = new URLSearchParams();
    if (searchQuery.trim()) params.set("q", searchQuery.trim());
    if (selectedCategory) params.set("category", selectedCategory);
    if (selectedTenant) params.set("tenant", selectedTenant);
    const qs = params.toString();
    const newUrl = qs ? `/?${qs}${window.location.hash}` : `/${window.location.hash}`;
    window.history.replaceState(null, "", newUrl);
  }, [mounted, searchQuery, selectedCategory, selectedTenant]);

  // Fetch from Laravel API with fallback to mock data
  useEffect(() => {
    async function loadData() {
      setLoading(true);
      try {
        const [prodRes, catRes, tenRes] = await Promise.allSettled([
          api.get("/products", { params: { per_page: 50 } }),
          api.get("/categories"),
          api.get("/tenants"),
        ]);

        if (prodRes.status === "fulfilled" && prodRes.value.data?.data?.length) {
          setProducts(prodRes.value.data.data);
        }
        if (catRes.status === "fulfilled" && catRes.value.data?.data?.length) {
          setCategories(catRes.value.data.data);
        }
        if (tenRes.status === "fulfilled" && tenRes.value.data?.data?.length) {
          setTenants(tenRes.value.data.data);
        }
      } catch (err) {
        console.warn("Using fallback mock data for TEFA Polinela Store:", err);
      } finally {
        setLoading(false);
      }
    }

    loadData();
  }, []);

  // Filtered & Sorted Products
  const filteredProducts = useMemo(() => {
    const filtered = products.filter((product) => {
      if (onlyInStock && (product.stock <= 0 || product.is_available === false)) {
        return false;
      }

      if (searchQuery.trim()) {
        const query = searchQuery.toLowerCase();
        const matchName = product.name.toLowerCase().includes(query);
        const matchDesc = product.description?.toLowerCase().includes(query);
        const matchCat = product.category?.name.toLowerCase().includes(query);
        const matchTenant = product.tenant?.name.toLowerCase().includes(query);
        if (!matchName && !matchDesc && !matchCat && !matchTenant) return false;
      }

      if (selectedCategory && product.category?.slug !== selectedCategory) {
        return false;
      }

      if (selectedTenant && product.tenant?.slug !== selectedTenant) {
        return false;
      }

      return true;
    });

    if (sortBy === "price_asc") {
      return [...filtered].sort((a, b) => a.price - b.price);
    }
    if (sortBy === "price_desc") {
      return [...filtered].sort((a, b) => b.price - a.price);
    }
    if (sortBy === "stock_desc") {
      return [...filtered].sort((a, b) => b.stock - a.stock);
    }
    return filtered;
  }, [products, searchQuery, selectedCategory, selectedTenant, sortBy, onlyInStock]);

  const handleResetFilters = () => {
    setSearchQuery("");
    setSelectedCategory("");
    setSelectedTenant("");
    setSortBy("default");
    setOnlyInStock(false);
  };

  const hasActiveFilters = Boolean(
    searchQuery || selectedCategory || selectedTenant || onlyInStock || sortBy !== "default"
  );

  const totalCartItems = mounted ? rawTotalItems : 0;
  const totalCartPrice = mounted ? rawTotalPrice : 0;

  return (
    <div className="min-h-screen flex flex-col bg-[#F8FAFC]">
      <Navbar searchQuery={searchQuery} onSearchChange={setSearchQuery} />

      <main
        id="main-content"
        className={`flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-8 ${
          totalCartItems > 0 ? "pb-24 md:pb-8" : ""
        }`}
      >
        {/* Hero Section Banner */}
        <HeroSection totalProducts={products.length} totalTenants={tenants.length} />

        {/* Filter Controls Section */}
        <div className="bg-white p-3.5 sm:p-5 lg:p-6 rounded-2xl border border-slate-200/90 shadow-sm mb-5 sm:mb-8 space-y-4 sm:space-y-5">
          <CategoryFilter
            categories={categories}
            selectedCategory={selectedCategory}
            onSelectCategory={setSelectedCategory}
          />

          <hr className="border-slate-100" />

          <TenantFilter
            tenants={tenants}
            selectedTenant={selectedTenant}
            onSelectTenant={setSelectedTenant}
          />
        </div>

        {/* Results Bar + Sort & Availability */}
        <div
          id="katalog"
          className="scroll-mt-24 flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-6"
        >
          <div>
            <h2 className="text-xl sm:text-2xl font-black text-[#0F172A] tracking-tight">
              Katalog Produk TEFA
            </h2>
            <p className="text-xs sm:text-sm text-slate-500">
              Menampilkan{" "}
              <span className="font-bold text-emerald-800">{filteredProducts.length}</span>{" "}
              produk unggulan
              {selectedCategory && (
                <span>
                  {" "}
                  dalam kategori{" "}
                  <span className="font-semibold text-slate-700">
                    &ldquo;{categories.find((c) => c.slug === selectedCategory)?.name || selectedCategory}&rdquo;
                  </span>
                </span>
              )}
              {selectedTenant && (
                <span>
                  {" "}
                  dari{" "}
                  <span className="font-semibold text-slate-700">
                    &ldquo;{tenants.find((t) => t.slug === selectedTenant)?.name || selectedTenant}&rdquo;
                  </span>
                </span>
              )}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 sm:gap-3">
            {/* In-Stock Toggle */}
            <label className="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer select-none min-h-[40px] hover:border-emerald-300 transition-colors">
              <input
                type="checkbox"
                checked={onlyInStock}
                onChange={(e) => setOnlyInStock(e.target.checked)}
                className="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
              />
              <span>Stok Tersedia</span>
            </label>

            {/* Sort Select */}
            <select
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value as SortOption)}
              aria-label="Urutkan produk"
              className="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 min-h-[40px] cursor-pointer focus:outline-hidden focus:border-emerald-500"
            >
              <option value="default">Urutan Default</option>
              <option value="price_asc">Harga Terendah</option>
              <option value="price_desc">Harga Tertinggi</option>
              <option value="stock_desc">Stok Terbanyak</option>
            </select>

            {hasActiveFilters && (
              <button
                type="button"
                onClick={handleResetFilters}
                className="inline-flex items-center gap-1.5 px-3 py-2 min-h-[40px] rounded-xl text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors cursor-pointer"
              >
                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Reset Filter</span>
              </button>
            )}
          </div>
        </div>

        {/* Product Grid / Skeleton */}
        {loading ? (
          <div
            className="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5 lg:gap-6"
            aria-label="Memuat produk katalog"
          >
            {Array.from({ length: 8 }).map((_, idx) => (
              <div
                key={idx}
                className="bg-white rounded-2xl border border-slate-200/80 overflow-hidden p-3 space-y-3"
              >
                <div className="w-full aspect-square skeleton" />
                <div className="h-4 w-3/4 skeleton" />
                <div className="h-3 w-full skeleton" />
                <div className="flex justify-between items-center pt-2">
                  <div className="h-5 w-20 skeleton" />
                  <div className="h-9 w-24 skeleton" />
                </div>
              </div>
            ))}
          </div>
        ) : filteredProducts.length > 0 ? (
          <div className="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5 lg:gap-6">
            {filteredProducts.map((product) => (
              <ProductCard
                key={product.id}
                product={product}
                onSelect={setSelectedProduct}
              />
            ))}
          </div>
        ) : (
          /* Empty State */
          <div className="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-12 text-center max-w-lg mx-auto shadow-sm my-6 sm:my-8 space-y-4">
            <div className="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto text-emerald-600">
              <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="1.5"
                  d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
            </div>
            <h3 className="text-lg font-bold text-[#0F172A]">
              Tidak Ada Produk yang Sesuai
            </h3>
            <p className="text-sm text-slate-500 leading-relaxed">
              Kami tidak dapat menemukan produk untuk kata kunci atau filter yang Anda pilih. Silakan coba kata kunci lain atau reset filter.
            </p>
            <button
              type="button"
              onClick={handleResetFilters}
              className="px-5 py-2.5 min-h-[44px] rounded-xl bg-[#047857] text-white font-semibold text-sm hover:bg-emerald-800 transition-colors shadow-sm cursor-pointer"
            >
              Tampilkan Semua Produk
            </button>
          </div>
        )}
      </main>

      {/* Floating Mobile Cart Bar */}
      {totalCartItems > 0 && (
        <div className="md:hidden fixed bottom-0 inset-x-0 z-30 p-3 pb-safe bg-gradient-to-t from-white via-white/95 to-transparent pointer-events-none">
          <Link
            href="/cart"
            className="pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-[#047857] hover:bg-emerald-800 text-white shadow-xl border border-emerald-500/40"
          >
            <div className="flex items-center gap-2.5">
              <span className="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-amber-400 text-slate-950 font-black text-xs">
                {totalCartItems}
              </span>
              <div>
                <span className="text-[11px] text-emerald-100 block leading-none">
                  Keranjang Belanja
                </span>
                <span className="text-sm font-black">
                  {formatRupiah(totalCartPrice)}
                </span>
              </div>
            </div>
            <span className="text-xs font-bold bg-white/15 px-3 py-1.5 rounded-xl">
              Checkout WA →
            </span>
          </Link>
        </div>
      )}

      {/* Product Detail Popup / Modal Overlay */}
      <ProductDetailModal
        key={selectedProduct?.id ?? "none"}
        product={selectedProduct}
        isOpen={!!selectedProduct}
        onClose={() => setSelectedProduct(null)}
      />
    </div>
  );
}
