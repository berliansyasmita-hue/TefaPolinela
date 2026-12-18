"use client";

import React, { useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { useParams } from "next/navigation";
import { Navbar } from "@/components/Navbar";
import { Product, Tenant } from "@/types";
import { MOCK_PRODUCTS } from "@/lib/mockData";
import api from "@/lib/axios";
import { useCartStore } from "@/store/cartStore";
import { formatRupiah, getWhatsAppUrl } from "@/lib/whatsapp";
import { useToast } from "@/components/ToastContext";

const FALLBACK_TENANT: Tenant = {
  id: 0,
  name: "TEFA Polinela",
  slug: "tefa-polinela",
  whatsapp_number: "6281234567890",
};

export default function ProductDetailPage() {
  const params = useParams<{ slug: string }>();
  const slug = params?.slug;

  const [product, setProduct] = useState<Product | null>(null);
  const [loading, setLoading] = useState(true);
  const [quantity, setQuantity] = useState(1);

  const addToCart = useCartStore((state) => state.addToCart);
  const customerInfo = useCartStore((state) => state.customerInfo);
  const { showToast } = useToast();

  useEffect(() => {
    if (!slug) return;
    let active = true;

    async function loadProduct() {
      setLoading(true);
      try {
        const res = await api.get(`/products/${slug}`);
        if (active && res.data?.data) {
          setProduct(res.data.data);
          setLoading(false);
          return;
        }
      } catch {
        // Fallback to local mock products
      }

      if (active) {
        const found = MOCK_PRODUCTS.find((p) => p.slug === slug) ?? null;
        setProduct(found);
        setLoading(false);
      }
    }

    loadProduct();
    return () => {
      active = false;
    };
  }, [slug]);

  const handleAddToCart = () => {
    if (!product || product.stock <= 0 || product.is_available === false) return;
    const { addedQty, capped } = addToCart(product, quantity);
    if (addedQty === 0) {
      showToast(
        `Stok "${product.name}" di keranjang sudah maksimal (${product.stock}).`,
        "warning",
        { label: "Keranjang", href: "/cart" }
      );
      return;
    }
    showToast(
      capped
        ? `Ditambahkan ke keranjang (maksimal stok ${product.stock}).`
        : `${addedQty} ${product.unit || "unit"} "${product.name}" masuk keranjang.`,
      "success",
      { label: "Checkout", href: "/cart" }
    );
  };

  const handleOrderWhatsApp = () => {
    if (!product) return;
    const tenant = product.tenant ?? FALLBACK_TENANT;
    const url = getWhatsAppUrl(
      tenant,
      [{ product, quantity }],
      customerInfo.customerName ? customerInfo : undefined
    );
    window.open(url, "_blank", "noopener,noreferrer");
  };

  const handleShare = async () => {
    if (!product) return;
    const shareUrl = window.location.href;
    try {
      if (navigator.share) {
        await navigator.share({
          title: `${product.name} - TEFA Polinela Store`,
          text: `Produk praktek kampus: ${product.name} (${formatRupiah(product.price)})`,
          url: shareUrl,
        });
        return;
      }
      await navigator.clipboard.writeText(shareUrl);
      showToast("Link produk disalin! Siap dibagikan ke WhatsApp.", "success");
    } catch {
      showToast("Gagal menyalin link.", "warning");
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-[#F8FAFC]">
      <Navbar />

      <main id="main-content" className="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        {/* Breadcrumb */}
        <nav className="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-500 mb-6">
          <Link href="/" className="hover:text-emerald-700 transition-colors">
            Beranda
          </Link>
          <span>/</span>
          <Link href="/#katalog" className="hover:text-emerald-700 transition-colors">
            Katalog
          </Link>
          <span>/</span>
          <span className="font-bold text-slate-900 truncate max-w-[240px]">
            {product?.name || "Detail Produk"}
          </span>
        </nav>

        {loading ? (
          <div className="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
            <div className="aspect-square skeleton" />
            <div className="space-y-4">
              <div className="h-6 w-1/3 skeleton" />
              <div className="h-9 w-3/4 skeleton" />
              <div className="h-8 w-1/2 skeleton" />
              <div className="h-28 w-full skeleton" />
            </div>
          </div>
        ) : !product ? (
          <div className="bg-white rounded-3xl border border-slate-200 p-8 sm:p-14 text-center max-w-lg mx-auto space-y-4 shadow-sm">
            <h1 className="text-xl font-black text-slate-900">Produk Tidak Ditemukan</h1>
            <p className="text-sm text-slate-500">
              Produk praktek yang Anda cari mungkin sudah habis atau tautannya berubah.
            </p>
            <Link
              href="/#katalog"
              className="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#047857] text-white font-bold text-sm hover:bg-emerald-800"
            >
              ← Kembali ke Katalog
            </Link>
          </div>
        ) : (
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 md:grid-cols-12">
            {/* Product Image */}
            <div className="md:col-span-5 relative aspect-square md:aspect-auto md:min-h-[420px] bg-slate-100">
              {product.image_url ? (
                <Image
                  src={product.image_url}
                  alt={product.name}
                  fill
                  sizes="(max-width: 768px) 100vw, 45vw"
                  className="object-cover"
                  priority
                />
              ) : (
                <div className="w-full h-full flex items-center justify-center text-slate-400 text-sm">
                  TEFA Polinela Store
                </div>
              )}
            </div>

            {/* Product Details */}
            <div className="md:col-span-7 p-5 sm:p-8 flex flex-col justify-between space-y-6">
              <div className="space-y-4">
                <div className="flex flex-wrap items-center gap-2">
                  {product.tenant && (
                    <span className="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#047857] text-white">
                      {product.tenant.name}
                    </span>
                  )}
                  {product.category && (
                    <span className="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                      {product.category.name}
                    </span>
                  )}
                </div>

                <h1 className="text-2xl sm:text-3xl font-black text-slate-900 leading-tight">
                  {product.name}
                </h1>

                <div className="flex items-baseline gap-2 pb-4 border-b border-slate-100">
                  <span className="text-3xl font-black text-emerald-800">
                    {product.price_formatted || formatRupiah(product.price)}
                  </span>
                  <span className="text-sm text-slate-500 font-medium">
                    / {product.unit || "unit"}
                  </span>
                </div>

                <div className="flex items-center justify-between text-xs sm:text-sm">
                  <span className="text-slate-500 font-medium">Ketersediaan Stok:</span>
                  {product.stock <= 0 || product.is_available === false ? (
                    <span className="font-bold text-red-600 bg-red-50 px-3 py-1 rounded-full border border-red-200">
                      Stok Habis
                    </span>
                  ) : (
                    <span className="font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                      Tersedia ({product.stock} {product.unit || "unit"})
                    </span>
                  )}
                </div>

                <div className="space-y-1.5">
                  <h2 className="text-xs font-bold uppercase tracking-wider text-slate-400">
                    Deskripsi Produk Praktek
                  </h2>
                  <p className="text-sm text-slate-600 leading-relaxed">
                    {product.description ||
                      "Produk unggulan hasil praktikum dan riset terapan mahasiswa serta dosen Teaching Factory (TEFA) Politeknik Negeri Lampung."}
                  </p>
                </div>

                {product.stock > 0 && product.is_available !== false && (
                  <div className="flex items-center justify-between bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                    <span className="text-xs sm:text-sm font-bold text-slate-700">
                      Jumlah Pesanan:
                    </span>
                    <div className="flex items-center gap-3">
                      <div className="inline-flex items-center border border-slate-300 bg-white rounded-xl overflow-hidden">
                        <button
                          type="button"
                          onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                          disabled={quantity <= 1}
                          className="w-11 h-11 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-30 cursor-pointer"
                          aria-label="Kurangi kuantitas"
                        >
                          −
                        </button>
                        <span className="w-10 text-center font-bold text-sm text-slate-900">
                          {quantity}
                        </span>
                        <button
                          type="button"
                          onClick={() => setQuantity((q) => Math.min(product.stock, q + 1))}
                          disabled={quantity >= product.stock}
                          className="w-11 h-11 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-30 cursor-pointer"
                          aria-label="Tambah kuantitas"
                        >
                          +
                        </button>
                      </div>
                      <div className="text-right">
                        <span className="text-[10px] text-slate-500 block">Subtotal</span>
                        <span className="text-sm sm:text-base font-black text-emerald-800">
                          {formatRupiah(product.price * quantity)}
                        </span>
                      </div>
                    </div>
                  </div>
                )}
              </div>

              <div className="space-y-2.5 pt-2 border-t border-slate-100">
                <button
                  type="button"
                  onClick={handleOrderWhatsApp}
                  disabled={product.stock <= 0 || product.is_available === false}
                  className="w-full min-h-[48px] inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-white font-bold text-sm sm:text-base bg-[#25D366] hover:bg-[#20bd5a] shadow-md transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                >
                  <span>Pesan Langsung via WhatsApp</span>
                </button>

                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={handleAddToCart}
                    disabled={product.stock <= 0 || product.is_available === false}
                    className="flex-1 min-h-[44px] py-2.5 px-4 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-600 text-emerald-800 hover:text-white font-bold text-xs sm:text-sm transition-colors cursor-pointer disabled:opacity-40"
                  >
                    + Tambah ke Keranjang
                  </button>

                  <button
                    type="button"
                    onClick={handleShare}
                    className="min-h-[44px] px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs sm:text-sm cursor-pointer"
                  >
                    Salin Link Produk
                  </button>
                </div>
              </div>
            </div>
          </div>
        )}
      </main>
    </div>
  );
}
