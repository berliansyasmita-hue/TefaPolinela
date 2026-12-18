"use client";

import React, { useState, useRef } from "react";
import Image from "next/image";
import Link from "next/link";
import { useCartStore } from "@/store/cartStore";
import { CartItem, TenantCartGroup } from "@/types";
import { formatRupiah, getWhatsAppUrl } from "@/lib/whatsapp";
import { useFocusTrap } from "@/lib/useFocusTrap";

interface CartDrawerProps {
  isOpen: boolean;
  onClose: () => void;
}

export const CartDrawer: React.FC<CartDrawerProps> = ({ isOpen, onClose }) => {
  const [confirmClear, setConfirmClear] = useState(false);
  const drawerRef = useRef<HTMLDivElement>(null);

  const items = useCartStore((state) => state.items);
  const customerInfo = useCartStore((state) => state.customerInfo);
  const updateQuantity = useCartStore((state) => state.updateQuantity);
  const removeFromCart = useCartStore((state) => state.removeFromCart);
  const clearCart = useCartStore((state) => state.clearCart);
  const getTenantGroups = useCartStore((state) => state.getTenantGroups);
  const getTotalPrice = useCartStore((state) => state.getTotalPrice());
  const getTotalItems = useCartStore((state) => state.getTotalItems());

  useFocusTrap(isOpen, drawerRef, onClose);

  const tenantGroups = getTenantGroups();
  const totalItems = getTotalItems;
  const totalPrice = getTotalPrice;
  const formattedTotalPrice = formatRupiah(totalPrice);

  const handleCheckoutTenant = (group: TenantCartGroup) => {
    const waUrl = getWhatsAppUrl(
      group.tenant,
      group.items,
      customerInfo.customerName ? customerInfo : undefined
    );
    window.open(waUrl, "_blank", "noopener,noreferrer");
  };

  if (!isOpen) return null;

  return (
    <div
      className="fixed inset-0 z-50 overflow-hidden"
      role="dialog"
      aria-modal="true"
      aria-labelledby="cart-drawer-title"
    >
      {/* Backdrop */}
      <div
        className="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity duration-300 animate-fade-in"
        onClick={onClose}
        aria-hidden="true"
      />

      {/* Drawer Container */}
      <div className="fixed inset-y-0 right-0 max-w-full flex pl-6 sm:pl-10">
        <div
          ref={drawerRef}
          className="w-screen max-w-md sm:max-w-lg bg-white shadow-2xl flex flex-col animate-slide-in-right"
        >
          {/* Header */}
          <div className="flex items-center justify-between px-5 py-4 sm:px-6 bg-[#047857] text-white shadow-md">
            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center">
                <svg className="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
              </div>
              <div>
                <h2 id="cart-drawer-title" className="text-base sm:text-lg font-bold leading-tight">
                  Keranjang Belanja
                </h2>
                <p className="text-xs text-emerald-100">
                  {totalItems > 0 ? `${totalItems} item dipilih` : "Belum ada item"}
                </p>
              </div>
            </div>

            <button
              type="button"
              onClick={onClose}
              className="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-emerald-100 hover:text-white hover:bg-emerald-800 transition-colors cursor-pointer"
              aria-label="Tutup keranjang"
            >
              <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          {/* Drawer Content */}
          <div className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-5">
            {items.length === 0 ? (
              <div className="h-full flex flex-col items-center justify-center text-center py-12 space-y-4">
                <div className="w-20 h-20 rounded-3xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-inner">
                  <svg className="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                  </svg>
                </div>
                <div className="space-y-1">
                  <h3 className="font-bold text-slate-800 text-base sm:text-lg">
                    Keranjang Anda Kosong
                  </h3>
                  <p className="text-xs sm:text-sm text-slate-500 max-w-xs">
                    Pilih produk olahan pangan dan agriteknologi berkualitas dari unit prodi TEFA Polinela.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => {
                    onClose();
                    const el = document.getElementById("katalog");
                    if (el) el.scrollIntoView({ behavior: "smooth" });
                  }}
                  className="px-5 py-3 min-h-[44px] rounded-xl bg-[#047857] text-white font-bold text-xs sm:text-sm hover:bg-emerald-800 transition-colors shadow-md cursor-pointer"
                >
                  Mulai Belanja di Katalog
                </button>
              </div>
            ) : (
              <div className="space-y-6">
                {/* Info Note */}
                <div className="bg-amber-50 border border-amber-200/80 rounded-xl p-3 text-xs text-amber-900 flex items-start gap-2.5">
                  <svg className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <p>
                    Pesanan dikelompokkan per <strong>Unit Prodi</strong>. Buka <strong>Halaman Checkout</strong> jika ingin mengisi nama &amp; metode pengambilan kampus sebelum mengirim ke WhatsApp.
                  </p>
                </div>

                {/* Tenant Groups */}
                {tenantGroups.map((group) => (
                  <div
                    key={group.tenant.id}
                    className="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/60 shadow-xs"
                  >
                    <div className="bg-emerald-50/80 border-b border-emerald-100 px-4 py-2.5 flex items-center justify-between">
                      <div className="flex items-center gap-2">
                        <svg className="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                          <path strokeLinecap="round" strokeLinejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span className="text-xs sm:text-sm font-bold text-emerald-950">
                          {group.tenant.name}
                        </span>
                      </div>
                      <span className="text-[11px] font-semibold text-emerald-800 bg-white px-2 py-0.5 rounded-md border border-emerald-200">
                        {group.items.length} jenis
                      </span>
                    </div>

                    {/* Items List */}
                    <div className="p-3 sm:p-4 space-y-3 bg-white divide-y divide-slate-100">
                      {group.items.map((item: CartItem) => {
                        const subtotal = item.product.price * item.quantity;
                        return (
                          <div
                            key={item.product.id}
                            className="pt-3 first:pt-0 flex gap-3 items-center justify-between"
                          >
                            <div className="relative w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shrink-0">
                              {item.product.image_url ? (
                                <Image
                                  src={item.product.image_url}
                                  alt={item.product.name}
                                  fill
                                  className="object-cover"
                                />
                              ) : (
                                <div className="w-full h-full flex items-center justify-center text-slate-400 text-xs">
                                  TEFA
                                </div>
                              )}
                            </div>

                            <div className="flex-1 min-w-0 pr-1">
                              <h4 className="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                {item.product.name}
                              </h4>
                              <p className="text-[11px] text-slate-500">
                                {formatRupiah(item.product.price)} / {item.product.unit || "unit"}
                              </p>

                              {/* Quantity Stepper with safe spacing from delete button */}
                              <div className="flex items-center gap-3 mt-1.5">
                                <div className="flex items-center border border-slate-300 rounded-lg overflow-hidden bg-white shadow-xs">
                                  <button
                                    type="button"
                                    onClick={() => updateQuantity(item.product.id, item.quantity - 1)}
                                    className="w-9 h-9 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors text-sm font-bold cursor-pointer"
                                    aria-label={`Kurangi jumlah ${item.product.name}`}
                                  >
                                    −
                                  </button>
                                  <span className="w-8 text-center text-xs font-bold text-slate-900">
                                    {item.quantity}
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() => updateQuantity(item.product.id, item.quantity + 1)}
                                    disabled={item.quantity >= item.product.stock}
                                    className="w-9 h-9 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors text-sm font-bold disabled:opacity-40 cursor-pointer"
                                    aria-label={`Tambah jumlah ${item.product.name}`}
                                  >
                                    +
                                  </button>
                                </div>

                                <button
                                  type="button"
                                  onClick={() => removeFromCart(item.product.id)}
                                  className="min-w-[36px] min-h-[36px] flex items-center justify-center rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                                  aria-label={`Hapus ${item.product.name} dari keranjang`}
                                  title="Hapus dari keranjang"
                                >
                                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                  </svg>
                                </button>
                              </div>
                            </div>

                            <div className="text-right shrink-0">
                              <span className="text-xs sm:text-sm font-extrabold text-emerald-800">
                                {formatRupiah(subtotal)}
                              </span>
                            </div>
                          </div>
                        );
                      })}
                    </div>

                    {/* Tenant Checkout Footer */}
                    <div className="bg-slate-50 px-4 py-3 border-t border-slate-200/80 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
                      <div>
                        <span className="text-[10px] uppercase font-bold text-slate-400 block">
                          Subtotal {group.tenant.name}
                        </span>
                        <span className="text-sm font-black text-slate-900">
                          {formatRupiah(group.totalPrice)}
                        </span>
                      </div>

                      <button
                        type="button"
                        onClick={() => handleCheckoutTenant(group)}
                        className="min-h-[42px] inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white text-xs font-bold shadow-md shadow-emerald-900/10 transition-all cursor-pointer"
                      >
                        <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                          <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z" />
                        </svg>
                        <span>Pesan ke {group.tenant.name.replace("TEFA ", "")}</span>
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Footer Bar */}
          {items.length > 0 && (
            <div className="border-t border-slate-200 p-4 sm:p-5 bg-white space-y-3 shadow-lg">
              <div className="flex items-center justify-between gap-2">
                <div>
                  <span className="text-xs text-slate-500 block">Total Seluruh Pesanan:</span>
                  <span className="text-lg sm:text-xl font-black text-emerald-900">
                    {formattedTotalPrice}
                  </span>
                </div>

                {confirmClear ? (
                  <div className="flex items-center gap-1.5">
                    <button
                      type="button"
                      onClick={() => {
                        clearCart();
                        setConfirmClear(false);
                      }}
                      className="px-2.5 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold cursor-pointer"
                    >
                      Ya, Kosongkan
                    </button>
                    <button
                      type="button"
                      onClick={() => setConfirmClear(false)}
                      className="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                      Batal
                    </button>
                  </div>
                ) : (
                  <button
                    type="button"
                    onClick={() => setConfirmClear(true)}
                    className="text-xs font-semibold text-red-600 hover:text-red-700 underline cursor-pointer py-1.5 px-2"
                  >
                    Kosongkan Keranjang
                  </button>
                )}
              </div>

              <div className="grid grid-cols-2 gap-2 pt-1">
                <button
                  type="button"
                  onClick={onClose}
                  className="w-full min-h-[44px] py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs sm:text-sm font-bold hover:bg-slate-50 transition-colors text-center cursor-pointer"
                >
                  Lanjut Belanja
                </button>
                <Link
                  href="/cart"
                  onClick={onClose}
                  className="w-full min-h-[44px] py-2.5 rounded-xl bg-[#047857] text-white text-xs sm:text-sm font-bold hover:bg-emerald-800 transition-colors text-center shadow-md flex items-center justify-center gap-1.5"
                >
                  <span>Halaman Checkout</span>
                  <span>→</span>
                </Link>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
