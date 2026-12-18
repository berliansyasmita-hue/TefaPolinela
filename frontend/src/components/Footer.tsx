import React from "react";
import Image from "next/image";
import Link from "next/link";

const ADMIN_PANEL_URL =
  process.env.NEXT_PUBLIC_ADMIN_URL || "http://127.0.0.1:8000/admin";

export const Footer: React.FC = () => {
  return (
    <footer className="bg-slate-900 text-slate-300 border-t border-slate-800 mt-auto">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 pb-safe">
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 lg:gap-12">
          
          {/* Col 1: Institute Brand & Dual Logos */}
          <div className="md:col-span-2 space-y-4">
            <div className="flex items-center gap-3.5">
              {/* TEFA Emblem */}
              <div className="relative w-11 h-11 rounded-xl overflow-hidden shrink-0">
                <Image
                  src="/images/tefa-logo.png"
                  alt="TEFA Emblem"
                  fill
                  className="object-contain"
                />
              </div>

              {/* Polinela Official Logo in clean badge */}
              <div className="bg-white px-3 py-1.5 rounded-xl shadow-xs flex items-center justify-center border border-slate-200">
                <Image
                  src="/images/polinela-logo.png"
                  alt="Politeknik Negeri Lampung"
                  width={130}
                  height={32}
                  className="h-7 w-auto object-contain"
                />
              </div>
            </div>

            <p className="text-xs sm:text-sm text-slate-400 leading-relaxed max-w-md">
              Teaching Factory (TEFA) Politeknik Negeri Lampung merupakan ekosistem pembelajaran vokasi berbasis produksi dan riset terapan. Seluruh produk dihasilkan langsung oleh mahasiswa dan dosen berstandar mutu industri.
            </p>

            <div className="text-xs text-slate-400 space-y-1.5 pt-1">
              <p className="flex items-start gap-2">
                <svg className="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path strokeLinecap="round" strokeLinejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Jl. Soekarno Hatta No. 10, Rajabasa, Bandar Lampung, Lampung 35144</span>
              </p>
              <p className="flex items-center gap-2">
                <svg className="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
                <span>Website Resmi Kampus:{" "}
                  <a href="https://polinela.ac.id" target="_blank" rel="noreferrer" className="text-emerald-400 hover:text-emerald-300 underline font-medium">
                    polinela.ac.id
                  </a>
                </span>
              </p>
            </div>
          </div>

          {/* Col 2: Alur Pemesanan */}
          <div className="space-y-3">
            <h4 className="font-bold text-xs uppercase tracking-wider text-slate-200">
              Alur Belanja WhatsApp
            </h4>
            <ul className="text-xs sm:text-sm text-slate-400 space-y-2.5">
              <li className="flex items-start gap-2.5">
                <span className="w-5 h-5 rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800 text-[11px] flex items-center justify-center font-bold shrink-0 mt-0.5">
                  1
                </span>
                <span>Pilih produk di katalog atau filter per kategori/prodi.</span>
              </li>
              <li className="flex items-start gap-2.5">
                <span className="w-5 h-5 rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800 text-[11px] flex items-center justify-center font-bold shrink-0 mt-0.5">
                  2
                </span>
                <span>Atur jumlah, lalu masukkan ke keranjang belanja.</span>
              </li>
              <li className="flex items-start gap-2.5">
                <span className="w-5 h-5 rounded-full bg-emerald-950 text-emerald-400 border border-emerald-800 text-[11px] flex items-center justify-center font-bold shrink-0 mt-0.5">
                  3
                </span>
                <span>Checkout via WhatsApp otomatis ke Admin Prodi terkait.</span>
              </li>
            </ul>
          </div>

          {/* Col 3: Unit TEFA */}
          <div className="space-y-3">
            <h4 className="font-bold text-xs uppercase tracking-wider text-slate-200">
              Unit TEFA Unggulan
            </h4>
            <ul className="text-xs sm:text-sm text-slate-400 space-y-2">
              <li>
                <Link href="/#prodi" className="hover:text-white transition-colors">
                  TEFA Teknologi Pangan (TPHP)
                </Link>
              </li>
              <li>
                <Link href="/#prodi" className="hover:text-white transition-colors">
                  TEFA Hortikultura &amp; Tanaman Pangan
                </Link>
              </li>
              <li>
                <Link href="/#prodi" className="hover:text-white transition-colors">
                  TEFA Peternakan &amp; Perikanan
                </Link>
              </li>
              <li>
                <Link href="/#prodi" className="hover:text-white transition-colors">
                  TEFA Mekanisasi Pertanian
                </Link>
              </li>
            </ul>
          </div>

        </div>

        {/* Bottom Bar */}
        <div className="mt-10 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
          <p>© {new Date().getFullYear()} Teaching Factory Politeknik Negeri Lampung. Hak cipta dilindungi.</p>
          <div className="flex flex-wrap items-center gap-3">
            <a
              href={ADMIN_PANEL_URL}
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 transition-colors"
            >
              <span>Portal Admin TEFA ↗</span>
            </a>
            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
              <span className="w-2 h-2 rounded-full bg-emerald-500"></span>
              WhatsApp Direct Order Active
            </span>
          </div>
        </div>
      </div>
    </footer>
  );
};
