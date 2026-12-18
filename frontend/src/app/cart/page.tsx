"use client";

import React, { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Navbar } from "@/components/Navbar";
import { useCartStore } from "@/store/cartStore";
import { CartItem, TenantCartGroup } from "@/types";
import { formatRupiah, generateWhatsAppMessage, getWhatsAppUrl } from "@/lib/whatsapp";
import { useToast } from "@/components/ToastContext";
import { useIsMounted } from "@/lib/useIsMounted";

const DELIVERY_METHODS = [
  "Ambil di Unit TEFA (Kampus Polinela)",
  "Antar Area Kampus Polinela",
  "Kirim Kurir / Ojek Online (Bandar Lampung)",
];

export default function CartPage() {
  const mounted = useIsMounted();
  const [confirmClear, setConfirmClear] = useState(false);

  const items = useCartStore((state) => state.items);
  const customerInfo = useCartStore((state) => state.customerInfo);
  const setCustomerInfo = useCartStore((state) => state.setCustomerInfo);
  const updateQuantity = useCartStore((state) => state.updateQuantity);
  const removeFromCart = useCartStore((state) => state.removeFromCart);
  const clearCart = useCartStore((state) => state.clearCart);
  const getTenantGroups = useCartStore((state) => state.getTenantGroups);
  const getTotalPrice = useCartStore((state) => state.getTotalPrice);
  const getTotalItems = useCartStore((state) => state.getTotalItems);
  const { showToast } = useToast();

  const tenantGroups = mounted ? getTenantGroups() : [];
  const totalItems = mounted ? getTotalItems() : 0;
  const totalPrice = mounted ? getTotalPrice() : 0;

  const activeCustomerInfo = customerInfo.customerName?.trim()
    ? customerInfo
    : {
        ...customerInfo,
        customerName: "",
      };

  const handleCheckoutTenant = (group: TenantCartGroup) => {
    const waUrl = getWhatsAppUrl(group.tenant, group.items, activeCustomerInfo);
    window.open(waUrl, "_blank", "noopener,noreferrer");
  };

  const handleCopyOrder = async (group: TenantCartGroup) => {
    const message = generateWhatsAppMessage(group.tenant, group.items, activeCustomerInfo);
    try {
      await navigator.clipboard.writeText(message);
      showToast(`Ringkasan pesanan untuk ${group.tenant.name} disalin!`, "success");
    } catch {
      showToast("Gagal menyalin ringkasan pesanan.", "warning");
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-[#F8FAFC]">
      <Navbar />

      <main id="main-content" className="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        {/* Breadcrumb Navigation */}
        <nav className="flex items-center gap-2 text-xs sm:text-sm text-slate-500 mb-6">
          <Link href="/" className="hover:text-emerald-700 transition-colors">
            Beranda
          </Link>
          <span>/</span>
          <Link href="/#katalog" className="hover:text-emerald-700 transition-colors">
            Katalog
          </Link>
          <span>/</span>
          <span className="font-bold text-slate-900">Keranjang Belanja</span>
        </nav>

        {/* Page Title */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 pb-4 border-b border-slate-200">
          <div>
            <h1 className="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
              <svg className="w-7 h-7 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>Keranjang Belanja Anda</span>
            </h1>
            <p className="text-sm text-slate-500 mt-1">
              {totalItems > 0
                ? `Terdapat ${totalItems} produk dari ${tenantGroups.length} Unit Prodi TEFA.`
                : "Keranjang belanja saat ini masih kosong."}
            </p>
          </div>

          {totalItems > 0 && (
            <div className="flex flex-wrap items-center gap-3">
              <Link
                href="/#katalog"
                className="min-h-[42px] inline-flex items-center px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-colors"
              >
                + Tambah Produk Lain
              </Link>
              {confirmClear ? (
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => {
                      clearCart();
                      setConfirmClear(false);
                      showToast("Keranjang telah dikosongkan.", "info");
                    }}
                    className="min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-white bg-red-600 hover:bg-red-700 cursor-pointer"
                  >
                    Ya, Kosongkan
                  </button>
                  <button
                    type="button"
                    onClick={() => setConfirmClear(false)}
                    className="min-h-[42px] px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 cursor-pointer"
                  >
                    Batal
                  </button>
                </div>
              ) : (
                <button
                  type="button"
                  onClick={() => setConfirmClear(true)}
                  className="min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors cursor-pointer"
                >
                  Kosongkan
                </button>
              )}
            </div>
          )}
        </div>

        {/* Content */}
        {!mounted || items.length === 0 ? (
          <div className="bg-white rounded-3xl border border-slate-200 p-8 sm:p-16 text-center max-w-xl mx-auto shadow-sm my-8 space-y-5">
            <div className="w-20 h-20 rounded-3xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto shadow-inner">
              <svg className="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
              </svg>
            </div>
            <div className="space-y-2">
              <h2 className="text-xl font-bold text-slate-900">
                Keranjang Belanja Masih Kosong
              </h2>
              <p className="text-sm text-slate-500 leading-relaxed">
                Anda belum memilih produk apapun. Silakan kunjungi katalog untuk melihat produk inovasi dan olahan pangan mahasiswa TEFA Polinela.
              </p>
            </div>
            <Link
              href="/#katalog"
              className="inline-flex items-center gap-2 px-6 py-3 min-h-[46px] rounded-xl bg-[#047857] text-white font-bold text-sm hover:bg-emerald-800 transition-colors shadow-md"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
              <span>Jelajahi Katalog Produk Sekarang</span>
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            {/* Left Col: Tenant Cart Groups */}
            <div className="lg:col-span-2 space-y-6">
              {tenantGroups.map((group) => (
                <div
                  key={group.tenant.id}
                  className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
                >
                  {/* Group Header */}
                  <div className="bg-emerald-50/90 border-b border-emerald-100 px-5 py-3.5 flex items-center justify-between">
                    <div className="flex items-center gap-2.5">
                      <div className="w-7 h-7 rounded-lg bg-emerald-700 text-white flex items-center justify-center text-xs font-bold">
                        <svg className="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                          <path strokeLinecap="round" strokeLinejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                      </div>
                      <div>
                        <h2 className="text-sm sm:text-base font-bold text-emerald-950">
                          {group.tenant.name}
                        </h2>
                        <span className="text-xs text-emerald-700">
                          WA Admin: {group.tenant.whatsapp_number || group.tenant.whatsapp || "Tersedia"}
                        </span>
                      </div>
                    </div>
                    <span className="text-xs font-semibold px-2.5 py-1 rounded-full bg-white text-emerald-800 border border-emerald-200">
                      {group.items.length} Item
                    </span>
                  </div>

                  {/* Group Items */}
                  <div className="p-4 sm:p-5 divide-y divide-slate-100">
                    {group.items.map((item: CartItem) => {
                      const subtotal = item.product.price * item.quantity;
                      return (
                        <div
                          key={item.product.id}
                          className="pt-4 first:pt-0 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                        >
                          <div className="flex items-center gap-3 sm:gap-4 flex-1">
                            <div className="relative w-16 h-16 sm:w-20 sm:h-20 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shrink-0">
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

                            <div className="space-y-1">
                              <Link
                                href={`/product/${item.product.slug}`}
                                className="text-sm sm:text-base font-bold text-slate-900 hover:text-emerald-700 leading-snug block"
                              >
                                {item.product.name}
                              </Link>
                              <p className="text-xs text-slate-500">
                                Harga Satuan:{" "}
                                <span className="font-semibold text-emerald-800">
                                  {formatRupiah(item.product.price)} / {item.product.unit || "unit"}
                                </span>
                              </p>
                              {item.product.category && (
                                <span className="inline-block text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                                  {item.product.category.name}
                                </span>
                              )}
                            </div>
                          </div>

                          <div className="flex items-center justify-between sm:justify-end gap-4 sm:gap-6 w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                            {/* Quantity Stepper (40x40px touch targets) */}
                            <div className="flex items-center border border-slate-300 rounded-xl overflow-hidden bg-white shadow-xs">
                              <button
                                type="button"
                                onClick={() => updateQuantity(item.product.id, item.quantity - 1)}
                                className="w-10 h-10 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors text-base font-bold cursor-pointer"
                                aria-label={`Kurangi jumlah ${item.product.name}`}
                              >
                                −
                              </button>
                              <span className="w-10 text-center text-xs sm:text-sm font-bold text-slate-900">
                                {item.quantity}
                              </span>
                              <button
                                type="button"
                                onClick={() => updateQuantity(item.product.id, item.quantity + 1)}
                                disabled={item.quantity >= item.product.stock}
                                className="w-10 h-10 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors text-base font-bold disabled:opacity-40 cursor-pointer"
                                aria-label={`Tambah jumlah ${item.product.name}`}
                              >
                                +
                              </button>
                            </div>

                            <div className="text-right min-w-[90px]">
                              <span className="text-[10px] uppercase font-bold text-slate-400 block sm:hidden">
                                Subtotal
                              </span>
                              <span className="text-sm sm:text-base font-black text-slate-900">
                                {formatRupiah(subtotal)}
                              </span>
                            </div>

                            <button
                              type="button"
                              onClick={() => removeFromCart(item.product.id)}
                              className="min-w-[40px] min-h-[40px] flex items-center justify-center rounded-xl text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                              aria-label={`Hapus ${item.product.name}`}
                              title="Hapus produk"
                            >
                              <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                              </svg>
                            </button>
                          </div>
                        </div>
                      );
                    })}
                  </div>

                  {/* Group Checkout Card */}
                  <div className="bg-slate-50 p-4 sm:p-5 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                    <div>
                      <span className="text-xs text-slate-500 font-medium">
                        Subtotal untuk {group.tenant.name}:
                      </span>
                      <p className="text-lg font-black text-emerald-950">
                        {formatRupiah(group.totalPrice)}
                      </p>
                    </div>

                    <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                      <button
                        type="button"
                        onClick={() => handleCopyOrder(group)}
                        className="min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold transition-colors cursor-pointer"
                        title="Salin format pesanan jika WhatsApp tidak terbuka"
                      >
                        Salin Pesan
                      </button>
                      <button
                        type="button"
                        onClick={() => handleCheckoutTenant(group)}
                        className="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-900/20 transition-all cursor-pointer"
                      >
                        <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                          <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z" />
                        </svg>
                        <span>Checkout WA {group.tenant.name.replace("TEFA ", "")}</span>
                      </button>
                    </div>
                  </div>
                </div>
              ))}
            </div>

            {/* Right Col: Data Pemesan + Ringkasan */}
            <div className="space-y-5 lg:sticky lg:top-24">
              {/* Customer Info Form (Saved to localStorage) */}
              <div className="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-4">
                <div>
                  <h2 className="text-base font-bold text-slate-900">
                    Data Pemesan &amp; Pengambilan
                  </h2>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Otomatis dimasukkan ke pesan WhatsApp agar admin prodi cepat memproses pesanan Anda.
                  </p>
                </div>

                <div className="space-y-3 text-xs sm:text-sm">
                  <div>
                    <label htmlFor="cust-name" className="block text-xs font-semibold text-slate-700 mb-1">
                      Nama Pemesan
                    </label>
                    <input
                      id="cust-name"
                      type="text"
                      value={customerInfo.customerName}
                      onChange={(e) => setCustomerInfo({ customerName: e.target.value })}
                      placeholder="Contoh: Budi Santoso (Mahasiswa / Umum)"
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-xs sm:text-sm focus:outline-hidden focus:border-emerald-600"
                    />
                  </div>

                  <div>
                    <label htmlFor="cust-phone" className="block text-xs font-semibold text-slate-700 mb-1">
                      No. WhatsApp Aktif
                    </label>
                    <input
                      id="cust-phone"
                      type="tel"
                      value={customerInfo.customerPhone || ""}
                      onChange={(e) => setCustomerInfo({ customerPhone: e.target.value })}
                      placeholder="Contoh: 0812xxxxxxxx"
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-xs sm:text-sm focus:outline-hidden focus:border-emerald-600"
                    />
                  </div>

                  <div>
                    <label htmlFor="cust-delivery" className="block text-xs font-semibold text-slate-700 mb-1">
                      Metode Pengambilan
                    </label>
                    <select
                      id="cust-delivery"
                      value={customerInfo.deliveryMethod || DELIVERY_METHODS[0]}
                      onChange={(e) => setCustomerInfo({ deliveryMethod: e.target.value })}
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-xs sm:text-sm focus:outline-hidden focus:border-emerald-600"
                    >
                      {DELIVERY_METHODS.map((method) => (
                        <option key={method} value={method}>
                          {method}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div>
                    <label htmlFor="cust-location" className="block text-xs font-semibold text-slate-700 mb-1">
                      Lokasi / Gedung Kampus / Alamat
                    </label>
                    <input
                      id="cust-location"
                      type="text"
                      value={customerInfo.campusLocation || ""}
                      onChange={(e) => setCustomerInfo({ campusLocation: e.target.value })}
                      placeholder="Contoh: Gedung PPA / Prodi TPHP / Rajabasa"
                      className="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-xs sm:text-sm focus:outline-hidden focus:border-emerald-600"
                    />
                  </div>

                  <div>
                    <label htmlFor="cust-notes" className="block text-xs font-semibold text-slate-700 mb-1">
                      Catatan (Opsional)
                    </label>
                    <textarea
                      id="cust-notes"
                      rows={2}
                      value={customerInfo.notes || ""}
                      onChange={(e) => setCustomerInfo({ notes: e.target.value })}
                      placeholder="Mis. diambil jam 13.00 setelah praktikum"
                      className="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-900 text-xs sm:text-sm focus:outline-hidden focus:border-emerald-600"
                    />
                  </div>
                </div>
              </div>

              {/* Summary Card */}
              <div className="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-5">
                <h2 className="text-base sm:text-lg font-bold text-slate-900 pb-3 border-b border-slate-100">
                  Ringkasan Belanja
                </h2>

                <div className="space-y-3 text-sm">
                  <div className="flex justify-between text-slate-600">
                    <span>Total Jenis Produk:</span>
                    <span className="font-semibold text-slate-900">{items.length} jenis</span>
                  </div>
                  <div className="flex justify-between text-slate-600">
                    <span>Total Kuantitas:</span>
                    <span className="font-semibold text-slate-900">{totalItems} unit</span>
                  </div>
                  <div className="flex justify-between text-slate-600">
                    <span>Jumlah Unit Prodi:</span>
                    <span className="font-semibold text-slate-900">{tenantGroups.length} unit</span>
                  </div>

                  <div className="pt-3 border-t border-slate-100 flex justify-between items-baseline">
                    <span className="font-bold text-slate-800">Total Pembelian:</span>
                    <span className="text-xl sm:text-2xl font-black text-emerald-900">
                      {formatRupiah(totalPrice)}
                    </span>
                  </div>
                </div>

                {/* Instructions */}
                <div className="bg-emerald-50 rounded-xl p-3.5 border border-emerald-100 text-xs text-emerald-900 space-y-2">
                  <span className="font-bold flex items-center gap-1.5">
                    <svg className="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                      <path strokeLinecap="round" strokeLinejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Cara Pesan &amp; Bayar:</span>
                  </span>
                  <ol className="list-decimal pl-4 space-y-1 text-emerald-800 leading-relaxed">
                    <li>Lengkapi data pemesan di atas agar admin prodi langsung mengenali order Anda.</li>
                    <li>Klik <strong>Checkout WA</strong> pada unit prodi yang dituju.</li>
                    <li>Admin unit prodi akan mengkonfirmasi stok &amp; pembayaran (tunai di lab / transfer).</li>
                  </ol>
                </div>

                <Link
                  href="/#katalog"
                  className="w-full min-h-[44px] py-3 rounded-xl border border-slate-300 text-slate-700 text-xs sm:text-sm font-bold hover:bg-slate-50 transition-colors flex items-center justify-center"
                >
                  ← Lanjut Belanja di Beranda
                </Link>
              </div>
            </div>
          </div>
        )}
      </main>
    </div>
  );
}
