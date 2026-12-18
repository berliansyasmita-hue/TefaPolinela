"use client";

import React, { useState } from "react";
import Image from "next/image";
import { Product } from "@/types";
import { useCartStore } from "@/store/cartStore";
import { formatRupiah } from "@/lib/whatsapp";
import { useToast } from "@/components/ToastContext";
import { useIsMounted } from "@/lib/useIsMounted";

interface ProductCardProps {
  product: Product;
  onSelect?: (product: Product) => void;
}

export const ProductCard: React.FC<ProductCardProps> = ({
  product,
  onSelect,
}) => {
  const [added, setAdded] = useState(false);
  const mounted = useIsMounted();
  const addToCart = useCartStore((state) => state.addToCart);
  const rawCartQty = useCartStore((state) => state.getItemQuantity(product.id));
  const { showToast } = useToast();

  const cartQty = mounted ? rawCartQty : 0;
  const formattedPrice = product.price_formatted || formatRupiah(product.price);
  const isOutOfStock = product.stock <= 0 || product.is_available === false;

  const handleOpenDetail = () => {
    onSelect?.(product);
  };

  const handleAddToCart = () => {
    if (isOutOfStock) return;
    const { addedQty, capped } = addToCart(product, 1);

    if (addedQty === 0) {
      showToast(
        `Stok "${product.name}" di keranjang sudah maksimal (${product.stock}).`,
        "warning",
        { label: "Lihat Keranjang", href: "/cart" }
      );
      return;
    }

    setAdded(true);
    setTimeout(() => setAdded(false), 1500);

    if (capped) {
      showToast(
        `"${product.name}" ditambahkan (mencapai batas stok ${product.stock}).`,
        "info",
        { label: "Keranjang", href: "/cart" }
      );
    } else {
      showToast(`"${product.name}" masuk keranjang.`, "success", {
        label: "Keranjang",
        href: "/cart",
      });
    }
  };

  return (
    <article className="group flex flex-col bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-emerald-400 transition-all duration-300 overflow-hidden relative transform hover:-translate-y-1">
      {/* Product Image Trigger */}
      <button
        type="button"
        onClick={handleOpenDetail}
        className="relative w-full aspect-square bg-slate-100 overflow-hidden text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-emerald-600"
        aria-label={`Lihat detail produk ${product.name}`}
      >
        {product.image_url ? (
          <Image
            src={product.image_url}
            alt={product.name}
            fill
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
            className="object-cover group-hover:scale-108 transition-transform duration-500 ease-out"
          />
        ) : (
          <div className="w-full h-full flex flex-col items-center justify-center text-slate-400 bg-gradient-to-br from-slate-50 to-slate-100">
            <svg
              className="w-12 h-12 text-slate-300 mb-1"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="1.5"
                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2 2v12a2 2 0 002 2z"
              />
            </svg>
            <span className="text-xs font-medium text-slate-400">TEFA Polinela</span>
          </div>
        )}

        {/* Top Badges */}
        <div className="absolute top-2.5 left-2.5 right-2.5 flex items-start justify-between gap-1.5 pointer-events-none">
          {product.tenant && (
            <span className="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-bold bg-[#047857]/95 text-white backdrop-blur-md shadow-xs border border-emerald-500/30 line-clamp-1">
              {product.tenant.name}
            </span>
          )}

          <span
            className={`shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-extrabold shadow-xs ${
              isOutOfStock
                ? "bg-red-500 text-white"
                : "bg-[#F59E0B] text-slate-950"
            }`}
          >
            {isOutOfStock ? "Habis" : `Stok: ${product.stock}`}
          </span>
        </div>

        {/* Category Pill & Cart Qty Indicator */}
        <div className="absolute bottom-2 left-2.5 right-2.5 flex items-center justify-between gap-1.5 pointer-events-none">
          {product.category && (
            <span className="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white/95 text-slate-700 backdrop-blur-sm shadow-xs border border-slate-200/60 truncate">
              {product.category.name}
            </span>
          )}

          {cartQty > 0 && (
            <span className="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-700 text-white shadow-xs">
              {cartQty} di keranjang
            </span>
          )}
        </div>

        {/* Subtle Quick Hover Prompt on Desktop */}
        <div className="absolute inset-0 bg-slate-900/20 opacity-0 group-hover:opacity-100 transition-opacity duration-200 hidden sm:flex items-center justify-center pointer-events-none">
          <span className="px-3.5 py-1.5 rounded-full bg-white/95 text-slate-800 text-xs font-semibold shadow-md backdrop-blur-sm flex items-center gap-1.5 transform scale-95 group-hover:scale-100 transition-transform">
            <svg className="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
              <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path strokeLinecap="round" strokeLinejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            Lihat Detail
          </span>
        </div>
      </button>

      {/* Content Body */}
      <div className="p-3 sm:p-4 flex flex-col flex-1 justify-between gap-2.5 sm:gap-3">
        <div className="space-y-1">
          <button
            type="button"
            onClick={handleOpenDetail}
            className="text-left w-full cursor-pointer"
          >
            <h3 className="font-bold text-[#0F172A] text-sm sm:text-base group-hover:text-emerald-700 transition-colors line-clamp-2 leading-snug">
              {product.name}
            </h3>
          </button>

          <p className="text-xs text-slate-500 line-clamp-2 leading-relaxed min-h-[32px] hidden sm:block">
            {product.description ||
              "Produk berkualitas karya pembelajaran dan riset mahasiswa TEFA Polinela."}
          </p>
        </div>

        {/* Price & Action Footer */}
        <div className="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
          <div className="min-w-0">
            <span className="text-[10px] text-slate-400 font-semibold block uppercase tracking-wider">
              Harga {product.unit ? `/ ${product.unit}` : ""}
            </span>
            <p className="text-sm sm:text-base lg:text-lg font-black text-emerald-800 tracking-tight truncate">
              {formattedPrice}
            </p>
          </div>

          {/* Quick Add to Cart Button (min 44x44 touch target on mobile) */}
          <button
            type="button"
            onClick={handleAddToCart}
            disabled={isOutOfStock}
            className={`min-w-[44px] min-h-[44px] sm:min-w-0 sm:min-h-[40px] px-3 py-2 rounded-xl border transition-all cursor-pointer flex items-center justify-center gap-1.5 text-xs font-bold shrink-0 ${
              added
                ? "bg-emerald-600 border-emerald-600 text-white"
                : "bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-600 hover:border-emerald-600 hover:text-white"
            } disabled:opacity-40 disabled:cursor-not-allowed`}
            title={isOutOfStock ? "Stok habis" : `Tambah ${product.name} ke keranjang`}
            aria-label={isOutOfStock ? `Stok ${product.name} habis` : `Tambah ${product.name} ke keranjang`}
          >
            {added ? (
              <>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                </svg>
                <span className="hidden sm:inline">Masuk!</span>
              </>
            ) : (
              <>
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2"
                    d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"
                  />
                </svg>
                <span className="hidden sm:inline">+Keranjang</span>
              </>
            )}
          </button>
        </div>
      </div>
    </article>
  );
};
