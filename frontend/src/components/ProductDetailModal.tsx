"use client";

import React, { useState, useRef } from "react";
import Image from "next/image";
import Link from "next/link";
import { Product, Tenant } from "@/types";
import { useCartStore } from "@/store/cartStore";
import { formatRupiah, getWhatsAppUrl } from "@/lib/whatsapp";
import { useFocusTrap } from "@/lib/useFocusTrap";
import { useToast } from "@/components/ToastContext";

interface ProductDetailModalProps {
  product: Product | null;
  isOpen: boolean;
  onClose: () => void;
}

const FALLBACK_TENANT: Tenant = {
  id: 0,
  name: "TEFA Polinela",
  slug: "tefa-polinela",
  whatsapp_number: "6281234567890",
};

export const ProductDetailModal: React.FC<ProductDetailModalProps> = ({
  product,
  isOpen,
  onClose,
}) => {
  const [quantity, setQuantity] = useState(1);
  const [added, setAdded] = useState(false);
  const dialogRef = useRef<HTMLDivElement>(null);

  const addToCart = useCartStore((state) => state.addToCart);
  const customerInfo = useCartStore((state) => state.customerInfo);
  const { showToast } = useToast();

  useFocusTrap(isOpen, dialogRef, onClose);

  if (!isOpen || !product) return null;

  const formattedUnitPrice = product.price_formatted || formatRupiah(product.price);
  const totalPrice = product.price * quantity;
  const formattedTotalPrice = formatRupiah(totalPrice);
  const isOutOfStock = product.stock <= 0 || product.is_available === false;
  const unitLabel = product.unit || "unit";

  const handleAddToCart = () => {
    if (isOutOfStock) return;
    const { addedQty, capped } = addToCart(product, quantity);

    if (addedQty === 0) {
      showToast(
        `Stok "${product.name}" di keranjang sudah maksimal (${product.stock}).`,
        "warning",
        { label: "Keranjang", href: "/cart" }
      );
      return;
    }

    setAdded(true);
    setTimeout(() => setAdded(false), 2000);
    showToast(
      capped
        ? `Ditambahkan ke keranjang (maksimal stok ${product.stock} ${unitLabel}).`
        : `${addedQty} ${unitLabel} "${product.name}" masuk keranjang.`,
      "success",
      { label: "Keranjang", href: "/cart" }
    );
  };

  const handleOrderWhatsApp = () => {
    const tenant = product.tenant ?? FALLBACK_TENANT;
    const waUrl = getWhatsAppUrl(
      tenant,
      [{ product, quantity }],
      customerInfo.customerName ? customerInfo : undefined
    );
    window.open(waUrl, "_blank", "noopener,noreferrer");
  };

  const handleShareLink = async () => {
    const shareUrl = `${window.location.origin}/product/${product.slug}`;
    try {
      if (navigator.share) {
        await navigator.share({
          title: `${product.name} - TEFA Polinela Store`,
          text: `Cek produk praktek kampus "${product.name}" (${formattedUnitPrice}) di TEFA Polinela Store:`,
          url: shareUrl,
        });
        return;
      }
      await navigator.clipboard.writeText(shareUrl);
      showToast("Link produk disalin! Siap dibagikan ke WhatsApp.", "success");
    } catch {
      showToast("Gagal menyalin link produk.", "warning");
    }
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 overflow-y-auto animate-fade-in"
      role="dialog"
      aria-modal="true"
      aria-labelledby="modal-product-title"
    >
      {/* Backdrop */}
      <div
        className="fixed inset-0 bg-slate-950/70 backdrop-blur-md transition-opacity duration-300"
        onClick={onClose}
        aria-hidden="true"
      />

      {/* Modal Dialog Card (Strict Light Mode for Consistent Contrast) */}
      <div
        ref={dialogRef}
        className="relative w-full max-w-3xl bg-white text-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden z-10 my-auto flex flex-col md:flex-row max-h-[90dvh] animate-scale-up"
        onClick={(e) => e.stopPropagation()}
      >
        {/* Close Button */}
        <button
          type="button"
          onClick={onClose}
          className="absolute top-3 right-3 z-30 w-11 h-11 rounded-full bg-slate-900/70 hover:bg-slate-900 text-white flex items-center justify-center backdrop-blur-md transition-transform hover:scale-105 active:scale-95 shadow-md cursor-pointer"
          aria-label="Tutup detail produk"
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>

        {/* Visual Produk */}
        <div className="relative w-full md:w-5/12 bg-slate-100 shrink-0 h-48 sm:h-64 md:h-auto md:min-h-full overflow-hidden">
          {product.image_url ? (
            <Image
              src={product.image_url}
              alt={product.name}
              fill
              sizes="(max-width: 768px) 100vw, 400px"
              className="object-cover"
              priority
            />
          ) : (
            <div className="w-full h-full flex flex-col items-center justify-center text-slate-400 p-6 text-center">
              <svg className="w-12 h-12 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="1.5">
                <path strokeLinecap="round" strokeLinejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
              <span className="text-xs font-semibold text-slate-500">TEFA Polinela Store</span>
            </div>
          )}

          {/* Badges Over Image */}
          <div className="absolute top-2.5 left-2.5 right-14 flex flex-wrap gap-1.5 pointer-events-none">
            {product.tenant && (
              <span className="px-2 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-bold bg-[#047857]/95 text-white backdrop-blur-md shadow-md border border-emerald-400/30">
                {product.tenant.name}
              </span>
            )}
            {product.category && (
              <span className="px-2 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-semibold bg-white/95 text-slate-800 backdrop-blur-md shadow-sm border border-slate-200">
                {product.category.name}
              </span>
            )}
          </div>
        </div>

        {/* Konten Detail & Pemesanan */}
        <div className="p-4 sm:p-6 lg:p-7 flex flex-col flex-1 justify-between overflow-y-auto space-y-3 sm:space-y-4">
          <div className="space-y-2.5 sm:space-y-3">
            <div>
              <div className="flex flex-wrap items-center gap-2 mb-1 pr-10">
                <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                  <svg className="w-3 h-3 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                  </svg>
                  Produk Terverifikasi TEFA
                </span>
                {product.tenant && (
                  <span className="text-[11px] sm:text-xs text-slate-500 font-medium">
                    {product.tenant.name}
                  </span>
                )}
              </div>
              <h2
                id="modal-product-title"
                className="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-tight"
              >
                {product.name}
              </h2>
            </div>

            {/* Price Box */}
            <div className="flex items-baseline gap-2 pb-3 border-b border-slate-100">
              <span className="text-2xl sm:text-3xl font-black text-emerald-800 tracking-tight">
                {formattedUnitPrice}
              </span>
              <span className="text-xs text-slate-500 font-medium">/ {unitLabel}</span>
            </div>

            {/* Status Ketersediaan */}
            <div className="flex items-center justify-between text-xs py-1">
              <span className="text-slate-500 font-medium">Status Stok:</span>
              {isOutOfStock ? (
                <span className="inline-flex items-center gap-1.5 font-bold text-red-600 bg-red-50 px-2.5 py-1 rounded-full border border-red-200">
                  <span className="w-2 h-2 rounded-full bg-red-500" />
                  Stok Habis
                </span>
              ) : (
                <span className="inline-flex items-center gap-1.5 font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                  <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                  Tersedia ({product.stock} {unitLabel} siap pesan)
                </span>
              )}
            </div>

            {/* Deskripsi Lengkap */}
            <div className="space-y-1.5">
              <h4 className="text-xs font-bold uppercase tracking-wider text-slate-400">
                Deskripsi Produk
              </h4>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed max-h-40 overflow-y-auto pr-1">
                {product.description ||
                  "Produk unggulan hasil praktikum dan riset terapan inovatif mahasiswa serta dosen Teaching Factory (TEFA) Politeknik Negeri Lampung. Terjamin higienis, berkualitas prima, dan diproses dengan standar industri profesional."}
              </p>
            </div>

            {/* Quantity Selector (44x44 touch targets) */}
            {!isOutOfStock && (
              <div className="pt-2 flex items-center justify-between bg-slate-50 p-3 rounded-2xl border border-slate-200/70">
                <span className="text-xs font-bold text-slate-700">
                  Atur Jumlah:
                </span>
                <div className="flex items-center gap-3">
                  <div className="inline-flex items-center border border-slate-300 bg-white rounded-xl overflow-hidden shadow-xs">
                    <button
                      type="button"
                      onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                      disabled={quantity <= 1}
                      className="w-11 h-11 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-30 disabled:hover:bg-transparent cursor-pointer"
                      aria-label="Kurangi kuantitas"
                    >
                      −
                    </button>
                    <span className="w-10 text-center font-bold text-sm text-slate-900">
                      {quantity}
                    </span>
                    <button
                      type="button"
                      onClick={() =>
                        setQuantity((q) => Math.min(product.stock, q + 1))
                      }
                      disabled={quantity >= product.stock}
                      className="w-11 h-11 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-30 disabled:hover:bg-transparent cursor-pointer"
                      aria-label="Tambah kuantitas"
                    >
                      +
                    </button>
                  </div>
                  <div className="text-right">
                    <span className="text-[10px] text-slate-500 block font-medium">Subtotal</span>
                    <span className="text-sm font-extrabold text-emerald-800">
                      {formattedTotalPrice}
                    </span>
                  </div>
                </div>
              </div>
            )}
          </div>

          {/* Action Buttons Section */}
          <div className="pt-3 border-t border-slate-100 space-y-2.5">
            <button
              type="button"
              onClick={handleOrderWhatsApp}
              disabled={isOutOfStock}
              className="w-full min-h-[46px] inline-flex items-center justify-center gap-2.5 px-6 py-3 rounded-xl text-white font-bold text-sm sm:text-base bg-[#25D366] hover:bg-[#20bd5a] shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed select-none active:scale-[0.99]"
            >
              <svg className="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24">
                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.174.086.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.086s1.011.477 1.184.564.289.13.332.202c.045.072.045.42-.099.825zm-3.392-12.416c-5.514 0-10 4.486-10 10 0 1.956.564 3.782 1.543 5.334l-1.636 5.981 6.166-1.618c1.488.875 3.226 1.378 5.083 1.378 5.514 0 10-4.486 10-10s-4.486-10-10-10z" />
              </svg>
              <span>Pesan Sekarang via WhatsApp</span>
              <span className="text-xs font-semibold text-emerald-100 hidden sm:inline">
                • {formattedTotalPrice}
              </span>
            </button>

            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={handleAddToCart}
                disabled={isOutOfStock}
                className={`flex-1 min-h-[44px] py-2.5 px-4 rounded-xl border text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed ${
                  added
                    ? "bg-emerald-600 border-emerald-600 text-white"
                    : "bg-slate-50 border-slate-200 text-slate-700 hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-700"
                }`}
              >
                {added ? (
                  <>
                    <svg className="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Masuk Keranjang!</span>
                  </>
                ) : (
                  <>
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>+ Keranjang</span>
                  </>
                )}
              </button>

              <button
                type="button"
                onClick={handleShareLink}
                className="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                title="Salin link produk untuk dibagikan"
                aria-label="Bagikan link produk"
              >
                <svg className="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                </svg>
                <span className="hidden sm:inline">Bagikan</span>
              </button>

              <Link
                href={`/product/${product.slug}`}
                onClick={onClose}
                className="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center"
                title="Buka halaman penuh produk"
              >
                Halaman ↗
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
