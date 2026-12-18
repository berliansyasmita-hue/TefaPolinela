import type { Metadata, Viewport } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import "./globals.css";
import { Footer } from "@/components/Footer";
import { ToastProvider } from "@/components/ToastContext";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

export const metadata: Metadata = {
  title: "TEFA Polinela Store - Agri-Tech Professional Marketplace",
  description:
    "Platform E-Commerce Teaching Factory Politeknik Negeri Lampung. Produk olahan pangan, bibit tanaman, dan inovasi riset terapan.",
};

// Viewport terpisah (Next.js 14+) untuk kontrol penuh di mobile
export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  maximumScale: 5,        // Izinkan pinch-zoom aksesibilitas
  userScalable: true,
  themeColor: "#047857",  // Warna status bar browser mobile (hijau Polinela)
  // Cegah layout shift saat keyboard virtual muncul di Android
  interactiveWidget: "resizes-visual",
};


export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html
      lang="id"
      className={`${geistSans.variable} ${geistMono.variable} h-full antialiased`}
    >
      <body className="min-h-full flex flex-col bg-[#F8FAFC] text-[#0F172A] selection:bg-emerald-200 selection:text-emerald-900">
        <a
          href="#main-content"
          className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-emerald-800 focus:text-white focus:font-bold focus:text-sm focus:shadow-lg"
        >
          Lewati ke konten utama
        </a>
        <ToastProvider>
          <div className="flex-1 flex flex-col">{children}</div>
          <Footer />
        </ToastProvider>
      </body>
    </html>
  );
}
