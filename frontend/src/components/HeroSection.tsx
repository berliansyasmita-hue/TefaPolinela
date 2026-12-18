import React from "react";
import Image from "next/image";

interface HeroSectionProps {
  totalProducts?: number;
  totalTenants?: number;
}

export const HeroSection: React.FC<HeroSectionProps> = ({
  totalProducts = 10,
  totalTenants = 2,
}) => {
  return (
    <section className="relative overflow-hidden bg-gradient-to-br from-[#065F46] via-[#047857] to-[#022c22] text-white rounded-3xl border border-emerald-600/40 shadow-xl mb-8 lg:mb-12">
      {/* Subtle modern background grid */}
      <div className="absolute inset-0 bg-[linear-gradient(to_right,#ffffff0a_1px,transparent_1px),linear-gradient(to_bottom,#ffffff0a_1px,transparent_1px)] bg-[size:24px_24px] pointer-events-none" />
      
      {/* Soft ambient gradient overlay */}
      <div className="absolute -top-32 -right-32 w-96 h-96 bg-emerald-300/10 rounded-full blur-3xl pointer-events-none" />
      <div className="absolute -bottom-32 -left-32 w-96 h-96 bg-amber-400/10 rounded-full blur-3xl pointer-events-none" />

      <div className="relative max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-12 lg:py-16">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 items-center">
          
          {/* Left / Main Content (8 cols) */}
          <div className="lg:col-span-8 space-y-4 sm:space-y-6 text-center lg:text-left">
            
            {/* Institution & Accreditation Badge */}
            <div className="inline-flex items-center gap-3 bg-emerald-950/60 backdrop-blur-md px-3.5 py-1.5 rounded-full border border-emerald-500/30 shadow-xs">
              <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
              <span className="text-xs font-semibold tracking-wide text-emerald-200">
                Official Marketplace Vokasi
              </span>
              <span className="h-3 w-px bg-emerald-700" />
              <span className="text-xs font-medium text-emerald-100">
                Politeknik Negeri Lampung
              </span>
            </div>

            {/* Main Headline */}
            <div className="space-y-2">
              <h1 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-tight">
                Teaching Factory{" "}
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-amber-200 to-emerald-200">
                  Polinela Store
                </span>
              </h1>
              <p className="text-sm sm:text-base text-emerald-100/90 max-w-2xl leading-relaxed">
                Pusat produk unggulan hasil hilirisasi riset terapan dan pembelajaran mahasiswa Politeknik Negeri Lampung. Produk segar, benih bersertifikat, dan olahan pangan berstandar mutu industri.
              </p>
            </div>

            {/* Clean Action Navigation Buttons */}
            <div className="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-2">
              <a
                href="#katalog"
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs sm:text-sm shadow-sm transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <span>Jelajahi Katalog</span>
              </a>

              <a
                href="#kategori"
                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-950/70 hover:bg-emerald-900/90 text-emerald-100 hover:text-white font-semibold text-xs sm:text-sm border border-emerald-600/40 backdrop-blur-sm transition-all cursor-pointer"
              >
                <svg className="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <span>Filter Kategori</span>
              </a>

              <a
                href="#prodi"
                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-950/70 hover:bg-emerald-900/90 text-emerald-100 hover:text-white font-semibold text-xs sm:text-sm border border-emerald-600/40 backdrop-blur-sm transition-all cursor-pointer"
              >
                <svg className="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <span>Unit Prodi TEFA</span>
              </a>
            </div>

            {/* Quick Metrics Bar */}
            <div className="pt-2 flex flex-wrap items-center justify-center lg:justify-start gap-4 sm:gap-6 text-xs text-emerald-100/90 border-t border-emerald-600/30">
              <div className="flex items-center gap-2">
                <span className="font-bold text-amber-300 text-sm">{totalProducts}+</span>
                <span>Produk Siap Pesan</span>
              </div>
              <span className="text-emerald-400/40">•</span>
              <div className="flex items-center gap-2">
                <span className="font-bold text-amber-300 text-sm">{totalTenants}+</span>
                <span>Unit Prodi & Laboratorium</span>
              </div>
              <span className="text-emerald-400/40">•</span>
              <div className="flex items-center gap-2">
                <span className="font-bold text-emerald-300 text-sm">100%</span>
                <span>Standar Mutu Vokasi</span>
              </div>
            </div>

          </div>

          {/* Right / Transparent TEFA Emblem Showcase (4 cols) */}
          <div className="hidden sm:flex lg:col-span-4 flex-col items-center justify-center">
            <div className="relative flex flex-col items-center justify-center p-2 sm:p-4">
              
              {/* Subtle ambient green glow behind emblem */}
              <div className="absolute w-48 h-48 bg-emerald-300/15 rounded-full blur-2xl pointer-events-none" />

              {/* Transparent TEFA Emblem sitting seamlessly on green background */}
              <div className="relative w-36 h-36 sm:w-48 sm:h-48 lg:w-56 lg:h-56 drop-shadow-[0_16px_32px_rgba(0,0,0,0.35)] hover:scale-105 transition-transform duration-500">
                <Image
                  src="/images/tefa-logo.png"
                  alt="Emblem TEFA Polinela"
                  fill
                  sizes="(max-width: 768px) 192px, 224px"
                  className="object-contain"
                  priority
                />
              </div>

              {/* Title & Caption */}
              <div className="mt-4 text-center space-y-1">
                <span className="text-xs sm:text-sm font-black text-amber-300 tracking-wider uppercase block">
                  Teaching Factory Polinela
                </span>
                <span className="text-[11px] sm:text-xs text-emerald-100/80 font-medium block">
                  Pendidikan Tinggi Vokasi Berbasis Produksi
                </span>
              </div>

            </div>
          </div>

        </div>
      </div>
    </section>
  );
};
