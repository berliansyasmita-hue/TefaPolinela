"use client";

import React, { useState, useEffect, useRef } from "react";
import Image from "next/image";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useCartStore } from "@/store/cartStore";
import { CartDrawer } from "@/components/CartDrawer";
import { formatRupiah } from "@/lib/whatsapp";
import { useIsMounted } from "@/lib/useIsMounted";

interface NavbarProps {
  searchQuery?: string;
  onSearchChange?: (query: string) => void;
}

export const Navbar: React.FC<NavbarProps> = ({
  searchQuery = "",
  onSearchChange,
}) => {
  const router = useRouter();
  const mounted = useIsMounted();
  const [localSearch, setLocalSearch] = useState(searchQuery);
  const [isScrolled, setIsScrolled] = useState(false);
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const [isCartDrawerOpen, setIsCartDrawerOpen] = useState(false);
  const [isSearchFocused, setIsSearchFocused] = useState(false);
  const searchInputRef = useRef<HTMLInputElement>(null);

  const rawTotalItems = useCartStore((state) => state.getTotalItems());
  const rawTotalPrice = useCartStore((state) => state.getTotalPrice());

  const totalItems = mounted ? rawTotalItems : 0;
  const totalPrice = mounted ? rawTotalPrice : 0;

  const activeSearchValue = onSearchChange ? searchQuery : localSearch;

  const handleSearchInput = (val: string) => {
    if (onSearchChange) {
      onSearchChange(val);
    } else {
      setLocalSearch(val);
    }
  };

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!onSearchChange) {
      const trimmed = localSearch.trim();
      router.push(trimmed ? `/?q=${encodeURIComponent(trimmed)}#katalog` : "/#katalog");
    } else {
      const el = document.getElementById("katalog");
      el?.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  };

  // Track scroll position for subtle shadow enhancement
  useEffect(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 12);
    };
    window.addEventListener("scroll", handleScroll, { passive: true });
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  // Keyboard shortcut Ctrl/Cmd + K for search
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key === "k") {
        e.preventDefault();
        searchInputRef.current?.focus();
      }
    };
    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, []);

  const handleNavClick = (e: React.MouseEvent<HTMLAnchorElement>, targetId: string) => {
    setIsMobileMenuOpen(false);
    if (window.location.pathname !== "/") return; // let normal link work if on /cart

    const element = document.getElementById(targetId);
    if (element) {
      e.preventDefault();
      element.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  };

  return (
    <>
      <header
        className={`sticky top-0 z-40 w-full bg-white/95 backdrop-blur-md transition-all duration-200 ${
          isScrolled
            ? "border-b border-slate-200/90 shadow-sm"
            : "border-b border-slate-100"
        }`}
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex items-center justify-between h-16 sm:h-20 gap-3 sm:gap-6">
            
            {/* ── Brand Logo & Institution Info ────────────────────────── */}
            <Link
              href="/"
              className="flex items-center gap-3 group shrink-0 select-none py-1"
              aria-label="Beranda TEFA Polinela"
            >
              <div className="relative w-10 h-10 sm:w-12 sm:h-12 rounded-xl overflow-hidden shrink-0 group-hover:scale-105 transition-transform duration-300">
                <Image
                  src="/images/tefa-logo.png"
                  alt="TEFA Polinela"
                  fill
                  sizes="48px"
                  className="object-contain"
                  priority
                />
              </div>

              <div className="flex flex-col">
                <div className="flex items-center gap-1.5">
                  <span className="font-extrabold text-[#0F172A] text-base sm:text-lg tracking-tight group-hover:text-emerald-700 transition-colors">
                    TEFA Polinela
                  </span>
                  <span className="hidden sm:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                    Store
                  </span>
                </div>
                <span className="text-[11px] text-slate-500 font-medium tracking-tight">
                  Politeknik Negeri Lampung
                </span>
              </div>
            </Link>

            {/* ── Search Bar (Desktop) ─────────────────────────────────── */}
            <form onSubmit={handleSearchSubmit} className="hidden md:flex flex-1 max-w-md mx-2">
              <div
                className={`relative w-full flex items-center bg-slate-50/90 rounded-xl border transition-all duration-200 ${
                  isSearchFocused
                    ? "bg-white border-emerald-500 ring-2 ring-emerald-500/15 shadow-xs"
                    : "border-slate-200/90 hover:border-slate-300"
                }`}
              >
                <div className="pl-3.5 pr-2 pointer-events-none text-slate-400">
                  <svg
                    className="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    strokeWidth="2"
                  >
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                  </svg>
                </div>

                <input
                  ref={searchInputRef}
                  type="text"
                  value={activeSearchValue}
                  onChange={(e) => handleSearchInput(e.target.value)}
                  onFocus={() => setIsSearchFocused(true)}
                  onBlur={() => setIsSearchFocused(false)}
                  placeholder="Cari produk praktek, kategori, atau prodi..."
                  aria-label="Cari produk TEFA"
                  className="w-full py-2.5 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 bg-transparent focus:outline-hidden"
                />

                {activeSearchValue ? (
                  <button
                    type="button"
                    onClick={() => {
                      handleSearchInput("");
                      searchInputRef.current?.focus();
                    }}
                    className="p-2 mr-1 text-slate-400 hover:text-slate-600 rounded-md transition-colors cursor-pointer"
                    aria-label="Hapus kata kunci pencarian"
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                  </button>
                ) : (
                  <kbd className="hidden lg:inline-flex items-center px-1.5 py-0.5 mr-2.5 text-[10px] font-semibold text-slate-400 bg-white border border-slate-200 rounded">
                    Ctrl+K
                  </kbd>
                )}
              </div>
            </form>

            {/* ── Navigation Links (Desktop) ───────────────────────────── */}
            <nav className="hidden lg:flex items-center gap-1">
              <Link
                href="/#katalog"
                onClick={(e) => handleNavClick(e, "katalog")}
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 rounded-lg transition-colors cursor-pointer"
              >
                Katalog
              </Link>
              <Link
                href="/#kategori"
                onClick={(e) => handleNavClick(e, "kategori")}
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 rounded-lg transition-colors cursor-pointer"
              >
                Kategori
              </Link>
              <Link
                href="/#prodi"
                onClick={(e) => handleNavClick(e, "prodi")}
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 rounded-lg transition-colors cursor-pointer"
              >
                Unit Prodi
              </Link>
              <Link
                href="/orders"
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 rounded-lg transition-colors cursor-pointer"
              >
                Pesanan
              </Link>
              <Link
                href="/assistant"
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 rounded-lg transition-colors cursor-pointer"
              >
                Asisten AI
              </Link>
              <Link
                href="/login"
                className="px-3.5 py-2 text-xs sm:text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors cursor-pointer"
              >
                Akun
              </Link>
            </nav>

            {/* ── Action Buttons (Cart & Mobile Toggle) ───────────────── */}
            <div className="flex items-center gap-2 sm:gap-3">
              
              {/* Cart Drawer Trigger Button */}
              <button
                type="button"
                onClick={() => setIsCartDrawerOpen(true)}
                className="relative inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-slate-900 text-white hover:bg-emerald-700 transition-all duration-200 shadow-xs cursor-pointer group"
                aria-label={`Keranjang belanja, ${totalItems} produk`}
              >
                <div className="relative">
                  <svg
                    className="w-4 h-4 sm:w-5 sm:h-5 text-white transition-transform group-hover:scale-110"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    strokeWidth="2"
                  >
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                    />
                  </svg>
                  {totalItems > 0 && (
                    <span className="absolute -top-1.5 -right-2 inline-flex items-center justify-center min-w-4 h-4 px-1 rounded-full bg-emerald-500 text-white text-[10px] font-bold shadow-xs animate-in zoom-in-75 duration-150">
                      {totalItems > 99 ? "99+" : totalItems}
                    </span>
                  )}
                </div>

                <span className="text-xs font-bold hidden sm:inline">
                  Keranjang
                </span>

                {totalPrice > 0 && (
                  <span className="hidden xl:inline text-xs font-semibold text-emerald-200 border-l border-slate-700 pl-2">
                    {formatRupiah(totalPrice)}
                  </span>
                )}
              </button>

              {/* Mobile Menu Toggle Button */}
              <button
                type="button"
                onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
                className="lg:hidden inline-flex items-center justify-center min-w-[44px] min-h-[44px] p-2.5 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                aria-expanded={isMobileMenuOpen}
                aria-label="Toggle navigasi mobile"
              >
                {isMobileMenuOpen ? (
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                ) : (
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                  </svg>
                )}
              </button>
            </div>

          </div>

          {/* ── Search Bar on Mobile Devices ──────────────────────────── */}
          <form onSubmit={handleSearchSubmit} className="md:hidden pb-3">
            <div className="relative flex items-center bg-slate-50 rounded-xl border border-slate-200/90">
              <div className="pl-3 pr-2 text-slate-400">
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              </div>
              <input
                type="text"
                value={activeSearchValue}
                onChange={(e) => handleSearchInput(e.target.value)}
                placeholder="Cari produk praktek TEFA..."
                aria-label="Cari produk TEFA"
                className="w-full py-2.5 text-sm text-slate-800 placeholder:text-slate-400 bg-transparent focus:outline-hidden"
              />
              {activeSearchValue && (
                <button
                  type="button"
                  onClick={() => handleSearchInput("")}
                  className="p-2.5 mr-1 text-slate-400 hover:text-slate-600 transition-colors"
                  aria-label="Bersihkan pencarian"
                >
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              )}
            </div>
          </form>
        </div>

        {/* ── Mobile Dropdown Menu ───────────────────────────────────── */}
        {isMobileMenuOpen && (
          <div className="lg:hidden border-t border-slate-200 bg-white/98 backdrop-blur-md px-4 py-3 space-y-1 animate-in slide-in-from-top-2 duration-150 shadow-lg">
            <Link
              href="/#katalog"
              onClick={(e) => handleNavClick(e, "katalog")}
              className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
            >
              <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                <path strokeLinecap="round" strokeLinejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
              </svg>
              <span>Katalog Produk</span>
            </Link>
            <Link
              href="/#kategori"
              onClick={(e) => handleNavClick(e, "kategori")}
              className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
            >
              <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                <path strokeLinecap="round" strokeLinejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
              </svg>
              <span>Kategori Produk</span>
            </Link>
            <Link
              href="/#prodi"
              onClick={(e) => handleNavClick(e, "prodi")}
              className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
            >
              <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                <path strokeLinecap="round" strokeLinejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
              </svg>
              <span>Unit Prodi (Tenant)</span>
            </Link>

            <div className="pt-2 border-t border-slate-100 flex items-center justify-end px-3">
              <Link
                href="/cart"
                onClick={() => setIsMobileMenuOpen(false)}
                className="py-1.5 text-xs font-semibold text-emerald-700 hover:underline flex items-center gap-1.5"
              >
                <span>Lihat Keranjang Belanja</span>
                <span>&rarr;</span>
              </Link>
            </div>
          </div>
        )}
      </header>

      {/* ── Slide-over Cart Drawer ─────────────────────────────────── */}
      <CartDrawer
        isOpen={isCartDrawerOpen}
        onClose={() => setIsCartDrawerOpen(false)}
      />
    </>
  );
};
